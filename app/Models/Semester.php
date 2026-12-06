<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Semester extends Model
{
    use LogsActivity;

    public const TYPES = [
        'ganjil' => 'Ganjil',
        'genap' => 'Genap',
        'antara' => 'Antara',
    ];

    protected $fillable = [
        'academic_year_id',
        'code',
        'name',
        'type',
        'start_date',
        'end_date',
        'registration_start',
        'registration_end',
        'krs_start',
        'krs_end',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'registration_start' => 'date',
        'registration_end' => 'date',
        'krs_start' => 'date',
        'krs_end' => 'date',
        'is_active' => 'boolean',
    ];

    public function academicYear()
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function academicCalendars()
    {
        return $this->hasMany(AcademicCalendar::class);
    }

    public function studentHistories()
    {
        return $this->hasMany(StudentAcademicHistory::class);
    }

    public function classOfferings()
    {
        return $this->hasMany(ClassOffering::class);
    }

    public function studentRegistrations()
    {
        return $this->hasMany(StudentRegistration::class);
    }

    public function studyPlanCards()
    {
        return $this->hasMany(StudyPlanCard::class);
    }

    public function semesterResults()
    {
        return $this->hasMany(SemesterResult::class);
    }

    public function courseGrades()
    {
        return $this->hasMany(CourseGrade::class);
    }

    public function studentBills()
    {
        return $this->hasMany(StudentBill::class);
    }
}
