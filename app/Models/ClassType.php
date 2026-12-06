<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class ClassType extends Model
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

    public function classOfferings()
    {
        return $this->hasMany(ClassOffering::class);
    }
}
