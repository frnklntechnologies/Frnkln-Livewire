<?php

namespace App\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\SocialAccount;
use App\Models\User;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\One\TwitterProvider;
use Laravel\Socialite\Two\AbstractProvider;
use League\OAuth1\Client\Server\Twitter;

class SocialAuthController extends Controller
{
    private function getHttpClient(): Client
    {
        return new Client([
            'verify' => (bool) config('services.socialite.verify_ssl', true),
        ]);
    }

    private function extendTwitterDriver($provider)
    {
        if ($provider !== 'twitter') {
            return;
        }

        $httpClient = $this->getHttpClient();

        Socialite::extend('twitter', function ($app) use ($provider, $httpClient) {
            $config = $app['config']["services.{$provider}"];
            $server = new class(['identifier' => $config['client_id'], 'secret' => $config['client_secret'], 'callback_uri' => $config['redirect']], $httpClient) extends Twitter
            {
                public function __construct(array $clientOptions, protected Client $httpClient)
                {
                    parent::__construct($clientOptions);
                }

                public function createHttpClient()
                {
                    return $this->httpClient;
                }
            };

            return new TwitterProvider($app['request'], $server);
        });
    }

    private function setConfig($provider)
    {
        $clientId = Setting::getValue("social_login.{$provider}.client_id");
        $clientSecret = Setting::getValue("social_login.{$provider}.client_secret");
        $enabled = Setting::getValue("social_login.{$provider}.enabled");

        if (! $clientId || ! $clientSecret || ! $enabled) {
            return false;
        }

        config([
            "services.{$provider}.client_id" => $clientId,
            "services.{$provider}.client_secret" => $clientSecret,
            "services.{$provider}.redirect" => route('social.callback', $provider),
        ]);

        return true;
    }

    private const ALLOWED_PROVIDERS = ['google', 'facebook', 'twitter', 'apple'];

    private function validateProvider(string $provider): bool
    {
        return in_array($provider, self::ALLOWED_PROVIDERS, strict: true);
    }

    public function redirect($provider)
    {
        if (! $this->validateProvider($provider)) {
            abort(404);
        }

        if (! $this->setConfig($provider)) {
            return redirect()->route('login')->with('error', ucfirst($provider).' login is not configured.');
        }

        $this->extendTwitterDriver($provider);

        $driver = Socialite::driver($provider);
        if (method_exists($driver, 'setHttpClient')) {
            $driver->setHttpClient($this->getHttpClient());
        }

        return $driver->redirect();
    }

    public function callback($provider)
    {
        if (! $this->validateProvider($provider)) {
            abort(404);
        }

        if (! $this->setConfig($provider)) {
            return redirect()->route('login')->with('error', ucfirst($provider).' login is not configured.');
        }

        $this->extendTwitterDriver($provider);

        $logger = Log::build([
            'driver' => 'single',
            'path' => storage_path('logs/social.log'),
        ]);

        $logger->info('Social Auth: Callback initiated.', [
            'provider' => $provider,
            'user_id' => Auth::id(),
        ]);

        try {
            /** @var AbstractProvider $driver */
            $driver = Socialite::driver($provider);
            if (method_exists($driver, 'setHttpClient')) {
                $driver->setHttpClient($this->getHttpClient());
            }
            $socialUser = $driver->user();

            $maskedEmail = $socialUser->getEmail() ? Str::mask($socialUser->getEmail(), '*', 3, -4) : null;
            $logger->info('Social Auth: User retrieved from provider.', ['provider' => $provider, 'email' => $maskedEmail]);
        } catch (\Exception $e) {
            $logger->error('Social Auth: Failed to retrieve user from provider.', ['error' => $e->getMessage()]);

            return redirect()->route('login')->with('error', __('common.flash_social_login_failed', ['provider' => $provider]));
        }

        // 1. User logged in -> Connect account
        if (Auth::check()) {
            $logger->info('Social Auth: User is logged in. Attempting to link account.', ['user_id' => Auth::id()]);

            $existingAccount = SocialAccount::where('provider_name', $provider)
                ->where('provider_id', (string) $socialUser->getId())
                ->first();

            if ($existingAccount) {
                if ($existingAccount->user_id === Auth::id()) {
                    $logger->info('Social Auth: Account already linked to this user.');

                    return redirect()->route('account.social-connections')->with('success', __('common.flash_social_already_linked', ['provider' => ucfirst($provider)]));
                }

                $logger->warning('Social Auth: Account already linked to ANOTHER user.', ['existing_user_id' => $existingAccount->user_id]);

                return redirect()->route('account.social-connections')->with('error', __('common.flash_social_already_connected', ['provider' => ucfirst($provider)]));
            }

            try {
                Auth::user()->socialAccounts()->create([
                    'provider_name' => $provider,
                    'provider_id' => $socialUser->getId(),
                    'token' => $socialUser->token,
                    'refresh_token' => $socialUser->refreshToken,
                    'avatar' => $socialUser->getAvatar(),
                ]);
                $logger->info('Social Auth: Account linked successfully.');
            } catch (\Exception $e) {
                $logger->error('Social Auth: Failed to create link.', ['error' => $e->getMessage()]);

                return redirect()->route('account.social-connections')->with('error', __('common.flash_social_connect_failed'));
            }

            return redirect()->route('account.social-connections')->with('success', __('common.flash_social_connected', ['provider' => ucfirst($provider)]));
        } else {
            $logger->info('Social Auth: User is NOT logged in. Proceeding to login/register flow.');
        }

        // 2. Account exists -> Login user
        $account = SocialAccount::where('provider_name', $provider)
            ->where('provider_id', (string) $socialUser->getId())
            ->first();

        if ($account) {
            return $this->loginOrTwoFactor($account->user);
        }

        // 3. User not logged in & No account -> Check if email exists
        $email = $socialUser->getEmail();
        if ($email) {
            $user = User::where('email', (string) $email)->first();

            if ($user) {
                // Auto-link only for trusted providers that strictly verify email ownership (e.g. Google)
                if ($provider === 'google') {
                    $user->socialAccounts()->create([
                        'provider_name' => $provider,
                        'provider_id' => $socialUser->getId(),
                        'token' => $socialUser->token,
                        'refresh_token' => $socialUser->refreshToken,
                        'avatar' => $socialUser->getAvatar(),
                    ]);

                    return $this->loginOrTwoFactor($user);
                }

                // For other providers, require logging in first and connecting from account settings
                $logger->warning('Social Auth: Blocked unverified auto-link attempt for existing user.', ['email' => Str::mask((string) $email, '*', 3, -4), 'provider' => $provider]);

                return redirect()->route('login')->with('error', __('common.flash_social_link_require_login', ['provider' => ucfirst($provider)]));
            }
        }

        // 4. New User -> Register (Optional: Can disable this)
        // For now, redirect to login with error if registration not allowed via social
        return redirect()->route('login')->with('error', __('common.flash_social_no_account'));
    }

    protected function loginOrTwoFactor(User $user)
    {
        if (! $user->is_active) {
            return redirect()->route('login')->with('error', __('auth.account_deactivated'));
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            session(['login.id' => $user->id]);

            return redirect()->route('two-factor.login');
        }

        Auth::login($user);
        request()->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function disconnect($provider)
    {
        Auth::user()->socialAccounts()->where('provider_name', $provider)->delete();

        return back()->with('success', __('common.flash_social_disconnected', ['provider' => ucfirst($provider)]));
    }
}
