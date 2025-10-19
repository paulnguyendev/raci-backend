<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'full_name',
        'email',
        'password',
        'role',
        'avatar_url',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
    ];

    /**
     * Get tasks where user is responsible (developer)
     */
    public function responsibleTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'responsible_id');
    }

    /**
     * Get tasks where user is consulted (mentor)
     */
    public function consultedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'consulted_id');
    }

    /**
     * Get tasks where user is accountable (approver)
     */
    public function accountableTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'accountable_id');
    }

    /**
     * Get all comments created by this user
     */
    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }

    /**
     * Get all activity logs created by this user
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(TaskActivityLog::class);
    }

    /**
     * Get notification preferences for this user
     */
    public function notificationPrefs(): HasOne
    {
        return $this->hasOne(UserNotificationPref::class);
    }

    /**
     * Get all notifications for this user
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
