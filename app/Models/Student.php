<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use LogsActivity, SoftDeletes;

    public const STATUSES = [
        'active' => 'Aktif',
        'leave' => 'Cuti',
        'inactive' => 'Tidak Aktif',
        'graduated' => 'Lulus',
        'dropped_out' => 'Putus Studi',
    ];

    public const GENDERS = [
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
    ];

    protected $fillable = [
        'user_id',
        'nim',
        'name',
        'birth_place',
        'birth_date',
        'gender',
        'address',
        'email',
        'phone',
        'study_program_id',
        'curriculum_id',
        'entry_year',
        'admission_path',
        'entry_date',
        'status',
        'photo',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'entry_date' => 'date',
        'entry_year' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function studyProgram()
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function curriculum()
    {
        return $this->belongsTo(Curriculum::class);
    }

    public function academicHistories()
    {
        return $this->hasMany(StudentAcademicHistory::class)
            ->orderByDesc('effective_date')
            ->orderByDesc('id');
    }

    public function academicAdvisors()
    {
        return $this->hasMany(StudentAcademicAdvisor::class);
    }

    public function advisors()
    {
        return $this->belongsToMany(Lecturer::class, 'student_academic_advisors')
            ->withPivot(['academic_year_id', 'is_active', 'assigned_by'])
            ->withTimestamps();
    }

    public function registrations()
    {
        return $this->hasMany(StudentRegistration::class);
    }

    public function studyPlanCards()
    {
        return $this->hasMany(StudyPlanCard::class);
    }

    public function classParticipants()
    {
        return $this->hasMany(ClassParticipant::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function studentAssessments()
    {
        return $this->hasMany(StudentAssessment::class);
    }

    public function courseGrades()
    {
        return $this->hasMany(CourseGrade::class);
    }

    public function semesterResults()
    {
        return $this->hasMany(SemesterResult::class);
    }

    public function transcriptSnapshots()
    {
        return $this->hasMany(TranscriptSnapshot::class);
    }

    public function bills()
    {
        return $this->hasMany(StudentBill::class);
    }
}
