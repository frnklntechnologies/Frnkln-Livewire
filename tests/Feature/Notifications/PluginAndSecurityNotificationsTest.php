<?php

use App\Models\Notification;
use App\Models\User;
use Frnkln\Support\Helpers;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

beforeEach(function () {
    app()->setLocale('pt_BR');
});

test('login event triggers security notification for user', function () {
    $user = User::factory()->create();

    event(new Login('web', $user, false));

    $notification = Notification::where('user_id', $user->id)
        ->where('type', 'system.security.login')
        ->first();

    expect($notification)->not->toBeNull()
        ->and($notification->title)->toBe('Novo Acesso à Conta')
        ->and($notification->plugin)->toBe('core')
        ->and($notification->level)->toBe('info')
        ->and($notification->action_url)->toStartWith('/'.Helpers::adminPrefix().'/')
        ->and($notification->action_url)->not->toContain('/dashboard');
});

test('password reset event triggers security notification for user', function () {
    $user = User::factory()->create();

    event(new PasswordReset($user));

    $notification = Notification::where('user_id', $user->id)
        ->where('type', 'system.security.password_reset')
        ->first();

    expect($notification)->not->toBeNull()
        ->and($notification->title)->toBe('Senha Redefinida')
        ->and($notification->plugin)->toBe('core')
        ->and($notification->level)->toBe('warning');
});

test('2fa enabled and disabled events trigger security notifications', function () {
    $user = User::factory()->create();

    event(new TwoFactorAuthenticationConfirmed($user));

    $enabledNotification = Notification::where('user_id', $user->id)
        ->where('type', 'system.security.2fa_enabled')
        ->first();

    expect($enabledNotification)->not->toBeNull()
        ->and($enabledNotification->title)->toBe('Autenticação 2FA Ativada');

    event(new TwoFactorAuthenticationDisabled($user));

    $disabledNotification = Notification::where('user_id', $user->id)
        ->where('type', 'system.security.2fa_disabled')
        ->first();

    expect($disabledNotification)->not->toBeNull()
        ->and($disabledNotification->title)->toBe('Autenticação 2FA Desativada');
});

test('password update triggers security notification for user', function () {
    $user = User::factory()->create([
        'password' => Hash::make('OldPassword123!'),
    ]);

    $this->actingAs($user)
        ->put(route('user-password.update'), [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

    $notification = Notification::where('user_id', $user->id)
        ->where('type', 'system.security.password_changed')
        ->first();

    expect($notification)->not->toBeNull()
        ->and($notification->title)->toBe('Senha Alterada')
        ->and($notification->plugin)->toBe('core')
        ->and($notification->level)->toBe('warning');
});

test('security notifications respect active locale in english', function () {
    app()->setLocale('en');

    $user = User::factory()->create();

    event(new Login('web', $user, false));

    $notification = Notification::where('user_id', $user->id)
        ->where('type', 'system.security.login')
        ->first();

    expect($notification)->not->toBeNull()
        ->and($notification->title)->toBe('New Account Login')
        ->and($notification->message)->toContain('A new login to your account was detected');

    app()->setLocale('pt_BR');
});
