<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\LogsActivity;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, LogsActivity, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'faculty_id',
        'study_program_id',
        'avatar',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function faculty()
    {
        return $this->belongsTo(Faculty::class);
    }

    public function studyProgram()
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function studentProfile()
    {
        return $this->hasOne(Student::class);
    }

    public function lecturerProfile()
    {
        return $this->hasOne(Lecturer::class);
    }

    public function reviewedRegistrations()
    {
        return $this->hasMany(StudentRegistration::class, 'verified_by');
    }

    public function reviewedStudyPlans()
    {
        return $this->hasMany(StudyPlanCard::class, 'reviewed_by');
    }

    public function studyPlanHistories()
    {
        return $this->hasMany(StudyPlanHistory::class, 'acted_by');
    }

    public function announcements()
    {
        return $this->hasMany(Announcement::class, 'created_by');
    }

    public function announcementReads()
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    public function verifiedPayments()
    {
        return $this->hasMany(PaymentRecord::class, 'verified_by');
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function hasPermission($menuSlug, $action)
    {
        if (! $this->role) {
            return false;
        }

        // Super Admin bypass
        if ($this->role->slug === 'super-admin') {
            return true;
        }

        $menu = $this->role->menus()->where('menus.slug', $menuSlug)->first();
        if (! $menu) {
            return false;
        }

        return (bool) $menu->pivot->{"can_{$action}"};
    }
}
