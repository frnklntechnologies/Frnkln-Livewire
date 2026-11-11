<?php

namespace App\Models;

use App\Rules\UniqueSlugAcrossEntities;
use App\Services\ThemeContextService;
use App\Support\Traits\Auditable;
use App\Support\Traits\HasRevisions;
use App\Support\Traits\HasUuid;
use App\Support\Traits\SanitizesRichContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;

class Page extends Model
{
    use Auditable, HasFactory, HasRevisions, HasUuid, SanitizesRichContent, SoftDeletes;

    protected array $revisionable = [
        'title', 'slug', 'description', 'content', 'template', 'status', 'faq_schema', 'builder_content', 'use_builder',
    ];

    protected $fillable = [
        'title',
        'slug',
        'description',
        'content',
        'template',
        'status',
        'user_id',
        'faq_schema',
        'builder_content',
        'use_builder',
    ];

    protected $attributes = [
        'use_builder' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'faq_schema' => 'array',
            'builder_content' => 'array',
            'use_builder' => 'boolean',
        ];
    }

    /**
     * Boot the model.
     */
    protected static function boot(): void
    {
        parent::boot();

        $clearCache = function (self $page): void {
            Cache::forget("theme_page_{$page->slug}");
            // If the slug was changed, clear the old slug's cache as well
            if ($page->isDirty('slug') && $page->getOriginal('slug')) {
                Cache::forget("theme_page_{$page->getOriginal('slug')}");
            }
            // Pages can be referenced in menus, so clear menu caches just in case the slug changed
            ThemeContextService::clearMenuCaches();
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }

    /**
     * Get validation rules for slug uniqueness.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function slugValidationRules(?int $ignoreId = null): array
    {
        return [
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                new UniqueSlugAcrossEntities($ignoreId),
            ],
        ];
    }

    /**
     * Scope for published pages.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    /**
     * Scope for draft pages.
     */
    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    /**
     * Determine if the page is designated as the homepage.
     */
    public function isHomepage(): bool
    {
        return $this->slug === null || $this->slug === '';
    }

    /**
     * Get the user who created the page.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
