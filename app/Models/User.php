<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'jabatan',
        'team_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    // ─── Relations ───────────────────────────────────────────

    /** Tim yang diikuti user ini */
    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    /** Tim yang dibuat oleh user ini (jika Leader) */
    public function ownedTeam()
    {
        return $this->hasOne(Team::class, 'leader_id');
    }

    /** Semua tugas yang dibuat user ini */
    public function createdTasks()
    {
        return $this->hasMany(Task::class, 'creator_id');
    }

    /** Semua tugas yang di-assign ke user ini */
    public function assignedTasks()
    {
        return $this->hasMany(Task::class, 'assignee_id');
    }

    /** Lampiran yang diupload user ini */
    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'uploader_id');
    }

    // ─── Helpers ─────────────────────────────────────────────

    public function isLeader(): bool
    {
        return $this->role === 'Leader';
    }

    public function isMember(): bool
    {
        return $this->role === 'Member';
    }

    public function isPersonal(): bool
    {
        return $this->role === 'Personal';
    }
}
