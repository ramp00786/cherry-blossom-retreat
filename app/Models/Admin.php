<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    protected $fillable = ['name', 'username', 'password', 'must_change_password'];

    protected $hidden = ['password', 'remember_token', 'session_id'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'password_changed_at' => 'datetime',
        ];
    }

    // No "remember me": sessions always expire.
    public function getRememberTokenName()
    {
        return '';
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function passwordHistories()
    {
        return $this->hasMany(AdminPasswordHistory::class);
    }

    public function recoveryCodes()
    {
        return $this->hasMany(AdminRecoveryCode::class);
    }
}
