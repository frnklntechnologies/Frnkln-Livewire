<?php

namespace Frnkln\Shortcode;

use App\Models\Setting;
use Illuminate\Support\ServiceProvider;

class ShortcodeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ShortcodeManager::class, fn () => new ShortcodeManager);
        $this->app->alias(ShortcodeManager::class, 'frnkln.shortcode');
    }

    public function boot(): void
    {
        /** @var ShortcodeManager $manager */
        $manager = $this->app->make(ShortcodeManager::class);

        // Built-in shortcodes — plugins can register more from their own
        // service providers via app(ShortcodeManager::class)->register(...).

        $manager->register('year', fn () => (string) date('Y'));

        $manager->register('site_name', function () {
            $name = Setting::getValue('theme.site_title') ?: config('app.name');

            return htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8');
        });

        $manager->register('button', function (array $attrs, ?string $inner) {
            $rawUrl = trim((string) ($attrs['url'] ?? '#'));
            // Neutralize dangerous schemes like javascript:, data:, vbscript:
            $isSafeUrl = (bool) preg_match('/^(?:https?:\/\/|\/|#|mailto:|tel:)/i', $rawUrl);
            $safeUrl = $isSafeUrl ? $rawUrl : '#';
            $url = htmlspecialchars($safeUrl, ENT_QUOTES, 'UTF-8');
            $style = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($attrs['style'] ?? 'primary'));
            $label = $inner !== null && $inner !== ''
                ? $inner
                : htmlspecialchars((string) ($attrs['label'] ?? 'Click'), ENT_QUOTES, 'UTF-8');

            return "<a href=\"{$url}\" class=\"shortcode-button shortcode-button--{$style}\">{$label}</a>";
        });

        $manager->register('google-maps', function (array $attrs) {
            $address = urlencode((string) ($attrs['address'] ?? ''));
            $width = $attrs['width'] ?? '100%';
            $height = is_numeric($attrs['height'] ?? null) ? (int) $attrs['height'] : 500;

            if (! $address) {
                return '';
            }

            $widthFormatted = is_numeric($width)
                ? $width.'px'
                : (preg_match('/^(\d+(?:\.\d+)?(px|%|vw|vh|rem|em))$/i', (string) $width) ? (string) $width : '100%');

            return sprintf(
                '<div style="width:%s;height:%dpx;overflow:hidden;border-radius:8px">'
                .'<iframe src="https://maps.google.com/maps?q=%s&output=embed&z=15" '
                .'width="100%%" height="100%%" frameborder="0" style="border:0" '
                .'allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">'
                .'</iframe></div>',
                $widthFormatted,
                $height,
                $address
            );
        });
    }
}
