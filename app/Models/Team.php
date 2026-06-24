<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Team extends Model
{
    protected $fillable = [
        'nama_team',
        'invite_code',
        'leader_id',
    ];

    // ─── Relations ───────────────────────────────────────────

    /** Leader tim */
    public function leader()
    {
        return $this->belongsTo(User::class, 'leader_id');
    }

    /** Semua anggota tim (termasuk leader) */
    public function members()
    {
        return $this->hasMany(User::class);
    }

    /** Tugas-tugas tim */
    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    // ─── Helpers ─────────────────────────────────────────────

    /** Generate kode invite unik */
    public static function generateInviteCode(string $prefix): string
    {
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $prefix), 0, 5));
        do {
            $code = $prefix . '-' . strtoupper(Str::random(4));
        } while (self::where('invite_code', $code)->exists());

        return $code;
    }

    public function getInviteLinkAttribute(): string
    {
        return url('/join/' . $this->invite_code);
    }
}
