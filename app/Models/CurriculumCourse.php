<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class CurriculumCourse extends Model
{
    use LogsActivity;

    protected $fillable = [
        'curriculum_id',
        'course_id',
        'semester_no',
        'is_required',
        'is_active',
    ];

    protected $casts = [
        'semester_no' => 'integer',
        'is_required' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function curriculum()
    {
        return $this->belongsTo(Curriculum::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
