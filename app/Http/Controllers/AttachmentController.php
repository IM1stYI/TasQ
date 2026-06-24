<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    // ─── Upload ──────────────────────────────────────────────

    /**
     * POST /tasks/{task}/attachments
     * Upload lampiran bukti ke satu tugas.
     * Mendukung: gambar, video, file dokumen, dan link URL.
     */
    public function store(Request $request, Task $task)
    {
        $user = Auth::user();

        // Hanya assignee atau Leader yang boleh upload
        if ($task->assignee_id !== $user->id && ! $user->isLeader()) {
            abort(403, 'Anda tidak berhak menambah lampiran pada tugas ini.');
        }

        if ($task->status === 'selesai') {
            return back()->withErrors(['lampiran' => 'Tidak bisa menambah lampiran pada tugas yang sudah selesai.']);
        }

        $request->validate([
            'tipe_file' => 'required|in:gambar,video,file,link',
            // Jika tipe adalah link, wajib ada url_input
            'url_input' => 'required_if:tipe_file,link|nullable|url',
            // Jika tipe bukan link, wajib ada file
            'file'      => 'required_unless:tipe_file,link|file|max:51200', // max 50MB
        ]);

        $tipe = $request->tipe_file;

        if ($tipe === 'link') {
            // Simpan URL langsung, tidak ada file fisik
            Attachment::create([
                'task_id'       => $task->id,
                'uploader_id'   => $user->id,
                'nama_file'     => $request->url_input,
                'tipe_file'     => 'link',
                'url_atau_path' => $request->url_input,
                'ukuran_bytes'  => null,
            ]);
        } else {
            // Validasi mime type sesuai tipe
            $mimeRules = [
                'gambar' => 'mimes:jpg,jpeg,png,webp,gif',
                'video'  => 'mimes:mp4,mov,avi,mkv,webm',
                'file'   => 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip',
            ];
            $request->validate(['file' => $mimeRules[$tipe]]);

            $uploadedFile = $request->file('file');
            $folder       = "attachments/{$task->id}";
            $path         = $uploadedFile->store($folder, 'public');

            Attachment::create([
                'task_id'       => $task->id,
                'uploader_id'   => $user->id,
                'nama_file'     => $uploadedFile->getClientOriginalName(),
                'tipe_file'     => $tipe,
                'url_atau_path' => $path,
                'ukuran_bytes'  => $uploadedFile->getSize(),
            ]);
        }

        return back()->with('success', 'Lampiran berhasil ditambahkan!');
    }

    // ─── Delete ──────────────────────────────────────────────

    /**
     * DELETE /attachments/{attachment}
     * Hapus lampiran. Hanya uploader atau Leader yang boleh.
     */
    public function destroy(Attachment $attachment)
    {
        $user = Auth::user();
        $task = $attachment->task;

        if ($attachment->uploader_id !== $user->id && ! $user->isLeader()) {
            abort(403);
        }

        if ($task->status === 'selesai') {
            return back()->withErrors(['lampiran' => 'Tidak bisa menghapus lampiran tugas yang sudah selesai.']);
        }

        // Hapus file fisik dari storage (kecuali link)
        if ($attachment->tipe_file !== 'link') {
            Storage::disk('public')->delete($attachment->url_atau_path);
        }

        $attachment->delete();

        return back()->with('success', 'Lampiran berhasil dihapus.');
    }
}
