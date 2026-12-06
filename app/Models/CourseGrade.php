<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class CourseGrade extends Model
{
    use LogsActivity;

    public const STATUSES = [
        'draft' => 'Draft',
        'finalized' => 'Final',
        'published' => 'Dipublikasi',
    ];

    protected $fillable = [
        'student_id',
        'class_offering_id',
        'semester_id',
        'course_id',
        'course_code_snapshot',
        'course_name_snapshot',
        'sks_snapshot',
        'final_score',
        'letter_grade',
        'grade_point',
        'status',
        'finalized_at',
        'finalized_by',
        'published_at',
        'published_by',
    ];

    protected $casts = [
        'sks_snapshot' => 'integer',
        'final_score' => 'decimal:2',
        'grade_point' => 'decimal:2',
        'finalized_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function classOffering()
    {
        return $this->belongsTo(ClassOffering::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function finalizedBy()
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function publishedBy()
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
