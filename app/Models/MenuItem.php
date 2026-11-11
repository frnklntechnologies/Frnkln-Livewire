<?php

namespace App\Models;

use App\Services\ThemeContextService;
use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MenuItem extends Model
{
    use Auditable, HasFactory, HasUuid;

    protected $fillable = [
        'menu_id',
        'title',
        'url',
        'target',
        'icon',
        'parent_id',
        'order',
        'type',
        'reference_type',
        'reference_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'menu_id' => 'integer',
            'parent_id' => 'integer',
            'order' => 'integer',
            'reference_id' => 'integer',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->orderBy('order');
    }

    /**
     * Recursively eager-load all descendant levels.
     */
    public function allChildren(): HasMany
    {
        return $this->children()->with('allChildren');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    protected static function booted(): void
    {
        $clearCache = static fn () => ThemeContextService::clearMenuCaches();

        static::saved($clearCache);
        static::deleted($clearCache);
    }
}
