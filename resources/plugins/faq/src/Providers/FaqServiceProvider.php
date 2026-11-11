<?php

namespace Plugins\Faq\Providers;

use App\Services\UiBlocksRegistry;
use Frnkln\Shortcode\ShortcodeManager;
use Illuminate\Support\ServiceProvider;
use Plugins\Faq\Models\FaqCategory;
use Plugins\Faq\Models\FaqItem;

class FaqServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $pluginPath = __DIR__.'/../..';

        $this->loadRoutesFrom($pluginPath.'/routes/web.php');
        $this->loadMigrationsFrom($pluginPath.'/database/migrations');
        $this->loadViewsFrom($pluginPath.'/resources/views', 'faq');
        $this->loadTranslationsFrom($pluginPath.'/resources/lang', 'faq');

        // Register [faq] and [faq category="slug"] shortcodes
        if ($this->app->bound(ShortcodeManager::class)) {
            $this->app->make(ShortcodeManager::class)->register('faq', function (array $attrs): string {
                $categorySlug = $attrs['category'] ?? null;
                $limit = ! empty($attrs['limit']) ? (int) $attrs['limit'] : null;
                $title = $attrs['title'] ?? null;
                $openFirst = filter_var($attrs['open_first'] ?? false, FILTER_VALIDATE_BOOLEAN);

                $query = FaqItem::query()->where('status', 'published')->orderBy('order');

                if ($categorySlug) {
                    $query->whereHas('category', function ($q) use ($categorySlug) {
                        $q->where('slug', $categorySlug)->orWhere('id', $categorySlug);
                    });
                }

                if ($limit) {
                    $query->take($limit);
                }

                $items = $query->get();

                if ($items->isEmpty()) {
                    return '';
                }

                return view('faq::components.faq-accordion', [
                    'items' => $items,
                    'title' => $title,
                    'openFirst' => $openFirst,
                ])->render();
            });
        }

        // Register with UiBlocksRegistry for Visual Builder
        if ($this->app->bound(UiBlocksRegistry::class)) {
            $registry = $this->app->make(UiBlocksRegistry::class);

            $registry->register(function () {
                return [
                    'hasFaq' => true,
                    'faqCategories' => FaqCategory::where('status', 'published')
                        ->orderBy('order')
                        ->get(['id', 'name', 'slug'])
                        ->toArray(),
                ];
            });

            $registry->registerBlock([
                'type' => 'plugin/faq',
                'name' => 'Perguntas Frequentes (FAQ)',
                'category' => 'plugins',
                'icon' => 'HelpCircleIcon',
                'description' => 'Exibe sanfona de perguntas e respostas cadastradas no plugin de FAQ.',
                'defaultProps' => [
                    'title' => 'Perguntas Frequentes',
                    'category' => '',
                    'openFirst' => true,
                    'limit' => 10,
                ],
            ]);
        }
    }
}
