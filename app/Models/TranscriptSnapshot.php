<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class TranscriptSnapshot extends Model
{
    use LogsActivity;

    protected $fillable = [
        'student_id',
        'generated_at',
        'total_sks',
        'total_grade_points',
        'ipk',
        'graduation_status',
        'payload',
        'generated_by',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
        'total_sks' => 'integer',
        'total_grade_points' => 'decimal:2',
        'ipk' => 'decimal:2',
        'payload' => 'array',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function generatedBy()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
