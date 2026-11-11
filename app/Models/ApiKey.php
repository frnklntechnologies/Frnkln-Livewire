<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    use Auditable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'created_by',
        'name',
        'key_prefix',
        'key_hash',
        'key_token',
        'scopes',
        'allowed_ips',
        'rate_limit',
        'is_active',
        'last_used_at',
        'last_used_ip',
        'expires_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'key_token' => 'encrypted',
            'scopes' => 'array',
            'allowed_ips' => 'array',
            'rate_limit' => 'integer',
            'is_active' => 'boolean',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * User who created the API key.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Generate a new plaintext token, its display prefix, and its SHA-256 hash.
     *
     * @return array{plainTextToken: string, prefix: string, hash: string}
     */
    public static function generateToken(): array
    {
        $random = Str::random(40);
        $plainTextToken = 'frk_live_'.$random;
        $prefix = 'frk_live_'.substr($random, 0, 4).'...'.substr($random, -4);
        $hash = hash('sha256', $plainTextToken);

        return [
            'plainTextToken' => $plainTextToken,
            'prefix' => $prefix,
            'hash' => $hash,
        ];
    }

    /**
     * Check if the API key has the given scope.
     */
    public function hasScope(string $scope): bool
    {
        $scopes = $this->scopes ?? [];

        if (in_array('*', $scopes, true)) {
            return true;
        }

        return in_array($scope, $scopes, true);
    }

    /**
     * Determine whether the key has expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Determine whether the key is currently active and valid.
     */
    public function isValid(): bool
    {
        return $this->is_active && ! $this->isExpired();
    }

    /**
     * Check whether an incoming IP address matches allowed IP ranges or addresses.
     */
    public function isValidForIp(?string $ip): bool
    {
        if (empty($this->allowed_ips)) {
            return true;
        }

        if ($ip === null || $ip === '') {
            return false;
        }

        foreach ($this->allowed_ips as $allowed) {
            $allowed = trim((string) $allowed);

            if ($allowed === '*' || $allowed === $ip) {
                return true;
            }

            // Check CIDR block (e.g. 192.168.1.0/24)
            if (str_contains($allowed, '/')) {
                [$subnet, $bits] = explode('/', $allowed, 2);
                $ipLong = ip2long($ip);
                $subnetLong = ip2long($subnet);

                if ($ipLong !== false && $subnetLong !== false) {
                    $mask = -1 << (32 - (int) $bits);
                    if (($ipLong & $mask) === ($subnetLong & $mask)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
