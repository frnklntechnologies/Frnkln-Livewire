<?php

namespace App\Support\Traits;

use App\Services\HtmlSanitizerService;

/**
 * Sanitizes rich HTML attributes whenever the model is saved, whatever the write path
 * (form, builder, API, import). Declare them in `$richContentAttributes`.
 *
 * Rendering also sanitizes, because content stored before this trait existed is not clean.
 */
trait SanitizesRichContent
{
    public static function bootSanitizesRichContent(): void
    {
        static::saving(function ($model): void {
            $sanitizer = app(HtmlSanitizerService::class);

            foreach ($model->richContentAttributes ?? ['content'] as $attribute) {
                if ($model->isDirty($attribute) && is_string($model->getAttribute($attribute))) {
                    $model->setAttribute($attribute, $sanitizer->sanitize($model->getAttribute($attribute)));
                }
            }
        });
    }
}
