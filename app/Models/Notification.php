<?php

namespace App\Models;

use App\Support\Traits\Auditable;
use Frnkln\Support\Traits\HasDynamicRelations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Notification extends Model
{
    use Auditable, HasDynamicRelations, HasFactory;

    protected $table = 'notifications';

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'icon',
        'level',
        'data',
        'action_url',
        'plugin',
        'entity_type',
        'entity_id',
        'read_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    /** @var array<int, int> Per-request memo of unread counts keyed by user id. */
    protected static array $unreadCounts = [];

    protected static function booted(): void
    {
        $flush = static fn () => static::flushUnreadCounts();

        static::saved($flush);
        static::deleted($flush);
    }

    /**
     * Unread notification count for a user, memoized for the current request
     * because the header and the bell both render it.
     */
    public static function unreadCountFor(?int $userId): int
    {
        if ($userId === null) {
            return 0;
        }

        return static::$unreadCounts[$userId] ??= static::query()->where('user_id', $userId)->unread()->count();
    }

    /**
     * Drop memoized counts; call after bulk updates that bypass model events.
     */
    public static function flushUnreadCounts(): void
    {
        static::$unreadCounts = [];
    }

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'read_at' => 'datetime',
        ];
    }

    /**
     * Get the recipient user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the related polymorphic entity (if any).
     */
    public function entity(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'entity_type', 'entity_id');
    }

    /**
     * Scope a query to only unread notifications.
     */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    /**
     * Scope a query to only read notifications.
     */
    public function scopeRead(Builder $query): Builder
    {
        return $query->whereNotNull('read_at');
    }

    /**
     * Scope a query for a specific user.
     */
    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }

    /**
     * Scope a query with dynamic search/filters.
     */
    public function scopeFilter(Builder $query, array $filters = []): Builder
    {
        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            if ($filters['status'] === 'unread') {
                $query->unread();
            } elseif ($filters['status'] === 'read') {
                $query->read();
            }
        }

        if (! empty($filters['plugin']) && $filters['plugin'] !== 'all') {
            $query->where('plugin', $filters['plugin']);
        }

        if (! empty($filters['level']) && $filters['level'] !== 'all') {
            $query->where('level', $filters['level']);
        }

        if (! empty($filters['search'])) {
            $search = '%'.$filters['search'].'%';
            $query->where(function (Builder $q) use ($search) {
                $q->where('title', 'like', $search)
                    ->orWhere('message', 'like', $search)
                    ->orWhere('type', 'like', $search);
            });
        }

        return $query;
    }

    /**
     * Check if notification is read.
     */
    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    /**
     * Check if notification is unread.
     */
    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    /**
     * Mark the notification as read.
     */
    public function markAsRead(): self
    {
        if ($this->isUnread()) {
            $this->update(['read_at' => now()]);
        }

        return $this;
    }

    /**
     * Mark the notification as unread.
     */
    public function markAsUnread(): self
    {
        if ($this->isRead()) {
            $this->update(['read_at' => null]);
        }

        return $this;
    }
}
