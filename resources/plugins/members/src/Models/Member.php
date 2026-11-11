<?php

namespace Plugins\Members\Models;

use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Plugins\Blueprints\Traits\HasBlueprints;
use Plugins\Members\Notifications\MemberResetPasswordNotification;

class Member extends Authenticatable
{
    use Auditable, HasBlueprints, HasFactory, HasUuid, Notifiable, SoftDeletes;

    protected $table = 'members';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'avatar',
        'bio',
        'birthday',
        'is_active',
        'email_verified_at',
        'metadata',
        'last_login_at',
        'last_login_ip',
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
            'password' => 'hashed',
            'is_active' => 'boolean',
            'birthday' => 'date',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    /**
     * Scope a query to only include active members.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Get member saved shipping/billing addresses.
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(MemberAddress::class);
    }

    /**
     * Send the password reset notification.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new MemberResetPasswordNotification((string) $token));
    }
}
