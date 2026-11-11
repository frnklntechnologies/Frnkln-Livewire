<?php

namespace Plugins\Members\Providers;

use Frnkln\Plugins\Facades\Hook;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Plugins\Members\Http\Middleware\AuthenticateMember;
use Plugins\Members\Http\Middleware\EnsureMemberIsActive;
use Plugins\Members\Http\Middleware\RedirectIfMemberAuthenticated;
use Plugins\Members\MembersPlugin;
use Plugins\Members\Models\Member;

class MembersServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(MembersPlugin::class);

        // Configure member auth guard, provider and password broker
        config([
            'auth.guards.member' => [
                'driver' => 'session',
                'provider' => 'members',
            ],
            'auth.providers.members' => [
                'driver' => 'eloquent',
                'model' => Member::class,
            ],
            'auth.passwords.members' => [
                'provider' => 'members',
                'table' => 'member_password_reset_tokens',
                'expire' => 60,
                'throttle' => 60,
            ],
        ]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $pluginPath = __DIR__.'/../..';

        // Load migrations
        $this->loadMigrationsFrom($pluginPath.'/database/migrations');

        // Load translations
        $this->loadTranslationsFrom($pluginPath.'/resources/lang', 'members');

        // Load views
        $this->loadViewsFrom($pluginPath.'/resources/views', 'members');
        Blade::anonymousComponentPath($pluginPath.'/resources/views', 'members');

        // Register route middleware aliases
        $router = $this->app['router'];
        $router->aliasMiddleware('member.auth', AuthenticateMember::class);
        $router->aliasMiddleware('member.guest', RedirectIfMemberAuthenticated::class);
        $router->aliasMiddleware('member.active', EnsureMemberIsActive::class);

        // Hook into inertia shared data so auth.member is available in theme & pages
        Hook::addFilter('inertia.shared_data', function (array $shared, $request) {
            $member = Auth::guard('member')->user();

            if (! isset($shared['auth']) || ! is_array($shared['auth'])) {
                $shared['auth'] = [];
            }

            $shared['auth']['member'] = $member ? [
                'id' => $member->id,
                'uuid' => $member->uuid,
                'name' => $member->name,
                'email' => $member->email,
                'avatar' => $member->avatar,
                'phone' => $member->phone,
                'bio' => $member->bio,
                'birthday' => $member->birthday ? $member->birthday->format('Y-m-d') : null,
                'is_active' => (bool) $member->is_active,
                'created_at' => $member->created_at?->toISOString(),
                'last_login_at' => $member->last_login_at?->toISOString(),
            ] : null;

            return $shared;
        });

        // Register rate limiter for member login (5 per minute by IP + email)
        RateLimiter::for('member-login', function (Request $request) {
            $email = Str::transliterate(Str::lower($request->input('email')));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        // Load routes
        $this->loadRoutesFrom($pluginPath.'/routes/web.php');
    }
}
