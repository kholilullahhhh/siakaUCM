<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use LogsActivity, SoftDeletes;

    public const TYPES = [
        'wajib' => 'Wajib',
        'pilihan' => 'Pilihan',
        'mkwu' => 'MKU',
        'praktikum' => 'Praktikum',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'study_program_id',
        'code',
        'name',
        'sks',
        'semester_recommended',
        'type',
        'description',
        'is_active',
    ];

    protected $casts = [
        'sks' => 'integer',
        'semester_recommended' => 'integer',
        'is_active' => 'boolean',
    ];

    public function studyProgram()
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function curriculumCourses()
    {
        return $this->hasMany(CurriculumCourse::class);
    }

    public function curriculums()
    {
        return $this->belongsToMany(Curriculum::class, 'curriculum_courses')
            ->withPivot(['semester_no', 'is_required', 'is_active'])
            ->withTimestamps();
    }

    public function prerequisites()
    {
        return $this->belongsToMany(
            Course::class,
            'course_prerequisites',
            'course_id',
            'prerequisite_course_id'
        )->withPivot('minimum_grade')->withTimestamps();
    }

    public function requiredBy()
    {
        return $this->belongsToMany(
            Course::class,
            'course_prerequisites',
            'prerequisite_course_id',
            'course_id'
        )->withPivot('minimum_grade')->withTimestamps();
    }

    public function classOfferings()
    {
        return $this->hasMany(ClassOffering::class);
    }

    public function studyPlanDetails()
    {
        return $this->hasMany(StudyPlanDetail::class);
    }
}
