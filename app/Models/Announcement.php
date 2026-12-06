<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    use LogsActivity, SoftDeletes;

    public const SCOPES = [
        'all' => 'Semua Pengguna',
        'role' => 'Role',
        'faculty' => 'Fakultas',
        'study_program' => 'Program Studi',
        'cohort' => 'Angkatan',
        'user' => 'Pengguna Tertentu',
    ];

    protected $fillable = [
        'title',
        'slug',
        'content',
        'audience_scope',
        'publish_start',
        'publish_end',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'publish_start' => 'datetime',
        'publish_end' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function targets()
    {
        return $this->hasMany(AnnouncementTarget::class);
    }

    public function reads()
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCurrentlyVisible(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();

        if ($this->publish_start && $now->lt($this->publish_start)) {
            return false;
        }

        if ($this->publish_end && $now->gt($this->publish_end)) {
            return false;
        }

        return true;
    }
}
