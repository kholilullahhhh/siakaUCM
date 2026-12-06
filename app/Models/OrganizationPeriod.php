<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class OrganizationPeriod extends Model
{
    use LogsActivity;

    public const STATUSES = ['draft' => 'Draft', 'needs_verification' => 'Perlu Verifikasi', 'published' => 'Dipublikasi', 'archived' => 'Diarsipkan'];

    protected $fillable = [
        'name', 'start_date', 'end_date', 'status', 'is_active', 'published_at', 'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function positions()
    {
        return $this->hasMany(OrganizationPosition::class)->orderBy('level')->orderBy('sort_order')->orderBy('id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
