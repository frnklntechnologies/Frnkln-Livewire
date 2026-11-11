<?php

namespace Frnkln\Support\Locks;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class EditLockManager
{
    public const DEFAULT_TTL = 120; // 2 minutes

    /**
     * Check if editing lock is globally enabled in settings.
     */
    public function isEnabled(): bool
    {
        return filter_var(Setting::getValue('tables.enable_edit_lock', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Cache key for a resource lock.
     */
    public function key(string $type, string|int $id): string
    {
        return "edit_lock:{$type}:{$id}";
    }

    /**
     * Attempt to acquire an edit lock on a resource.
     *
     * @return array{acquired: bool, is_locked: bool, lock: ?array}
     */
    public function acquire(string $type, string|int $id, ?User $user = null): array
    {
        if (! $this->isEnabled() || ! $user) {
            return [
                'acquired' => true,
                'is_locked' => false,
                'lock' => null,
            ];
        }

        $key = $this->key($type, $id);
        $current = Cache::get($key);

        if ($current && (string) ($current['user_id'] ?? '') !== (string) $user->id) {
            return [
                'acquired' => false,
                'is_locked' => true,
                'lock' => $this->formatLock($current, $user),
            ];
        }

        $now = now();
        $payload = [
            'user_id' => $user->id,
            'user_uuid' => $user->uuid,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'avatar_url' => $user->avatar ? (str_starts_with($user->avatar, 'http') ? $user->avatar : asset($user->avatar)) : null,
            'locked_at' => $current['locked_at'] ?? $now->toISOString(),
            'expires_at' => $now->copy()->addSeconds(self::DEFAULT_TTL)->toISOString(),
        ];

        Cache::put($key, $payload, self::DEFAULT_TTL);

        return [
            'acquired' => true,
            'is_locked' => true,
            'lock' => $this->formatLock($payload, $user),
        ];
    }

    /**
     * Refresh (heartbeat) an existing lock.
     *
     * @return array{refreshed: bool, lock: ?array}
     */
    public function refresh(string $type, string|int $id, ?User $user = null): array
    {
        if (! $this->isEnabled() || ! $user) {
            return ['refreshed' => true, 'lock' => null];
        }

        $key = $this->key($type, $id);
        $current = Cache::get($key);

        if (! $current || (string) ($current['user_id'] ?? '') === (string) $user->id) {
            $acquired = $this->acquire($type, $id, $user);

            return [
                'refreshed' => $acquired['acquired'] ?? false,
                'is_locked' => $acquired['is_locked'] ?? false,
                'lock' => $acquired['lock'] ?? null,
            ];
        }

        return [
            'refreshed' => false,
            'is_locked' => true,
            'lock' => $this->formatLock($current, $user),
        ];
    }

    /**
     * Release a lock.
     */
    public function release(string $type, string|int $id, ?User $user = null, bool $force = false): bool
    {
        $key = $this->key($type, $id);
        $current = Cache::get($key);

        if (! $current) {
            return true;
        }

        if ($force || ! $user || (string) ($current['user_id'] ?? '') === (string) $user->id) {
            Cache::forget($key);

            return true;
        }

        return false;
    }

    /**
     * Force takeover of a lock by the given user.
     *
     * @return array{acquired: bool, is_locked: bool, lock: array}
     */
    public function forceTakeover(string $type, string|int $id, User $user): array
    {
        $this->release($type, $id, null, true);

        return $this->acquire($type, $id, $user);
    }

    /**
     * Check if a resource has an active lock.
     */
    public function check(string $type, string|int $id, ?User $currentUser = null): ?array
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $current = Cache::get($this->key($type, $id));

        return $current ? $this->formatLock($current, $currentUser) : null;
    }

    /**
     * Batch retrieve locks for multiple resource IDs (used by SmartTable).
     *
     * @param  array<int, string|int>  $ids
     * @return array<string|int, array>
     */
    public function getBatch(string $type, array $ids, ?User $currentUser = null): array
    {
        if (! $this->isEnabled() || empty($ids)) {
            return [];
        }

        $keyToIdMap = [];
        foreach ($ids as $id) {
            if ($id !== null && $id !== '') {
                $keyToIdMap[$this->key($type, $id)] = (string) $id;
            }
        }

        if (empty($keyToIdMap)) {
            return [];
        }

        $cached = Cache::many(array_keys($keyToIdMap));
        $locks = [];

        foreach ($cached as $cacheKey => $payload) {
            if ($payload && is_array($payload)) {
                $rawId = $keyToIdMap[$cacheKey] ?? null;
                if ($rawId !== null) {
                    $locks[$rawId] = $this->formatLock($payload, $currentUser);
                }
            }
        }

        return $locks;
    }

    /**
     * Format lock payload for client response.
     */
    protected function formatLock(array $raw, ?User $currentUser = null): array
    {
        $isCurrentUser = $currentUser && (string) ($raw['user_id'] ?? '') === (string) $currentUser->id;

        return [
            'is_locked' => true,
            'user_id' => $raw['user_id'] ?? null,
            'user_uuid' => $raw['user_uuid'] ?? null,
            'user_name' => $raw['user_name'] ?? 'Another User',
            'user_email' => $raw['user_email'] ?? null,
            'avatar_url' => $raw['avatar_url'] ?? null,
            'locked_at' => $raw['locked_at'] ?? null,
            'expires_at' => $raw['expires_at'] ?? null,
            'is_current_user' => (bool) $isCurrentUser,
        ];
    }
}
