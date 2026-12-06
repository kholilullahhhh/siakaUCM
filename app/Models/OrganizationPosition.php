<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class OrganizationPosition extends Model
{
    use LogsActivity;

    public const STATUSES = ['draft' => 'Draft', 'needs_verification' => 'Perlu Verifikasi', 'published' => 'Dipublikasi', 'archived' => 'Diarsipkan'];

    protected $fillable = [
        'organization_period_id', 'parent_id', 'position_name', 'position_code', 'description',
        'level', 'sort_order', 'is_visible', 'status',
    ];

    protected $casts = ['level' => 'integer', 'sort_order' => 'integer', 'is_visible' => 'boolean'];

    public function period()
    {
        return $this->belongsTo(OrganizationPeriod::class, 'organization_period_id');
    }

    public function parent()
    {
        return $this->belongsTo(OrganizationPosition::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(OrganizationPosition::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function appointments()
    {
        return $this->hasMany(OrganizationAppointment::class);
    }

    public function currentAppointment()
    {
        return $this->hasOne(OrganizationAppointment::class)
            ->where('status', 'published')
            ->where('start_date', '<=', now()->toDateString())
            ->where(fn ($query) => $query->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString()))
            ->orderByDesc('start_date');
    }
}
