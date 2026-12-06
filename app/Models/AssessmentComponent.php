<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class AssessmentComponent extends Model
{
    use LogsActivity;

    public const TYPES = [
        'tugas' => 'Tugas',
        'kuis' => 'Kuis',
        'uts' => 'UTS',
        'uas' => 'UAS',
        'praktikum' => 'Praktikum',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'class_offering_id',
        'name',
        'type',
        'weight',
        'max_score',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'weight' => 'decimal:2',
        'max_score' => 'decimal:2',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function classOffering()
    {
        return $this->belongsTo(ClassOffering::class);
    }

    public function studentAssessments()
    {
        return $this->hasMany(StudentAssessment::class);
    }
}
