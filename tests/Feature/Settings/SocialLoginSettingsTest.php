<?php

use App\Models\Setting;
use App\Models\User;
use Spatie\Permission\Models\Permission;

test('social login settings can be updated without overwriting masked client secret keys', function () {
    $user = User::factory()->create();
    Permission::create(['name' => 'settings.social_login']);
    $user->givePermissionTo('settings.social_login');

    // Create initial settings
    Setting::updateOrCreate(['key' => 'social_login.google.client_secret'], ['value' => 'google-original-secret']);
    Setting::updateOrCreate(['key' => 'social_login.google.client_id'], ['value' => 'google-client-id']);

    // Visit the edit page to check values
    $response = $this
        ->actingAs($user)
        ->get(route('settings.social-login'));

    $response->assertOk();

    // Save settings with the masked secret (i.e. simulating a form submission without changing it)
    $response = $this
        ->actingAs($user)
        ->put(route('settings.social-login.update'), [
            'google' => [
                'client_id' => 'google-client-id-updated',
                'client_secret' => '••••••••cret', // masked key from frontend
                'enabled' => true,
            ],
            'facebook' => [
                'client_id' => '',
                'client_secret' => '',
                'enabled' => false,
            ],
            'twitter' => [
                'client_id' => '',
                'client_secret' => '',
                'enabled' => false,
            ],
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    // The client id should be updated, but the client secret in the database should NOT be overwritten by the mask!
    expect(Setting::getValue('social_login.google.client_id'))->toBe('google-client-id-updated');
    expect(Setting::getValue('social_login.google.client_secret'))->toBe('google-original-secret');

    // Save settings with a new unmasked client secret
    $response = $this
        ->actingAs($user)
        ->put(route('settings.social-login.update'), [
            'google' => [
                'client_id' => 'google-client-id-updated',
                'client_secret' => 'google-brand-new-secret',
                'enabled' => true,
            ],
            'facebook' => [
                'client_id' => '',
                'client_secret' => '',
                'enabled' => false,
            ],
            'twitter' => [
                'client_id' => '',
                'client_secret' => '',
                'enabled' => false,
            ],
        ]);

    $response->assertSessionHasNoErrors();

    // The secret in the database should be updated
    expect(Setting::getValue('social_login.google.client_secret'))->toBe('google-brand-new-secret');

    // Save settings and clear client secret (empty string)
    $response = $this
        ->actingAs($user)
        ->put(route('settings.social-login.update'), [
            'google' => [
                'client_id' => 'google-client-id-updated',
                'client_secret' => '',
                'enabled' => true,
            ],
            'facebook' => [
                'client_id' => '',
                'client_secret' => '',
                'enabled' => false,
            ],
            'twitter' => [
                'client_id' => '',
                'client_secret' => '',
                'enabled' => false,
            ],
        ]);

    $response->assertSessionHasNoErrors();
    expect(Setting::getValue('social_login.google.client_secret'))->toBeNull();
});

test('social login settings can be updated for all providers including apple', function () {
    $user = User::factory()->create();
    Permission::create(['name' => 'settings.social_login']);
    $user->givePermissionTo('settings.social_login');

    $response = $this
        ->actingAs($user)
        ->get(route('settings.social-login'));

    $response->assertOk()
        ->assertViewIs('dashboard::pages.settings.social-login')
        ->assertViewHas('settings')
        ->assertViewHas('settings.google')
        ->assertViewHas('settings.apple')
        ->assertViewHas('settings.facebook')
        ->assertViewHas('settings.twitter');

    $response = $this
        ->actingAs($user)
        ->put(route('settings.social-login.update'), [
            'google' => ['client_id' => 'gid', 'client_secret' => 'gsec', 'enabled' => true],
            'apple' => ['client_id' => 'com.example.service', 'client_secret' => 'applesec', 'enabled' => true],
            'facebook' => ['client_id' => 'fbid', 'client_secret' => 'fbsec', 'enabled' => false],
            'twitter' => ['client_id' => 'twid', 'client_secret' => 'twsec', 'enabled' => false],
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    expect(Setting::getValue('social_login.apple.client_id'))->toBe('com.example.service');
    expect(Setting::getValue('social_login.apple.client_secret'))->toBe('applesec');
    expect(filter_var(Setting::getValue('social_login.apple.enabled'), FILTER_VALIDATE_BOOLEAN))->toBeTrue();
});
