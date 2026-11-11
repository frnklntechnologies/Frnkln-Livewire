<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    // Ensure auth named routes exist in test environment if needed
    if (! Route::has('login')) {
        Route::get('/login', fn () => 'login')->name('login');
    }
    if (! Route::has('register')) {
        Route::get('/register', fn () => 'register')->name('register');
    }
    if (! Route::has('password.request')) {
        Route::get('/forgot-password', fn () => 'forgot')->name('password.request');
    }
    if (! Route::has('password.email')) {
        Route::post('/forgot-password', fn () => 'send-email')->name('password.email');
    }
    if (! Route::has('password.update')) {
        Route::post('/reset-password', fn () => 'reset')->name('password.update');
    }
    if (! Route::has('two-factor.login')) {
        Route::post('/two-factor-challenge', fn () => '2fa')->name('two-factor.login');
    }
    if (! Route::has('password.confirm')) {
        Route::post('/user/confirm-password', fn () => 'confirm')->name('password.confirm');
    }
    if (! Route::has('verification.send')) {
        Route::post('/email/verification-notification', fn () => 'verify')->name('verification.send');
    }
    if (! Route::has('logout')) {
        Route::post('/logout', fn () => 'logout')->name('logout');
    }
});

test('login blade view renders credentials form, layout and links', function () {
    $html = Blade::render('@include("dashboard::pages.auth.login")');

    expect($html)
        ->toContain(route('login'))
        ->toContain('name="email"')
        ->toContain('name="password"')
        ->toContain('name="remember"')
        ->toContain('Esqueceu sua senha?')
        ->toContain('showPassword');
});

test('register blade view renders fields and password confirmation', function () {
    $html = Blade::render('@include("dashboard::pages.auth.register")');

    expect($html)
        ->toContain(route('register'))
        ->toContain('name="name"')
        ->toContain('name="email"')
        ->toContain('name="password"')
        ->toContain('name="password_confirmation"');
});

test('forgot password blade view renders email reset form', function () {
    $html = Blade::render('@include("dashboard::pages.auth.forgot-password")');

    expect($html)
        ->toContain(route('password.email'))
        ->toContain('name="email"')
        ->toContain('Enviar link de redefinição');
});

test('reset password blade view renders token, email and new password inputs', function () {
    $html = Blade::render('@include("dashboard::pages.auth.reset-password", ["token" => "test-token-123", "email" => "user@example.com"])');

    expect($html)
        ->toContain(route('password.update'))
        ->toContain('value="test-token-123"')
        ->toContain('user@example.com')
        ->toContain('name="password"')
        ->toContain('name="password_confirmation"');
});

test('two-factor challenge blade view renders code and recovery toggles', function () {
    $html = Blade::render('@include("dashboard::pages.auth.two-factor-challenge")');

    expect($html)
        ->toContain(route('two-factor.login'))
        ->toContain('name="code"')
        ->toContain('name="recovery_code"')
        ->toContain('showRecovery');
});

test('confirm password blade view renders password confirmation', function () {
    $html = Blade::render('@include("dashboard::pages.auth.confirm-password")');

    expect($html)
        ->toContain(route('password.confirm'))
        ->toContain('name="password"')
        ->toContain('Confirmar senha');
});

test('verify email blade view renders resend and logout actions', function () {
    $html = Blade::render('@include("dashboard::pages.auth.verify-email")');

    expect($html)
        ->toContain(route('verification.send'))
        ->toContain('Reenviar e-mail de verificação')
        ->toContain(route('logout'));
});
