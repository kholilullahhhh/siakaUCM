<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class AcademicLevel extends Model
{
    use LogsActivity;

    protected $fillable = [
        'code',
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function studyPrograms()
    {
        return $this->hasMany(StudyProgram::class);
    }
}
