<?php

namespace Frnkln\Themes\Widgets\Core;

use App\Models\Setting;
use Frnkln\Themes\Widgets\AbstractWidget;

/**
 * Title and the social links configured in Settings → Theme.
 */
class SocialLinksWidget extends AbstractWidget
{
    public function key(): string
    {
        return 'social_links';
    }

    public function name(): string
    {
        return __('themes.widgets.types.social_links.name');
    }

    public function description(): ?string
    {
        return __('themes.widgets.types.social_links.description');
    }

    public function data(array $settings): array
    {
        $links = json_decode((string) Setting::getValue('theme.social_links', '[]'), true);

        $links = array_values(array_filter(array_map(fn ($link): ?array => is_array($link) && preg_match('#^https?://#i', (string) ($link['url'] ?? ''))
            ? ['name' => (string) ($link['name'] ?? ''), 'icon' => strtolower((string) ($link['icon'] ?? $link['name'] ?? '')), 'url' => (string) $link['url']]
            : null, is_array($links) ? $links : [])));

        return ['links' => $links];
    }

    public function defaultView(): string
    {
        return 'theme-widgets::social-links';
    }

    public function icon(): string
    {
        return 'share-08';
    }
}
