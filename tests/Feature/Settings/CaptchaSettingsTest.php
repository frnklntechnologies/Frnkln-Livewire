<?php

use App\Models\Setting;
use App\Models\User;
use Spatie\Permission\Models\Permission;

test('captcha settings can be updated without overwriting masked secret key', function () {
    $user = User::factory()->create();
    Permission::create(['name' => 'settings.captcha']);
    $user->givePermissionTo('settings.captcha');

    // Create initial settings
    Setting::updateOrCreate(['key' => 'captcha.secret_key'], ['value' => 'my-original-secret-key']);
    Setting::updateOrCreate(['key' => 'captcha.site_key'], ['value' => 'my-site-key']);

    // Visit the edit page to check values
    $response = $this
        ->actingAs($user)
        ->get(route('settings.captcha'));

    $response->assertOk();

    // Save settings with the masked secret_key (i.e. simulating a form submission without changing it)
    $response = $this
        ->actingAs($user)
        ->put(route('settings.captcha.update'), [
            'enabled' => true,
            'type' => 'v2',
            'site_key' => 'my-site-key-updated',
            'secret_key' => '••••••••-key', // masked key from frontend
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    // The site key should be updated, but the secret key in the database should NOT be overwritten by the mask!
    expect(Setting::getValue('captcha.site_key'))->toBe('my-site-key-updated');
    expect(Setting::getValue('captcha.secret_key'))->toBe('my-original-secret-key');

    // Save settings with a new unmasked secret key
    $response = $this
        ->actingAs($user)
        ->put(route('settings.captcha.update'), [
            'enabled' => true,
            'type' => 'v2',
            'site_key' => 'my-site-key-updated',
            'secret_key' => 'my-brand-new-secret-key',
        ]);

    $response->assertSessionHasNoErrors();

    // The secret key in the database should be updated
    expect(Setting::getValue('captcha.secret_key'))->toBe('my-brand-new-secret-key');

    // Save settings and clear secret key (empty string)
    $response = $this
        ->actingAs($user)
        ->put(route('settings.captcha.update'), [
            'enabled' => true,
            'type' => 'v2',
            'site_key' => 'my-site-key-updated',
            'secret_key' => '',
        ]);

    $response->assertSessionHasNoErrors();
    expect(Setting::getValue('captcha.secret_key'))->toBe('');
});
