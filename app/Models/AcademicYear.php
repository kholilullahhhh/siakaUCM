<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class AcademicYear extends Model
{
    use LogsActivity;

    protected $fillable = [
        'code',
        'name',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function semesters()
    {
        return $this->hasMany(Semester::class);
    }

    public function curriculums()
    {
        return $this->hasMany(Curriculum::class);
    }

    public function studentHistories()
    {
        return $this->hasMany(StudentAcademicHistory::class);
    }

    public function studentAdvisors()
    {
        return $this->hasMany(StudentAcademicAdvisor::class);
    }
}
