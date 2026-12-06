<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = [
        'building_id',
        'code',
        'name',
        'capacity',
        'floor',
        'is_active',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'is_active' => 'boolean',
    ];

    public function building()
    {
        return $this->belongsTo(Building::class);
    }

    public function classOfferings()
    {
        return $this->hasMany(ClassOffering::class);
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }
}
