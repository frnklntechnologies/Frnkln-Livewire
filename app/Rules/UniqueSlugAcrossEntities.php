<?php

namespace App\Rules;

use App\Models\Page;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Translation\PotentiallyTranslatedString;

class UniqueSlugAcrossEntities implements ValidationRule
{
    public function __construct(
        protected ?int $ignoreId = null,
    ) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $slug = (string) $value;

        // Check in pages table
        $existsInPages = Page::query()
            ->where('slug', $slug)
            ->when($this->ignoreId, fn ($q) => $q->where('id', '!=', $this->ignoreId))
            ->exists();

        if ($existsInPages) {
            $fail(__('validation.unique', ['attribute' => 'slug']));

            return;
        }

        // Check in blog_posts table if it exists
        if (Schema::hasTable('blog_posts')) {
            $existsInPosts = DB::table('blog_posts')
                ->where('slug', $slug)
                ->exists();

            if ($existsInPosts) {
                $fail(__('validation.unique', ['attribute' => 'slug']));
            }
        }
    }
}
