<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class StudyPlanHistory extends Model
{
    use LogsActivity;

    protected $fillable = [
        'study_plan_card_id',
        'action',
        'from_status',
        'to_status',
        'notes',
        'acted_by',
    ];

    public function studyPlanCard()
    {
        return $this->belongsTo(StudyPlanCard::class);
    }

    public function actedBy()
    {
        return $this->belongsTo(User::class, 'acted_by');
    }
}
