<?php

namespace App\Models;

use App\Auth\Notifications\ResetPasswordNotification;
use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Database\Factories\UserFactory;
use Frnkln\Plugins\PluginManager;
use Frnkln\Support\Traits\HasDynamicRelations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasDynamicRelations, HasFactory, HasRoles, HasUuid, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'avatar',
        'phone',
        'is_active',
        'password',
        'bio',
        'birthday',
        'urls',
        'signature',
        'matricula',
        'notification_preferences',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
        'dashboard_layout',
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
            'two_factor_confirmed_at' => 'datetime',
            'birthday' => 'date',
            'urls' => 'array',
            'is_active' => 'boolean',
            'notification_preferences' => 'array',
            'dashboard_layout' => 'array',
        ];
    }

    /**
     * Determine whether the user wants to receive notifications.
     */
    public function wantsNotifications(): bool
    {
        return (bool) ($this->notification_preferences['enabled'] ?? true);
    }

    /**
     * Determine whether the user wants to receive notifications of a specific category (legacy fallback).
     */
    public function wantsNotificationCategory(string $category): bool
    {
        if (! $this->wantsNotifications()) {
            return false;
        }

        return (bool) ($this->notification_preferences['categories'][$category] ?? true);
    }

    /**
     * Determine whether the user wants to receive notifications through a specific delivery channel.
     */
    public function wantsNotificationChannel(string $channel): bool
    {
        if (! $this->wantsNotifications()) {
            return false;
        }

        return (bool) ($this->notification_preferences['channels'][$channel] ?? true);
    }

    /**
     * Determine whether the user wants in-app panel notifications for a specific module.
     */
    public function wantsInAppNotification(string $module): bool
    {
        if (! $this->wantsNotifications()) {
            return false;
        }

        if (isset($this->notification_preferences['modules'][$module]['in_app'])) {
            return (bool) $this->notification_preferences['modules'][$module]['in_app'];
        }

        // Backward compatibility fallback
        if (isset($this->notification_preferences['channels']['in_app']) && ! $this->notification_preferences['channels']['in_app']) {
            return false;
        }

        $legacyCategory = match ($module) {
            'security' => 'security',
            'system' => 'system',
            default => 'content',
        };

        return (bool) ($this->notification_preferences['categories'][$legacyCategory] ?? true);
    }

    /**
     * Determine whether the user wants email notifications for a specific module.
     */
    public function wantsEmailNotification(string $module): bool
    {
        if (! $this->wantsNotifications()) {
            return false;
        }

        if (isset($this->notification_preferences['modules'][$module]['email'])) {
            return (bool) $this->notification_preferences['modules'][$module]['email'];
        }

        // Backward compatibility fallback
        if (isset($this->notification_preferences['channels']['email']) && ! $this->notification_preferences['channels']['email']) {
            return false;
        }

        $legacyCategory = match ($module) {
            'security' => 'security',
            'system' => 'system',
            default => 'content',
        };

        if (isset($this->notification_preferences['categories'][$legacyCategory]) && ! $this->notification_preferences['categories'][$legacyCategory]) {
            return false;
        }

        // Default email behavior: core modules and registered plugin notification modules
        if (in_array($module, ['security', 'system', 'contacts', 'blog'], true)) {
            return (bool) ($this->notification_preferences['channels']['email'] ?? true);
        }

        if (app()->bound(PluginManager::class)) {
            try {
                $pluginModules = app(PluginManager::class)->getNotificationModules();
                if (isset($pluginModules[$module])) {
                    return (bool) ($this->notification_preferences['channels']['email'] ?? true);
                }
            } catch (\Throwable) {
                // Fall through if resolution fails
            }
        }

        return false;
    }

    /**
     * Send the password reset notification.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification((string) $token));
    }

    /**
     * Get the social accounts associated with the user.
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }
}
