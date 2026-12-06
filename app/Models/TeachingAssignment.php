<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class TeachingAssignment extends Model
{
    use LogsActivity;

    public const ROLES = [
        'utama' => 'Utama',
        'anggota' => 'Anggota',
        'praktikum' => 'Praktikum',
    ];

    protected $fillable = [
        'class_offering_id',
        'lecturer_id',
        'role',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function classOffering()
    {
        return $this->belongsTo(ClassOffering::class);
    }

    public function lecturer()
    {
        return $this->belongsTo(Lecturer::class);
    }
}
