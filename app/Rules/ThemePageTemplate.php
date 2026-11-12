<?php

namespace App\Rules;

use Closure;
use Frnkln\Themes\Theme;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A page template the active theme offers: the core default, full_width and without_layout, plus the ones
 * its {Studly}Theme::pageTemplates() declares.
 */
class ThemePageTemplate implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! array_key_exists($value, app(Theme::class)->pageTemplates())) {
            $fail('validation.in')->translate();
        }
    }
}
