<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class CoursePrerequisite extends Model
{
    use LogsActivity;

    protected $fillable = [
        'course_id',
        'prerequisite_course_id',
        'minimum_grade',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function prerequisite()
    {
        return $this->belongsTo(Course::class, 'prerequisite_course_id');
    }
}
