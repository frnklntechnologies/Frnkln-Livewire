<?php

namespace Frnkln\Themes;

use App\Services\PageSlugResolver;
use Frnkln\Themes\Blocks\ThemeBlockCatalog;
use Frnkln\Themes\Blocks\ThemeBlockLoader;
use Frnkln\Themes\Options\ThemeOptions;
use Frnkln\Themes\Routing\SlugResolverRegistry;
use Frnkln\Themes\Services\ThemeAssetManager;
use Frnkln\Themes\Services\ThemeLifecycleManager;
use Frnkln\Themes\View\ThemeViewComposer;
use Frnkln\Themes\Widgets\WidgetManager;
use Frnkln\Themes\Widgets\WidgetRegistry;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ThemeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ThemeValidator::class, fn () => new ThemeValidator);

        $this->app->singleton(ThemeAssetManager::class, fn () => new ThemeAssetManager);

        $this->app->singleton(ThemeBlockLoader::class, fn () => new ThemeBlockLoader);

        $this->app->singleton(ThemeManifest::class, function ($app) {
            return new ThemeManifest(
                $app->make(Filesystem::class),
                $app->make(ThemeValidator::class),
                (string) config('frnkln.themes.path', resource_path('themes')),
                (string) config('frnkln.themes.manifest', base_path('bootstrap/cache/themes.php')),
                $app->make(ThemeBlockLoader::class),
            );
        });

        $this->app->singleton(ThemeLifecycleManager::class, function ($app) {
            return new ThemeLifecycleManager(
                $app->make(ThemeManifest::class),
                $app->make(ThemeValidator::class),
                $app->make(ThemeAssetManager::class),
            );
        });

        $this->app->singleton(ThemeManager::class, function ($app) {
            return new ThemeManager(
                $app->make(ThemeManifest::class),
                $app->make(ThemeValidator::class),
                $app->make(ThemeAssetManager::class),
                $app->make(ThemeLifecycleManager::class),
            );
        });

        $this->app->singleton(ThemeBlockCatalog::class, fn ($app) => new ThemeBlockCatalog($app->make(ThemeManager::class)));

        $this->app->singleton(Theme::class, fn ($app) => new Theme($app->make(ThemeManager::class)));
        $this->app->singleton(ThemeOptions::class, fn ($app) => new ThemeOptions($app->make(ThemeManager::class)));
        $this->app->singleton(WidgetRegistry::class, fn () => new WidgetRegistry);
        $this->app->singleton(WidgetManager::class, fn ($app) => new WidgetManager($app->make(WidgetRegistry::class)));

        $this->app->singleton(SlugResolverRegistry::class, function () {
            $registry = new SlugResolverRegistry;
            $registry->register('pages', PageSlugResolver::class, 10);

            return $registry;
        });
    }

    public function boot(): void
    {
        $themeManager = $this->app->make(ThemeManager::class);
        $themeManager->discover();
        $themeManager->registerAutoload();
        $themeManager->registerActiveProvider();

        $this->app->make(ThemeBlockCatalog::class)->registerActive();

        $theme = $this->app->make(Theme::class);
        $theme->registerViews();

        View::composer([Theme::VIEW_NAMESPACE.'::*', Theme::LEGACY_NAMESPACE.'::*'], ThemeViewComposer::class);

        Blade::directive('themeHead', fn () => '<?php echo app(\\Frnkln\\Themes\\Theme::class)->head(); ?>');
        Blade::directive('themeFooter', fn () => '<?php echo app(\\Frnkln\\Themes\\Theme::class)->footer(); ?>');
        Blade::directive('themeSidebar', fn ($expression) => "<?php echo app(\\Frnkln\\Themes\\Theme::class)->sidebar({$expression}); ?>");

        View::addNamespace('theme-widgets', __DIR__.'/Widgets/views');
        View::addNamespace('theme-core', __DIR__.'/View/views');
        $this->app->make(WidgetRegistry::class)->registerCoreWidgets();

        // The theme's boot() runs once everything (plugins included) is registered.
        $this->app->booted(fn () => $theme->boot());
    }
}
