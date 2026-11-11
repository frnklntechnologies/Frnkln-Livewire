<?php

use App\Auth\Notifications\ResetPasswordNotification;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

test('reset password link screen can be rendered', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk();
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) {
        $response = $this->get(route('password.reset', $notification->token));

        $response->assertOk();

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user) {
        $response = $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});

test('password cannot be reset with invalid token', function () {
    $user = User::factory()->create();

    $response = $this->post(route('password.update'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ]);

    $response->assertSessionHasErrors('email');
});

test('reset password link requires a captcha when enabled for forgot password', function () {
    Notification::fake();
    Http::fake(['*' => Http::sequence()->push(['success' => false])->push(['success' => true])]);

    Setting::updateOrCreate(['key' => 'captcha.enabled'], ['value' => '1']);
    Setting::updateOrCreate(['key' => 'captcha.enable_forgot_password'], ['value' => '1']);
    Setting::updateOrCreate(['key' => 'captcha.secret_key'], ['value' => 'secret']);
    Setting::updateOrCreate(['key' => 'captcha.site_key'], ['value' => 'site']);

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasErrors('captcha');

    $this->post(route('password.email'), ['email' => $user->email, 'captcha_token' => 'bad-token'])
        ->assertSessionHasErrors('captcha');

    Notification::assertNothingSent();

    $this->post(route('password.email'), ['email' => $user->email, 'captcha_token' => 'good-token'])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});
