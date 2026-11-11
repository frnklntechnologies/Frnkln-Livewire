<?php

use App\Models\Setting;
use App\Models\User;
use Spatie\Permission\Models\Permission;

test('authenticated user can view social connections page', function () {
    $user = User::factory()->create();
    Permission::create(['name' => 'settings.social_login']);
    $user->givePermissionTo('settings.social_login');

    Setting::updateOrCreate(['key' => 'social_login.google.enabled'], ['value' => true]);

    $response = $this->actingAs($user)->get(route('account.social-connections'));

    $response->assertOk();
    $response->assertViewIs('dashboard::pages.account.social-connections');
    $response->assertViewHas('providers');
    $providers = $response->viewData('providers');
    expect($providers)->toHaveCount(1)
        ->and($providers[0]['id'])->toBe('google');
});

test('user can disconnect social account and receive flash success message', function () {
    $user = User::factory()->create();
    $user->socialAccounts()->create([
        'provider_name' => 'google',
        'provider_id' => '1234567890',
        'token' => 'fake-token',
    ]);

    expect($user->socialAccounts()->where('provider_name', 'google')->exists())->toBeTrue();

    $response = $this->actingAs($user)->post(route('social.disconnect', 'google'));

    $response->assertRedirect();
    $response->assertSessionHas('success');
    expect($user->fresh()->socialAccounts()->where('provider_name', 'google')->exists())->toBeFalse();
});
