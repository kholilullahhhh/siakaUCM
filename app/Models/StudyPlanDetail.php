<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class StudyPlanDetail extends Model
{
    use LogsActivity;

    protected $fillable = [
        'study_plan_card_id',
        'class_offering_id',
        'sks_snapshot',
        'status',
    ];

    protected $casts = [
        'sks_snapshot' => 'integer',
    ];

    public function studyPlanCard()
    {
        return $this->belongsTo(StudyPlanCard::class);
    }

    public function classOffering()
    {
        return $this->belongsTo(ClassOffering::class);
    }
}
