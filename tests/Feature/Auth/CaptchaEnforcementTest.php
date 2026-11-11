<?php

use App\Models\Setting;
use App\Models\User;
use App\Services\CaptchaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Plugins\Members\Models\Member;

function enableCaptcha(array $toggles): void
{
    $values = [
        'captcha.enabled' => '1',
        'captcha.type' => 'v2',
        'captcha.site_key' => 'site-key',
        'captcha.secret_key' => 'secret-key',
        ...$toggles,
    ];

    foreach ($values as $key => $value) {
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}

test('captcha is not required when keys are missing, avoiding lockouts', function () {
    Setting::updateOrCreate(['key' => 'captcha.enabled'], ['value' => '1']);
    Setting::updateOrCreate(['key' => 'captcha.enable_login'], ['value' => '1']);

    expect(app(CaptchaService::class)->isRequiredFor('captcha.enable_login'))->toBeFalse();
});

test('captcha token is read from the reCAPTCHA v2 and Turnstile fields', function () {
    $service = app(CaptchaService::class);

    expect($service->tokenFrom(Request::create('/', 'POST', ['g-recaptcha-response' => 'v2-token'])))->toBe('v2-token')
        ->and($service->tokenFrom(Request::create('/', 'POST', ['cf-turnstile-response' => 'ts-token'])))->toBe('ts-token')
        ->and($service->tokenFrom(Request::create('/', 'POST', ['captcha_token' => 'v3-token'])))->toBe('v3-token')
        ->and($service->tokenFrom(Request::create('/', 'POST')))->toBeNull();
});

test('ensureValid throws a captcha error for a rejected token', function () {
    enableCaptcha(['captcha.enable_login' => '1']);
    Http::fake(['*' => Http::response(['success' => false])]);

    app(CaptchaService::class)->ensureValid(Request::create('/', 'POST', ['g-recaptcha-response' => 'bad']), 'captcha.enable_login');
})->throws(ValidationException::class);

test('dashboard login accepts a reCAPTCHA v2 token', function () {
    enableCaptcha(['captcha.enable_login' => '1']);
    Http::fake(['*' => Http::response(['success' => true])]);
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
        'g-recaptcha-response' => 'valid-v2-token',
    ])->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);
});

test('member login follows the members captcha toggle', function () {
    enableCaptcha(['members.enable_captcha_login' => '0']);
    $member = Member::create(['name' => 'Captcha Member', 'email' => 'captcha@member.test', 'password' => 'secret-pass', 'is_active' => true]);

    $this->post(route('member.login.store'), ['email' => $member->email, 'password' => 'secret-pass'])
        ->assertSessionDoesntHaveErrors('captcha');

    auth('member')->logout();
    Setting::updateOrCreate(['key' => 'members.enable_captcha_login'], ['value' => '1']);

    $this->post(route('member.login.store'), ['email' => $member->email, 'password' => 'secret-pass'])
        ->assertSessionHasErrors('captcha');
});

test('member login page renders the captcha widget when required', function () {
    enableCaptcha(['members.enable_captcha_login' => '1']);

    $this->get(route('member.login'))
        ->assertOk()
        ->assertSee('class="g-recaptcha"', false)
        ->assertSee('data-sitekey="site-key"', false);
});
