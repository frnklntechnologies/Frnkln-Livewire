<?php

namespace App\Enums;

enum PageTemplate: string
{
    case Default = 'default';
    case FullWidth = 'full_width';
    case WithoutLayout = 'without_layout';

    /**
     * Get all possible template values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get human-readable label for the template.
     */
    public function label(): string
    {
        return match ($this) {
            self::Default => __('pages.template_default'),
            self::FullWidth => __('pages.template_full_width'),
            self::WithoutLayout => __('pages.template_without_layout'),
        };
    }
}
