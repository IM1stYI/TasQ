<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class Task extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title', 'description', 'is_personal', 'priority',
        'category_id', 'kategori', 'status', 'tgl_mulai',
        'tgl_tenggat', 'creator_id', 'assignee_id', 'team_id',
        'completed_at', 'auto_delete_days', 'gdrive_url', 'classroom_url',
    ];

    protected $casts = [
        'is_personal'  => 'boolean',
        'tgl_mulai'    => 'date',
        'tgl_tenggat'  => 'date',
        'completed_at' => 'datetime',
    ];

    // ─── Relations ───────────────────────────────────────────

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // ─── Accessors ───────────────────────────────────────────

    public function getIsOverdueAttribute(): bool
    {
        return $this->status !== 'selesai'
            && Carbon::parse($this->tgl_tenggat)->isPast();
    }

    public function getShouldAutoDeleteAttribute(): bool
    {
        if ($this->status !== 'selesai' || !$this->auto_delete_days || !$this->completed_at) {
            return false;
        }
        return Carbon::parse($this->completed_at)
            ->addDays($this->auto_delete_days)
            ->isPast();
    }

    public function getPriorityValueAttribute(): int
    {
        return match ($this->priority) {
            'tinggi' => 0,
            'sedang' => 1,
            default  => 2,
        };
    }

    // ─── Scopes ──────────────────────────────────────────────

    /**
     * Scope tugas berdasarkan role:
     *
     * Leader  → semua tugas tim (bisa lihat tugas semua member)
     *           + tugas personal milik sendiri
     *
     * Member  → hanya tugas organisasi yang di-assign ke DIA
     *           + tugas personal milik sendiri
     *
     * Personal → hanya tugas personal milik sendiri
     */
    public function scopeForUser($query, User $user)
    {
        if ($user->isLeader()) {
            // Leader: semua tugas tim + tugas personal sendiri
            return $query->where(function ($q) use ($user) {
                $q->where(function ($orgQuery) use ($user) {
                    // Semua tugas organisasi milik tim
                    $orgQuery->where('is_personal', false)
                             ->where('team_id', $user->team_id);
                })->orWhere(function ($personalQuery) use ($user) {
                    // Tugas personal sendiri
                    $personalQuery->where('is_personal', true)
                                  ->where('assignee_id', $user->id);
                });
            });
        }

        if ($user->isMember()) {
            // Member: HANYA tugas organisasi yang di-assign ke dia + personal sendiri
            return $query->where(function ($q) use ($user) {
                $q->where(function ($orgQuery) use ($user) {
                    // Tugas organisasi yang di-assign ke member ini saja
                    $orgQuery->where('is_personal', false)
                             ->where('assignee_id', $user->id);
                })->orWhere(function ($personalQuery) use ($user) {
                    // Tugas personal sendiri
                    $personalQuery->where('is_personal', true)
                                  ->where('assignee_id', $user->id);
                });
            });
        }

        // Personal: hanya tugas milik sendiri
        return $query->where('assignee_id', $user->id);
    }

    public function scopeByPriority($query, string $priority)
    {
        return $query->where('priority', $priority);
    }

    public function scopeByKategori($query, string $kategori)
    {
        return $query->where('kategori', $kategori);
    }

    public function scopeOrganisasi($query)
    {
        return $query->where('is_personal', false);
    }

    public function scopePersonal($query)
    {
        return $query->where('is_personal', true);
    }
}