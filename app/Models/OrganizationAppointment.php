<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class OrganizationAppointment extends Model
{
    use LogsActivity;

    public const STATUSES = ['draft' => 'Draft', 'needs_verification' => 'Perlu Verifikasi', 'published' => 'Dipublikasi', 'archived' => 'Diarsipkan'];

    protected $fillable = [
        'organization_position_id', 'organization_person_id', 'start_date', 'end_date', 'status', 'notes',
    ];

    protected $casts = ['start_date' => 'date', 'end_date' => 'date'];

    public function position()
    {
        return $this->belongsTo(OrganizationPosition::class, 'organization_position_id');
    }

    public function person()
    {
        return $this->belongsTo(OrganizationPerson::class, 'organization_person_id');
    }
}
