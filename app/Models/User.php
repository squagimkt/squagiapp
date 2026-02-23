<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\ResetPasswordNotification;
use App\Traits\HasActivityLogging;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasActivityLogging;

    protected $appends = ['name'];

    const ROLE_ADMIN = 'admin';
    const ROLE_USER = 'user';
    const ROLE_DESIGNER = 'designer';
    const ROLE_TRAFFIC_MANAGER = 'traffic_manager';
    const ROLE_DEVELOPER = 'developer';
    const ROLE_DEVELOPER_WP = 'developer_wp';
    const ROLE_MANAGER = 'manager';
    const ROLE_FINANCIAL = 'financial';
    const ROLE_ACCOUNTING = 'accounting';
    const ROLE_LAWYER = 'lawyer';
    const ROLE_SELLER = 'seller';

    // Roles que são consideradas "colaboradores" (acesso a áreas administrativas)
    const COLLABORATOR_ROLES = ['designer', 'traffic_manager', 'developer', 'developer_wp', 'manager', 'financial', 'accounting', 'lawyer', 'seller'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'password',
        'status',
        'role',
        'pix',
        'pix_type',
        'notify_push',
        'notify_sms',
        'notify_whatsapp',
        'notify_email',
        'idempotency_key',
        'idempotency_lock_at',
    ];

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
     * @var array<string,string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'status' => 'boolean',
        'notify_push' => 'boolean',
        'notify_sms' => 'boolean',
        'notify_whatsapp' => 'boolean',
        'notify_email' => 'boolean',
    ];

    /**
     * Prevent changing the user's role after creation.
     * Role may be set at creation time but must remain immutable afterwards.
     */
    protected static function booted(): void
    {
        static::updating(function ($user) {
            if ($user->isDirty('role')) {
                // Revert any attempted change to role so it stays as originally created.
                $user->role = $user->getOriginal('role');
            }
        });
    }

    /**
     * Send the password reset notification with our custom Portuguese mail.
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function getNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function companies()
    {
        return $this->belongsToMany(Company::class, 'company_users')
                    ->withPivot('role', 'status');
    }

    public function apiTokens()
    {
        return $this->hasMany(ApiToken::class);
    }
}
