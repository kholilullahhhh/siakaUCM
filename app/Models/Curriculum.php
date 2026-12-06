<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Curriculum extends Model
{
    use LogsActivity, SoftDeletes;

    protected $table = 'curriculums';

    protected $fillable = [
        'study_program_id',
        'academic_year_id',
        'code',
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function studyProgram()
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function curriculumCourses()
    {
        return $this->hasMany(CurriculumCourse::class);
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'curriculum_courses')
            ->withPivot(['semester_no', 'is_required', 'is_active'])
            ->withTimestamps();
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }
}
