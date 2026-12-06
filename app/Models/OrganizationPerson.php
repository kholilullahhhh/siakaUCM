<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrganizationPerson extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = [
        'user_id', 'full_name', 'title_prefix', 'title_suffix', 'photo', 'description',
        'employee_number', 'email_public', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function appointments()
    {
        return $this->hasMany(OrganizationAppointment::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return trim(($this->title_prefix ? $this->title_prefix.' ' : '').$this->full_name.($this->title_suffix ? ', '.$this->title_suffix : ''));
    }
}
