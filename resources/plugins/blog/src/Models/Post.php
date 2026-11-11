<?php

namespace Plugins\Blog\Models;

use App\Models\User;
use App\Support\Traits\Auditable;
use App\Support\Traits\HasRevisions;
use App\Support\Traits\HasUuid;
use App\Support\Traits\SanitizesRichContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Post extends Model
{
    use Auditable, HasFactory, HasRevisions, HasUuid, SanitizesRichContent;

    protected array $revisionable = [
        'title', 'slug', 'status', 'image', 'content', 'description',
        'seo_title', 'seo_description', 'seo_image', 'seo_index',
        'faq_schema', 'faqs',
    ];

    protected $table = 'blog_posts';

    protected $fillable = [
        'title',
        'slug',
        'status',
        'image',
        'content',
        'description',
        'views',
        'schedule_post',
        'published_at',
        'author_id',
        'seo_title',
        'seo_description',
        'seo_image',
        'seo_index',
        'faq_schema',
        'faqs',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'schedule_post' => 'datetime',
            'published_at' => 'datetime',
            'faqs' => 'array',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'blog_post_categories', 'post_id', 'category_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'blog_post_tags', 'post_id', 'tag_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(function (Builder $q) {
                $q->whereNull('schedule_post')
                    ->orWhere('schedule_post', '<=', now());
            });
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', 'scheduled');
    }

    /**
     * Get validation rules for slug uniqueness.
     * Checks both blog_posts and pages tables.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function slugValidationRules(?int $ignoreId = null): array
    {
        return [
            'slug' => [
                'nullable', // Slug can be empty initially, then generated
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                function ($attribute, $value, $fail) use ($ignoreId) {
                    // Check in blog_posts table
                    $existsInPosts = static::where('slug', $value)
                        ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                        ->exists();

                    if ($existsInPosts) {
                        $fail(__('validation.unique', ['attribute' => 'slug']));

                        return;
                    }

                    // Check in pages table (ignoring soft-deleted pages)
                    if (Schema::hasTable('pages')) {
                        $existsInPages = DB::table('pages')
                            ->where('slug', $value)
                            ->whereNull('deleted_at')
                            ->exists();

                        if ($existsInPages) {
                            $fail(__('validation.unique', ['attribute' => 'slug']));
                        }
                    }
                },
            ],
        ];
    }

    protected static function booted(): void
    {
        $clearCache = function (): void {
            Cache::forget('theme_home_posts_en');
            Cache::forget('theme_home_posts_pt_BR');
        };

        static::saved($clearCache);
        static::deleted($clearCache);
    }
}
