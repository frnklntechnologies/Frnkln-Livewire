<?php

namespace Plugins\MediaManager\Models;

use App\Models\User;
use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Folder extends Model
{
    use Auditable, HasFactory, HasUuid, SoftDeletes;

    protected $table = 'media_folders';

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->byIdentifier($value)->firstOrFail();
    }

    protected $fillable = [
        'uuid',
        'user_id',
        'parent_id',
        'name',
        'is_favorite',
        'favorite_access_count',
        'favorite_accessed_at',
    ];

    protected $attributes = [
        'is_favorite' => false,
        'favorite_access_count' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_favorite' => 'boolean',
            'favorite_access_count' => 'integer',
            'favorite_accessed_at' => 'datetime',
        ];
    }

    /**
     * Record an access to this folder (increments access counter).
     */
    public function recordAccess(): void
    {
        $this->increment('favorite_access_count');
        $this->updateQuietly(['favorite_accessed_at' => now()]);
    }

    /**
     * Get the user that owns the folder.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the parent folder.
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Folder::class, 'parent_id');
    }

    /**
     * Get the child folders.
     */
    public function children(): HasMany
    {
        return $this->hasMany(Folder::class, 'parent_id')->with('children');
    }

    /**
     * Get the media files in this folder.
     */
    public function media(): HasMany
    {
        return $this->hasMany(Media::class, 'media_folder_id');
    }
}
