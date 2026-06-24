<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    /**
     * POST /api/tasks/{task}/attachments
     * Upload gambar/video/file atau tambah link URL sebagai bukti penyelesaian.
     */
    public function store(Request $request, Task $task): JsonResponse
    {
        $user = $request->user();

        if ($task->assignee_id !== $user->id && !$user->isLeader()) {
            return response()->json(['message' => 'Tidak diizinkan menambah lampiran.'], 403);
        }

        if ($task->status === 'selesai') {
            return response()->json(['message' => 'Tugas sudah selesai, tidak bisa menambah lampiran.'], 422);
        }

        $request->validate([
            'tipe_file' => 'required|in:gambar,video,file,link',
            'url_input' => 'required_if:tipe_file,link|nullable|url|max:500',
            'file'      => 'required_unless:tipe_file,link|file|max:51200',
        ]);

        $tipe = $request->tipe_file;

        if ($tipe === 'link') {
            $attachment = Attachment::create([
                'task_id'       => $task->id,
                'uploader_id'   => $user->id,
                'nama_file'     => $request->url_input,
                'tipe_file'     => 'link',
                'url_atau_path' => $request->url_input,
                'ukuran_bytes'  => null,
            ]);
        } else {
            $mimeRules = [
                'gambar' => 'mimes:jpg,jpeg,png,webp,gif',
                'video'  => 'mimes:mp4,mov,avi,mkv,webm',
                'file'   => 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip',
            ];
            $request->validate(['file' => $mimeRules[$tipe]]);

            $uploaded = $request->file('file');
            $path     = $uploaded->store("attachments/{$task->id}", 'public');

            $attachment = Attachment::create([
                'task_id'       => $task->id,
                'uploader_id'   => $user->id,
                'nama_file'     => $uploaded->getClientOriginalName(),
                'tipe_file'     => $tipe,
                'url_atau_path' => $path,
                'ukuran_bytes'  => $uploaded->getSize(),
            ]);
        }

        return response()->json([
            'message'    => 'Lampiran berhasil ditambahkan!',
            'attachment' => [
                'id'         => $attachment->id,
                'nama_file'  => $attachment->nama_file,
                'tipe_file'  => $attachment->tipe_file,
                'public_url' => $attachment->public_url,
            ],
        ], 201);
    }

    /**
     * DELETE /api/attachments/{attachment}
     */
    public function destroy(Request $request, Attachment $attachment): JsonResponse
    {
        $user = $request->user();

        if ($attachment->uploader_id !== $user->id && !$user->isLeader()) {
            return response()->json(['message' => 'Tidak diizinkan menghapus lampiran ini.'], 403);
        }

        if ($attachment->task->status === 'selesai') {
            return response()->json(['message' => 'Tidak bisa hapus lampiran tugas yang sudah selesai.'], 422);
        }

        if ($attachment->tipe_file !== 'link') {
            Storage::disk('public')->delete($attachment->url_atau_path);
        }

        $attachment->delete();

        return response()->json(['message' => 'Lampiran berhasil dihapus.']);
    }
}
