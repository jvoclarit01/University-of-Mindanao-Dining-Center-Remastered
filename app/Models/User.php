<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'first_name',
        'last_name',
        'role',
        'is_active',
        'failed_login_attempts',
        'locked_until',
        'password_changed_at',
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at'      => 'datetime',
            'locked_until'           => 'datetime',
            'password_changed_at'    => 'datetime',
            'failed_login_attempts'  => 'integer',
            'is_active'              => 'boolean',
            'password'               => 'hashed',
        ];
    }

    /**
     * Whether the account is currently locked out under §4.10.f.
     */
    public function isLockedOut(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function passwordHistories()
    {
        return $this->hasMany(\App\Models\PasswordHistory::class);
    }

    /**
     * §4.10.f: 90-day rotation. Returns true if the user's current
     * password is older than the rotation window or has never been set.
     */
    public function passwordRotationDue(int $maxAgeDays = 90): bool
    {
        return $this->password_changed_at === null
            || $this->password_changed_at->lt(now()->subDays($maxAgeDays));
    }
}
