<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function () {
    Setting::updateOrCreate(['key' => 'social_login.facebook.enabled'], ['value' => '1']);
    Setting::updateOrCreate(['key' => 'social_login.facebook.client_id'], ['value' => 'id']);
    Setting::updateOrCreate(['key' => 'social_login.facebook.client_secret'], ['value' => 'secret']);
});

test('non-google social login does not auto-link an existing account and masks the email in logs', function () {
    $user = User::factory()->create(['email' => 'victim@example.com']);

    $socialUser = (new SocialiteUser)->map(['id' => '999', 'email' => 'victim@example.com', 'name' => 'X']);
    $driver = Mockery::mock();
    $driver->shouldReceive('user')->andReturn($socialUser);
    Socialite::shouldReceive('driver')->with('facebook')->andReturn($driver);

    $logged = [];
    $logger = Mockery::mock();
    $logger->shouldReceive('info');
    $logger->shouldReceive('warning')->andReturnUsing(function ($message, $context) use (&$logged) {
        $logged[] = $context;
    });
    Log::shouldReceive('build')->andReturn($logger);

    $this->get(route('social.callback', 'facebook'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
    expect($user->socialAccounts()->count())->toBe(0)
        ->and($logged)->not->toBeEmpty()
        ->and(json_encode($logged))->not->toContain('victim@example.com');
});
