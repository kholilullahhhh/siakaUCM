<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class ClassParticipant extends Model
{
    use LogsActivity;

    protected $fillable = [
        'class_offering_id',
        'student_id',
        'status',
        'enrolled_at',
        'dropped_at',
    ];

    protected $casts = [
        'enrolled_at' => 'datetime',
        'dropped_at' => 'datetime',
    ];

    public function classOffering()
    {
        return $this->belongsTo(ClassOffering::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
