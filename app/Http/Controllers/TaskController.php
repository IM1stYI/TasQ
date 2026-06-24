<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    // ─── Index ───────────────────────────────────────────────

    /**
     * GET /tasks
     * Daftar tugas berdasarkan role + filter prioritas/kategori.
     */
    public function index(Request $request)
    {
        $user  = Auth::user();
        $query = Task::forUser($user)->with(['creator', 'assignee', 'attachments']);

        // Filter prioritas
        if ($request->filled('priority')) {
            $query->byPriority($request->priority);
        }

        // Filter kategori
        if ($request->filled('kategori')) {
            $query->byKategori($request->kategori);
        }

        // Filter tipe (personal / organisasi)
        if ($request->filled('tipe')) {
            $request->tipe === 'personal'
                ? $query->personal()
                : $query->organisasi();
        }

        // Pencarian judul
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn ($sub) =>
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%")
            );
        }

        // Urutan: overdue dulu, lalu berdasarkan prioritas
        $tasks = $query->orderByRaw("
            CASE
                WHEN status != 'selesai' AND tgl_tenggat < NOW() THEN 0
                ELSE 1
            END ASC
        ")->orderByRaw("
            CASE priority
                WHEN 'tinggi' THEN 0
                WHEN 'sedang' THEN 1
                WHEN 'rendah' THEN 2
            END ASC
        ")->get();

        return view('tasks.index', [
            'tasks'         => $tasks,
            'filterPriority'=> $request->priority,
            'filterKategori'=> $request->kategori,
            'filterTipe'    => $request->tipe,
            'searchQuery'   => $request->q,
            'kategoriList'  => config('tasq.kategori'),
        ]);
    }

    // ─── Create ──────────────────────────────────────────────

    /**
     * GET /tasks/create
     * Form tambah tugas.
     * - Leader: bisa pilih is_personal atau tidak
     * - Member & Personal: hanya bisa buat tugas personal
     */
    public function create(Request $request)
    {
        $user       = Auth::user();
        $isPersonal = $request->boolean('personal', ! $user->isLeader());
        $teamMembers = [];

        // Leader bisa assign ke anggota lain
        if ($user->isLeader() && ! $isPersonal) {
            $teamMembers = User::where('team_id', $user->team_id)->get();
        }

        return view('tasks.create', [
            'isPersonal'   => $isPersonal,
            'teamMembers'  => $teamMembers,
            'kategoriList' => config('tasq.kategori'),
            'jabatanList'  => config('tasq.jabatan'),
        ]);
    }

    /**
     * POST /tasks
     * Simpan tugas baru ke database.
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        // Member & Personal hanya bisa buat tugas personal
        $forcedPersonal = $user->isMember() || $user->isPersonal();

        $request->validate([
            'title'            => 'required|string|max:200',
            'description'      => 'nullable|string',
            'priority'         => 'required|in:tinggi,sedang,rendah',
            'kategori'         => 'required|string',
            'tgl_tenggat'      => 'required|date|after_or_equal:today',
            'tgl_mulai'        => 'nullable|date',
            'auto_delete_days' => 'nullable|integer|in:1,3,7,30',
            'gdrive_url'       => 'nullable|url',
            'classroom_url'    => 'nullable|url',
        ]);

        // Tentukan assignee
        $assigneeId = $user->id;
        if ($user->isLeader() && ! $forcedPersonal && $request->filled('assignee_id')) {
            // Pastikan assignee adalah anggota tim yang sama
            $assignee = User::where('id', $request->assignee_id)
                            ->where('team_id', $user->team_id)
                            ->firstOrFail();
            $assigneeId = $assignee->id;
        }

        $isPersonal = $forcedPersonal || $request->boolean('is_personal');

        Task::create([
            'title'            => $request->title,
            'description'      => $request->description,
            'is_personal'      => $isPersonal,
            'priority'         => $request->priority,
            'kategori'         => $request->kategori,
            'tgl_mulai'        => $request->tgl_mulai,
            'tgl_tenggat'      => $request->tgl_tenggat,
            'creator_id'       => $user->id,
            'assignee_id'      => $assigneeId,
            'team_id'          => $isPersonal ? null : $user->team_id,
            'auto_delete_days' => $request->auto_delete_days,
            'gdrive_url'       => $request->gdrive_url,
            'classroom_url'    => $request->classroom_url,
        ]);

        return redirect()->route('tasks.index')
            ->with('success', 'Tugas berhasil ditambahkan!');
    }

    // ─── Show ────────────────────────────────────────────────

    /**
     * GET /tasks/{task}
     * Detail satu tugas beserta lampiran.
     */
    public function show(Task $task)
    {
        $this->authorizeTask($task);

        return view('tasks.show', [
            'task' => $task->load(['creator', 'assignee', 'team', 'attachments.uploader']),
        ]);
    }

    // ─── Complete ────────────────────────────────────────────

    /**
     * POST /tasks/{task}/complete
     * Tandai tugas selesai. Wajib ada lampiran bukti dulu.
     */
    public function complete(Task $task)
    {
        $this->authorizeTask($task);
        $user = Auth::user();

        // Hanya assignee atau Leader yang bisa menyelesaikan
        if ($task->assignee_id !== $user->id && ! $user->isLeader()) {
            abort(403, 'Anda tidak berhak menyelesaikan tugas ini.');
        }

        if ($task->attachments()->count() === 0) {
            return back()->withErrors(['bukti' => 'Tambahkan bukti lampiran terlebih dahulu sebelum menyelesaikan tugas.']);
        }

        $task->update([
            'status'       => 'selesai',
            'completed_at' => now(),
        ]);

        return back()->with('success', 'Tugas berhasil diselesaikan!');
    }

    /**
     * POST /tasks/{task}/reopen
     * Batalkan status selesai.
     */
    public function reopen(Task $task)
    {
        $this->authorizeTask($task);

        $task->update([
            'status'       => 'belum_selesai',
            'completed_at' => null,
        ]);

        return back()->with('success', 'Status tugas dibatalkan.');
    }

    // ─── Delete ──────────────────────────────────────────────

    /**
     * DELETE /tasks/{task}
     * Hapus tugas. Hanya creator atau Leader yang boleh.
     */
    public function destroy(Task $task)
    {
        $user = Auth::user();
        if ($task->creator_id !== $user->id && ! $user->isLeader()) {
            abort(403);
        }

        $task->delete(); // soft delete

        return redirect()->route('tasks.index')
            ->with('success', 'Tugas berhasil dihapus.');
    }

    // ─── Auto Delete (dipanggil via scheduler) ───────────────

    /**
     * Dipanggil oleh Artisan scheduler setiap hari.
     * Hapus permanen tugas yang sudah melewati batas auto-delete.
     */
    public static function runAutoDelete(): int
    {
        $tasks = Task::where('status', 'selesai')
                     ->whereNotNull('auto_delete_days')
                     ->whereNotNull('completed_at')
                     ->get();

        $deleted = 0;
        foreach ($tasks as $task) {
            if ($task->should_auto_delete) {
                $task->forceDelete();
                $deleted++;
            }
        }

        return $deleted;
    }

    // ─── Private Helpers ─────────────────────────────────────

    /** Pastikan user berhak mengakses tugas ini */
    private function authorizeTask(Task $task): void
    {
        $user = Auth::user();

        $allowed =
            $task->assignee_id === $user->id ||
            $task->creator_id  === $user->id ||
            ($user->isLeader() && $task->team_id === $user->team_id);

        if (! $allowed) {
            abort(403, 'Anda tidak punya akses ke tugas ini.');
        }
    }
}
