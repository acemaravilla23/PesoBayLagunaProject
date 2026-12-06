<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $table = 'users';
    protected $primaryKey = 'user_id';

    protected $fillable = [
        'firstname',
        'lastname',
        'email',
        'password',
        'role',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Relationships
    public function adminInfo()
    {
        return $this->hasOne(\App\Models\General\AdminInfo::class, 'user_id', 'user_id');
    }

    public function spesInfo()
    {
        return $this->hasOne(\App\Models\Spes\Core\SpesInfo::class, 'user_id', 'user_id');
    }

    public function spes()
    {
        return $this->hasOne(\App\Models\Spes\Core\Spes::class, 'user_id', 'user_id');
    }

    public function announcements()
    {
        return $this->hasMany(\App\Models\General\Announcement::class, 'created_by', 'user_id');
    }

    public function notifications()
    {
        return $this->hasMany(\App\Models\General\Notification::class, 'user_id', 'user_id');
    }

    public function activityLogs()
    {
        return $this->hasMany(\App\Models\Logs\ActivityLog::class, 'user_id', 'user_id');
    }

    public function loginActivities()
    {
        return $this->hasMany(\App\Models\Logs\LoginActivity::class, 'user_id', 'user_id');
    }
}

