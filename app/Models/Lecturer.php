<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lecturer extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = [
        'user_id',
        'nidn',
        'nip',
        'name',
        'email',
        'phone',
        'study_program_id',
        'academic_position',
        'employment_status',
        'photo',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function studyProgram()
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function academicAdvisors()
    {
        return $this->hasMany(StudentAcademicAdvisor::class);
    }

    public function advisees()
    {
        return $this->belongsToMany(Student::class, 'student_academic_advisors')
            ->withPivot(['academic_year_id', 'is_active', 'assigned_by'])
            ->withTimestamps();
    }

    public function teachingAssignments()
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    public function taughtOfferings()
    {
        return $this->belongsToMany(ClassOffering::class, 'teaching_assignments')
            ->withPivot(['role', 'is_active'])
            ->withTimestamps();
    }

    public function studyPlanCards()
    {
        return $this->hasMany(StudyPlanCard::class, 'academic_advisor_id');
    }
}
