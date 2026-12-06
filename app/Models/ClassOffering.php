<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class ClassOffering extends Model
{
    use LogsActivity;

    protected $fillable = [
        'semester_id',
        'course_id',
        'study_program_id',
        'curriculum_id',
        'class_type_id',
        'class_code',
        'capacity',
        'room_id',
        'is_active',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'is_active' => 'boolean',
    ];

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function studyProgram()
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function curriculum()
    {
        return $this->belongsTo(Curriculum::class);
    }

    public function classType()
    {
        return $this->belongsTo(ClassType::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function teachingAssignments()
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    public function lecturers()
    {
        return $this->belongsToMany(Lecturer::class, 'teaching_assignments')
            ->withPivot(['role', 'is_active'])
            ->withTimestamps();
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }

    public function participants()
    {
        return $this->hasMany(ClassParticipant::class);
    }

    public function studyPlanDetails()
    {
        return $this->hasMany(StudyPlanDetail::class);
    }

    public function attendanceSessions()
    {
        return $this->hasMany(AttendanceSession::class);
    }

    public function assessmentComponents()
    {
        return $this->hasMany(AssessmentComponent::class)->orderBy('sort_order')->orderBy('id');
    }

    public function courseGrades()
    {
        return $this->hasMany(CourseGrade::class);
    }
}
