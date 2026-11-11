<?php

namespace Plugins\Slider\Providers;

use App\Models\Setting;
use App\Services\DashboardService;
use App\Services\UiBlocksRegistry;
use Frnkln\Shortcode\ShortcodeManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Plugins\Slider\Dashboard\SliderDashboardStats;
use Plugins\Slider\Models\Slider;
use Plugins\Slider\SliderPlugin;

class SliderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register plugin instance
        $this->app->singleton(SliderPlugin::class);
    }

    public function boot(): void
    {
        $pluginPath = __DIR__.'/../..';

        // Load routes
        $this->loadRoutesFrom($pluginPath.'/routes/web.php');
        if (file_exists($pluginPath.'/routes/api.php')) {
            Route::prefix('api')->middleware('api')->group(function () use ($pluginPath) {
                $this->loadRoutesFrom($pluginPath.'/routes/api.php');
            });
        }

        // Load migrations
        $this->loadMigrationsFrom($pluginPath.'/database/migrations');

        // Load views (for Inertia/Blade if needed)
        $this->loadViewsFrom($pluginPath.'/resources/views', 'slider');

        // Load translations
        $this->loadTranslationsFrom($pluginPath.'/resources/lang', 'slider');

        // Register page props for the UI Blocks modal (slider block) and Visual Builder
        if ($this->app->bound(UiBlocksRegistry::class)) {
            $registry = $this->app->make(UiBlocksRegistry::class);
            $registry->register(fn () => [
                'hasSlider' => true,
                'sliders' => Slider::with(['items' => fn ($q) => $q->orderBy('order')])
                    ->where('status', 'published')
                    ->get(),
                'sliderSettings' => [
                    'autoplay' => filter_var(Setting::getValue('slider.autoplay', true), FILTER_VALIDATE_BOOLEAN),
                    'speed' => (int) Setting::getValue('slider.speed', 4000),
                    'animation_effect' => (string) Setting::getValue('slider.animation_effect', 'slide'),
                    'pause_on_hover' => filter_var(Setting::getValue('slider.pause_on_hover', true), FILTER_VALIDATE_BOOLEAN),
                    'show_arrows' => filter_var(Setting::getValue('slider.show_arrows', true), FILTER_VALIDATE_BOOLEAN),
                    'show_dots' => filter_var(Setting::getValue('slider.show_dots', true), FILTER_VALIDATE_BOOLEAN),
                ],
            ]);
            $registry->registerBlock([
                'type' => 'plugin/slider',
                'name' => 'Slider Carousel',
                'category' => 'plugins',
                'icon' => 'GalleryThumbnailsIcon',
                'description' => 'Display an animated carousel or hero slider',
                'defaultProps' => [
                    'alias' => '',
                    'autoplay' => true,
                    'delay' => 4000,
                ],
            ]);
        }

        // Register [slider alias="key"] shortcode
        if ($this->app->bound(ShortcodeManager::class)) {
            $this->app->make(ShortcodeManager::class)->register('slider', function (array $attrs): string {
                $alias = $attrs['alias'] ?? null;
                if (! $alias) {
                    return '';
                }

                $slider = Slider::with(['items' => fn ($q) => $q->orderBy('order')])
                    ->where('key', $alias)
                    ->where('status', 'published')
                    ->first();

                if (! $slider || $slider->items->isEmpty()) {
                    return '';
                }

                return view('slider::components.slider', compact('slider'))->render();
            });
        }

        // Register Dashboard Stats Provider
        if ($this->app->bound(DashboardService::class)) {
            $this->app->make(DashboardService::class)->register(new SliderDashboardStats);
        }
    }
}
