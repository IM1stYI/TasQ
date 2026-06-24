<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    // ─── Dashboard stats ─────────────────────────────────────

    public function dashboard(Request $request): JsonResponse
    {
        $user     = $request->user();
        $allTasks = Task::forUser($user)->with(['creator','assignee','attachments'])->get();

        $completed = $allTasks->where('status', 'selesai');
        $pending   = $allTasks->where('status', 'belum_selesai');
        $overdue   = $pending->filter(fn($t) => $t->is_overdue);
        $topTasks  = $pending->sortBy([
            fn($a,$b) => $b->is_overdue <=> $a->is_overdue,
            fn($a,$b) => $a->priority_value <=> $b->priority_value,
        ])->take(5)->values();

        return response()->json([
            'stats' => [
                'total'     => $allTasks->count(),
                'completed' => $completed->count(),
                'overdue'   => $overdue->count(),
                'progress'  => $allTasks->count()
                    ? round($completed->count() / $allTasks->count() * 100)
                    : 0,
            ],
            'top_tasks' => $topTasks->map(fn($t) => $this->formatTask($t)),
        ]);
    }

    // ─── Index ───────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $user  = $request->user();
        $query = Task::forUser($user)->with(['creator','assignee','attachments']);

        if ($request->filled('priority'))  $query->byPriority($request->priority);
        if ($request->filled('kategori'))  $query->byKategori($request->kategori);
        if ($request->filled('tipe')) {
            $request->tipe === 'personal' ? $query->personal() : $query->organisasi();
        }
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(fn($s) => $s->where('title','like',"%$q%")->orWhere('description','like',"%$q%"));
        }

        $tasks = $query->orderByRaw("
            CASE WHEN status!='selesai' AND tgl_tenggat < NOW() THEN 0 ELSE 1 END ASC
        ")->orderByRaw("
            CASE priority WHEN 'tinggi' THEN 0 WHEN 'sedang' THEN 1 ELSE 2 END ASC
        ")->get();

        return response()->json([
            'tasks' => $tasks->map(fn($t) => $this->formatTask($t)),
        ]);
    }

    // ─── Store ───────────────────────────────────────────────

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $forcedPersonal = $user->isMember() || $user->isPersonal();

        $request->validate([
            'title'            => 'required|string|max:200',
            'description'      => 'nullable|string',
            'priority'         => 'required|in:tinggi,sedang,rendah',
            'kategori'         => 'required|string',
            'tgl_tenggat'      => 'required|date',
            'tgl_mulai'        => 'nullable|date',
            'auto_delete_days' => 'nullable|integer|in:1,3,7,30',
            'assignee_id'      => 'nullable|integer|exists:users,id',
            'gdrive_url'       => 'nullable|url',
            'classroom_url'    => 'nullable|url',
        ]);

        $assigneeId = $user->id;
        $isPersonal = $forcedPersonal || $request->boolean('is_personal');

        if ($user->isLeader() && !$isPersonal && $request->filled('assignee_id')) {
            $assignee = User::where('id', $request->assignee_id)
                            ->where('team_id', $user->team_id)
                            ->first();
            if ($assignee) $assigneeId = $assignee->id;
        }

        $task = Task::create([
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

        return response()->json([
            'message' => 'Tugas berhasil dibuat!',
            'task'    => $this->formatTask($task->load(['creator','assignee','attachments'])),
        ], 201);
    }

    // ─── Show ────────────────────────────────────────────────

    public function show(Request $request, Task $task): JsonResponse
    {
        $this->authorizeTask($task, $request->user());
        return response()->json([
            'task' => $this->formatTask($task->load(['creator','assignee','team','attachments.uploader'])),
        ]);
    }

    // ─── Update ──────────────────────────────────────────────

    public function update(Request $request, Task $task): JsonResponse
    {
        $this->authorizeTask($task, $request->user());

        $request->validate([
            'title'       => 'sometimes|string|max:200',
            'description' => 'nullable|string',
            'priority'    => 'sometimes|in:tinggi,sedang,rendah',
            'kategori'    => 'sometimes|string',
            'tgl_tenggat' => 'sometimes|date',
        ]);

        $task->update($request->only(['title','description','priority','kategori','tgl_tenggat','gdrive_url','classroom_url']));

        return response()->json([
            'message' => 'Tugas berhasil diperbarui!',
            'task'    => $this->formatTask($task->load(['creator','assignee','attachments'])),
        ]);
    }

    // ─── Destroy ─────────────────────────────────────────────

    public function destroy(Request $request, Task $task): JsonResponse
    {
        $user = $request->user();
        if ($task->creator_id !== $user->id && !$user->isLeader()) {
            return response()->json(['message' => 'Tidak diizinkan.'], 403);
        }
        $task->delete();
        return response()->json(['message' => 'Tugas berhasil dihapus.']);
    }

    // ─── Complete ────────────────────────────────────────────

    public function complete(Request $request, Task $task): JsonResponse
    {
        $user = $request->user();
        $this->authorizeTask($task, $user);

        if ($task->attachments()->count() === 0) {
            return response()->json([
                'message' => 'Tambahkan bukti lampiran terlebih dahulu.',
            ], 422);
        }

        $task->update(['status' => 'selesai', 'completed_at' => now()]);
        return response()->json(['message' => 'Tugas berhasil diselesaikan!', 'task' => $this->formatTask($task)]);
    }

    // ─── Reopen ──────────────────────────────────────────────

    public function reopen(Request $request, Task $task): JsonResponse
    {
        $this->authorizeTask($task, $request->user());
        $task->update(['status' => 'belum_selesai', 'completed_at' => null]);
        return response()->json(['message' => 'Status tugas dibatalkan.', 'task' => $this->formatTask($task)]);
    }

    // ─── Helpers ─────────────────────────────────────────────

    private function authorizeTask(Task $task, $user): void
    {
        $allowed = $task->assignee_id === $user->id
            || $task->creator_id === $user->id
            || ($user->isLeader() && $task->team_id === $user->team_id);

        if (!$allowed) abort(403, 'Tidak punya akses ke tugas ini.');
    }

    private function formatTask(Task $task): array
    {
        return [
            'id'               => $task->id,
            'title'            => $task->title,
            'description'      => $task->description,
            'is_personal'      => $task->is_personal,
            'priority'         => $task->priority,
            'kategori'         => $task->kategori,
            'status'           => $task->status,
            'tgl_mulai'        => $task->tgl_mulai?->toDateString(),
            'tgl_tenggat'      => $task->tgl_tenggat?->toDateString(),
            'completed_at'     => $task->completed_at?->toIso8601String(),
            'is_overdue'       => $task->is_overdue,
            'auto_delete_days' => $task->auto_delete_days,
            'gdrive_url'       => $task->gdrive_url,
            'classroom_url'    => $task->classroom_url,
            'creator_name'     => $task->creator?->name,
            'assignee_id'      => $task->assignee_id,
            'assignee_name'    => $task->assignee?->name,
            'team_id'          => $task->team_id,
            'attachments'      => $task->attachments->map(fn($a) => [
                'id'         => $a->id,
                'nama_file'  => $a->nama_file,
                'tipe_file'  => $a->tipe_file,
                'public_url' => $a->public_url,
            ])->toArray(),
        ];
    }
}