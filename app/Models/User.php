<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'name',
        'email',
        'phone',
        'preferred_locale',
        'is_active',
        'password',
        'last_login_at',
        'last_login_ip',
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
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function hasRole(string|array $roles): bool
    {
        if (!$this->is_active || !$this->role || !$this->role->is_active) {
            return false;
        }

        return in_array($this->role->slug, (array) $roles, true);
    }

    public function hasPermission(string $permission): bool
    {
        if (!$this->is_active || !$this->role || !$this->role->is_active) {
            return false;
        }

        $this->role->loadMissing('permissions');

        return $this->role->permissions->contains('slug', $permission);
    }

    public function sendPasswordResetNotification($token): void
    {
        $currentLocale = app()->getLocale();
        $locale = !app()->runningInConsole() && in_array($currentLocale, ['id', 'en', 'ar'], true)
            ? $currentLocale
            : (in_array($this->preferred_locale, ['id', 'en', 'ar'], true)
                ? $this->preferred_locale
                : config('app.locale', 'id'));

        $this->notify(new ResetPasswordNotification((string) $token, $locale));
    }
}