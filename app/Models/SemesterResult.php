<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class SemesterResult extends Model
{
    use LogsActivity;

    protected $fillable = [
        'student_id',
        'semester_id',
        'total_sks',
        'ips',
        'ipk',
        'computed_at',
        'is_published',
    ];

    protected $casts = [
        'total_sks' => 'integer',
        'ips' => 'decimal:2',
        'ipk' => 'decimal:2',
        'computed_at' => 'datetime',
        'is_published' => 'boolean',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }
}
