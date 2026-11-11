<?php

namespace Plugins\MediaManager\Models;

use App\Models\Setting;
use App\Models\User;
use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    use Auditable, HasFactory, HasUuid, SoftDeletes;

    protected $fillable = [
        'user_id',
        'media_folder_id',
        'name',
        'path',
        'mime_type',
        'size',
        'type',
        'alt_text',
        'is_favorite',
        'favorite_access_count',
        'favorite_accessed_at',
    ];

    protected $appends = [
        'url',
        'folder_id',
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
            'size' => 'integer',
            'is_favorite' => 'boolean',
            'favorite_access_count' => 'integer',
            'favorite_accessed_at' => 'datetime',
        ];
    }

    /**
     * Record an access to this media file (increments access counter).
     */
    public function recordAccess(): void
    {
        $this->increment('favorite_access_count');
        $this->updateQuietly(['favorite_accessed_at' => now()]);
    }

    /**
     * Get the user that owns the media.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the folder that contains the media.
     */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class, 'media_folder_id');
    }

    /**
     * Get the folder_id alias for frontend compatibility.
     */
    public function getFolderIdAttribute()
    {
        return $this->media_folder_id;
    }

    /**
     * Get the URL for the media file.
     */
    public function getUrlAttribute(): string
    {
        $driver = Setting::getValue('media.driver', 'local');

        if (in_array($driver, ['s3', 'wasabi', 'r2', 'do_spaces', 'bunny'], true)) {
            try {
                return Storage::disk($driver)->url($this->path);
            } catch (\Throwable $e) {
                return asset('storage/'.$this->path);
            }
        }

        return asset('storage/'.$this->path);
    }
}
