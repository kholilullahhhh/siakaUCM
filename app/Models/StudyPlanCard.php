<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class StudyPlanCard extends Model
{
    use LogsActivity;

    public const STATUSES = [
        'draft' => 'Draft',
        'submitted' => 'Diajukan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'revised' => 'Perlu Revisi',
    ];

    public const EDITABLE_STATUSES = ['draft', 'revised', 'rejected'];

    protected $fillable = [
        'student_id',
        'semester_id',
        'academic_advisor_id',
        'status',
        'total_sks',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected $casts = [
        'total_sks' => 'integer',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function academicAdvisor()
    {
        return $this->belongsTo(Lecturer::class, 'academic_advisor_id');
    }

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function details()
    {
        return $this->hasMany(StudyPlanDetail::class);
    }

    public function activeDetails()
    {
        return $this->hasMany(StudyPlanDetail::class)->where('study_plan_details.status', 'active');
    }

    public function histories()
    {
        return $this->hasMany(StudyPlanHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }
}
