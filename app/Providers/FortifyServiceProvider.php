<?php

namespace App\Providers;

use App\Auth\Actions\Auth\CaptchaValidation;
use App\Auth\Actions\Auth\EnsureUserIsActive;
use App\Auth\Actions\Fortify\CreateNewUser;
use App\Auth\Actions\Fortify\ResetUserPassword;
use App\Auth\Actions\Fortify\UpdateUserPassword;
use App\Auth\Actions\Fortify\UpdateUserProfileInformation;
use App\Auth\Controllers\PasswordResetLinkController;
use App\Models\User;
use App\Support\Registration;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\AttemptToAuthenticate;
use Laravel\Fortify\Actions\EnsureLoginIsNotThrottled;
use Laravel\Fortify\Actions\PrepareAuthenticatedSession;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\FailedPasswordConfirmationResponse;
use Laravel\Fortify\Contracts\LockoutResponse;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController as FortifyPasswordResetLinkController;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FortifyPasswordResetLinkController::class, PasswordResetLinkController::class);

        $this->app->singleton(FailedPasswordConfirmationResponse::class, function () {
            return new class implements FailedPasswordConfirmationResponse
            {
                public function toResponse($request)
                {
                    if ($request->wantsJson()) {
                        throw ValidationException::withMessages([
                            'password' => [__('validation.current_password')],
                        ]);
                    }

                    return back()->withErrors(['password' => __('validation.current_password')]);
                }
            };
        });

        $this->app->singleton(LogoutResponse::class, function () {
            return new class implements LogoutResponse
            {
                public function toResponse($request)
                {
                    if ($request->wantsJson()) {
                        return response()->json('', 204);
                    }

                    return redirect()->route('login');
                }
            };
        });

        $this->app->singleton(LockoutResponse::class, function () {
            return new class implements LockoutResponse
            {
                public function toResponse($request)
                {
                    $limiter = app(LoginRateLimiter::class);
                    $seconds = $limiter->availableIn($request);
                    $message = trans('auth.throttle', [
                        'seconds' => $seconds,
                        'minutes' => ceil($seconds / 60),
                    ]);

                    if ($request->wantsJson()) {
                        throw ValidationException::withMessages([
                            Fortify::username() => [$message],
                        ]);
                    }

                    return back()
                        ->withErrors([Fortify::username() => $message])
                        ->with('error', $message);
                }
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);

        Fortify::authenticateThrough(function (Request $request) {
            return array_filter([
                EnsureLoginIsNotThrottled::class,
                CaptchaValidation::class,
                EnsureUserIsActive::class,
                RedirectIfTwoFactorAuthenticatable::class,
                AttemptToAuthenticate::class,
                PrepareAuthenticatedSession::class,
            ]);
        });

        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', (string) $request->email)->first();

            if (! $user || ! Hash::check($request->password, $user->password)) {
                // Increment the login rate limiter attempts manually since we are throwing exceptions directly
                app(LoginRateLimiter::class)->increment($request);

                throw ValidationException::withMessages([
                    'password' => [trans('auth.failed')],
                ]);
            }

            return $user;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => view('dashboard::pages.auth.login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'canRegister' => Features::enabled(Features::registration()) && Registration::isOpen(),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => view('dashboard::pages.auth.reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => view('dashboard::pages.auth.forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => view('dashboard::pages.auth.verify-email', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(function () {
            abort_unless(Registration::isOpen(), 404);

            return view('dashboard::pages.auth.register');
        });

        Fortify::twoFactorChallengeView(fn () => view('dashboard::pages.auth.two-factor-challenge'));

        Fortify::confirmPasswordView(fn () => view('dashboard::pages.auth.confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}
