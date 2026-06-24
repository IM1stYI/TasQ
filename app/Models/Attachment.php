<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    protected $fillable = [
        'task_id',
        'uploader_id',
        'nama_file',
        'tipe_file',
        'url_atau_path',
        'ukuran_bytes',
    ];

    // ─── Relations ───────────────────────────────────────────

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploader_id');
    }

    // ─── Accessors ───────────────────────────────────────────

    public function getIconAttribute(): string
    {
        return match ($this->tipe_file) {
            'gambar' => 'image',
            'video'  => 'video',
            'link'   => 'link',
            default  => 'file',
        };
    }

    /** URL publik untuk file yang disimpan di storage */
    public function getPublicUrlAttribute(): string
    {
        if ($this->tipe_file === 'link') {
            return $this->url_atau_path;
        }
        return asset('storage/' . $this->url_atau_path);
    }
}
