<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class AttendanceSession extends Model
{
    use LogsActivity;

    public const STATUSES = [
        'scheduled' => 'Terjadwal',
        'open' => 'Dibuka',
        'closed' => 'Ditutup',
    ];

    protected $fillable = [
        'class_offering_id',
        'meeting_no',
        'session_date',
        'start_time',
        'end_time',
        'topic',
        'status',
        'opened_by',
        'closed_by',
    ];

    protected $casts = [
        'meeting_no' => 'integer',
        'session_date' => 'date',
    ];

    public function classOffering()
    {
        return $this->belongsTo(ClassOffering::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function openedBy()
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closedBy()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
