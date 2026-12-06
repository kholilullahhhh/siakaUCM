<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class StudentBill extends Model
{
    use LogsActivity;

    public const STATUSES = [
        'unpaid' => 'Belum Dibayar',
        'partial' => 'Dibayar Sebagian',
        'paid' => 'Lunas',
        'waived' => 'Dibebaskan',
    ];

    protected $fillable = [
        'student_id',
        'semester_id',
        'billing_type_id',
        'amount',
        'due_date',
        'status',
        'description',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'due_date' => 'date',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function billingType()
    {
        return $this->belongsTo(BillingType::class);
    }

    public function payments()
    {
        return $this->hasMany(PaymentRecord::class);
    }
}
