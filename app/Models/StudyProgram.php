<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudyProgram extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = [
        'faculty_id',
        'academic_level_id',
        'code',
        'name',
        'slug',
        'head_name',
        'accreditation',
        'total_sks_required',
        'description',
        'image_path',
        'is_active',
    ];

    protected $casts = [
        'total_sks_required' => 'integer',
        'is_active' => 'boolean',
    ];

    public function faculty()
    {
        return $this->belongsTo(Faculty::class);
    }

    public function academicLevel()
    {
        return $this->belongsTo(AcademicLevel::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function curriculums()
    {
        return $this->hasMany(Curriculum::class);
    }

    public function courses()
    {
        return $this->hasMany(Course::class);
    }

    public function lecturers()
    {
        return $this->hasMany(Lecturer::class);
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }

    public function classOfferings()
    {
        return $this->hasMany(ClassOffering::class);
    }

    public function scopePublicActive($query)
    {
        return $query->where('is_active', true)->whereNotNull('slug');
    }
}
