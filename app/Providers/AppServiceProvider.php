<?php

namespace App\Providers;

use App\Http\Controllers\FrontendAssetController;
use App\Listeners\SendSecurityNotificationListener;
use App\Models\ApiKey as PlatformApiKey;
use App\Models\Setting;
use App\Services\DashboardNavigationService;
use App\Services\DashboardService;
use App\Services\FrnklnTranslator;
use App\Services\FrontendAssetService;
use App\Services\MailConfiguratorService;
use App\Services\NotificationService;
use App\Services\SettingsService;
use App\Services\UiBlocksRegistry;
use App\Support\SearchQuery;
use Carbon\CarbonImmutable;
use Frnkln\Core\Frnkln;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        require_once app_path('Support/helpers.php');

        $this->app->singleton(SettingsService::class);
        $this->app->singleton(DashboardService::class);
        $this->app->singleton(UiBlocksRegistry::class);
        $this->app->singleton(NotificationService::class);
        $this->app->singleton(DashboardNavigationService::class);
        $this->app->scoped(FrontendAssetService::class);

        $this->app->extend('translator', function ($translator, $app) {
            return new FrnklnTranslator($translator);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($trustedProxies = config('app.trusted_proxies')) {
            TrustProxies::at($trustedProxies === '*' ? '*' : array_map('trim', explode(',', (string) $trustedProxies)));
        }

        Gate::before(function ($user, string $ability) {
            return $user->hasAnyRole(['Super Admin', 'Admin']) ? true : null;
        });

        $this->configureDefaults();
        $this->configureTimezone();
        $this->configureMailSettings();
        $this->configureRateLimiting();

        // Register security event subscriber
        Event::subscribe(SendSecurityNotificationListener::class);

        // Register view namespaces for separated dashboard/website areas
        View::addNamespace('dashboard', resource_path('dashboard/views'));
        Blade::anonymousComponentPath(resource_path('dashboard/views/components'), '');
        Blade::anonymousComponentPath(resource_path('dashboard/views/components/ui'), 'ui');
        // The active theme's views (`theme::`, legacy alias `website::`) are registered by Frnkln\Themes\ThemeServiceProvider.

        // Register Frnkln CMS in Artisan about command
        AboutCommand::add('Frnkln CMS', fn () => [
            'Version' => Frnkln::version(),
            'Fingerprints' => Frnkln::exposesFingerprints() ? 'Enabled' : 'Disabled',
        ]);

        // Blade directive for generator and fingerprint tags
        Blade::directive('frnklnHead', function () {
            return '<?php if (\Frnkln\Core\Frnkln::exposesFingerprints()): ?>'
                .'<meta name="generator" content="<?php echo e(\Frnkln\Core\Frnkln::generator()); ?>">'."\n"
                .'<?php if (\Frnkln\Core\Frnkln::exposesVersion()): ?>'
                .'        <script>window.Frnkln = { version: "<?php echo e(\Frnkln\Core\Frnkln::version()); ?>" };</script>'
                .'<?php endif; ?>'
                .'<?php endif; ?>';
        });

        // Blade directive for extensible UI slots and plugin hooks
        Blade::directive('hook', function ($expression) {
            return "<?php echo app(\\Frnkln\\Plugins\\Hooks\\HookManager::class)->render({$expression}); ?>";
        });

        $this->configureFrontendAssets();

        // Case- and accent-insensitive search used by the global search and plugin search providers.
        EloquentBuilder::macro('whereSearch', function (array|string $columns, string $term): EloquentBuilder {
            /** @var EloquentBuilder $this */
            return SearchQuery::apply($this, $columns, $term);
        });
    }

    /**
     * Build-free frontend: `@frnklnAssets([...])` replaces `@vite`, and JS modules are served from resources/
     * by a session-less route. Livewire's script is deferred so it runs, like the old bundle, right before the
     * dashboard module and before DOMContentLoaded (when Livewire starts Alpine).
     */
    protected function configureFrontendAssets(): void
    {
        Blade::directive('frnklnAssets', function ($expression) {
            return "<?php echo app(\\App\\Services\\FrontendAssetService::class)->render({$expression}); ?>";
        });

        Route::get(FrontendAssetService::MODULE_PREFIX.'/{path}', FrontendAssetController::class)
            ->where('path', '.+\.js')
            ->name('frontend-assets.module');

        Livewire::useScriptTagAttributes(['defer' => true]);
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            $apiKey = $request->attributes->get('api_key');
            $defaultLimit = (int) Setting::getValue('api_default_rate_limit', 60);

            $limit = ($apiKey instanceof PlatformApiKey && $apiKey->rate_limit)
                ? $apiKey->rate_limit
                : ($defaultLimit > 0 ? $defaultLimit : 60);

            $key = $apiKey instanceof PlatformApiKey
                ? 'api_key:'.$apiKey->id
                : 'ip:'.$request->ip();

            return Limit::perMinute($limit)->by($key);
        });

    }

    protected function configureMailSettings(): void
    {
        try {
            $allSettings = Setting::getAllSettingsMap();
            $settings = [];
            foreach ($allSettings as $key => $value) {
                if (str_starts_with($key, 'mail.')) {
                    $settings[$key] = $value;
                }
            }

            $get = fn (string $key, mixed $default = null) => $settings["mail.{$key}"] ?? $default;
            $driver = (string) $get('driver', $get('resend_api_key') ? 'resend' : config('mail.default', 'smtp'));

            app(MailConfiguratorService::class)->configureRuntimeMailer(
                driver: $driver,
                senderEmail: $get('sender_email'),
                senderName: $get('sender_name'),
                get: $get,
                fallbackToConfig: true,
            );
        } catch (\Exception) {
            // Fails silently if database is not reachable or table doesn't exist yet
        }
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(8)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null
        );
    }

    protected function configureTimezone(): void
    {
        try {
            $timezone = Setting::getValue('general.timezone');
            if ($timezone) {
                config(['app.timezone' => $timezone]);
                date_default_timezone_set($timezone);
            }
        } catch (\Throwable) {
            // Fails silently if database is not reachable or table doesn't exist yet
        }
    }
}
