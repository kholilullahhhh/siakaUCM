<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class BillingType extends Model
{
    use LogsActivity;

    protected $fillable = [
        'code',
        'name',
        'default_amount',
        'is_active',
    ];

    protected $casts = [
        'default_amount' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function studentBills()
    {
        return $this->hasMany(StudentBill::class);
    }
}
