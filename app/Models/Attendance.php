<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use LogsActivity;

    public const STATUSES = [
        'hadir' => 'Hadir',
        'izin' => 'Izin',
        'sakit' => 'Sakit',
        'alpa' => 'Alpa',
    ];

    protected $fillable = [
        'attendance_session_id',
        'student_id',
        'status',
        'note',
        'recorded_by',
        'corrected_at',
        'correction_note',
    ];

    protected $casts = [
        'corrected_at' => 'datetime',
    ];

    public function attendanceSession()
    {
        return $this->belongsTo(AttendanceSession::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
