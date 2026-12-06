<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class AcademicCalendar extends Model
{
    use LogsActivity;

    public const EVENT_TYPES = [
        'perkuliahan' => 'Perkuliahan',
        'ujian' => 'Ujian',
        'libur' => 'Libur',
        'registrasi' => 'Registrasi',
        'krs' => 'KRS',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'semester_id',
        'title',
        'description',
        'event_type',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }
}
