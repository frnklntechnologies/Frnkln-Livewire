<?php

use App\Models\Setting;
use App\Models\User;
use Spatie\Permission\Models\Permission;

test('google analytics settings can be updated without overwriting masked service account credentials', function () {
    $user = User::factory()->create();
    Permission::create(['name' => 'settings.google_analytics']);
    $user->givePermissionTo('settings.google_analytics');

    // Create initial settings
    Setting::updateOrCreate(['key' => 'google_analytics.service_account_credentials'], ['value' => 'my-original-credentials-json']);
    Setting::updateOrCreate(['key' => 'google_analytics.ga4_property_id'], ['value' => '123456789']);

    // Visit the edit page to check values
    $response = $this
        ->actingAs($user)
        ->get(route('settings.google-analytics'));

    $response->assertOk()
        ->assertViewIs('dashboard::pages.settings.ga-settings');

    // Save settings with the masked credentials (i.e. simulating a form submission without changing it)
    $response = $this
        ->actingAs($user)
        ->put(route('settings.google-analytics.update'), [
            'enabled' => true,
            'ga4_property_id' => '123456789',
            'service_account_credentials' => '••••••••', // masked key from frontend
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    // The property id should remain, and the credentials in the database should NOT be overwritten by the mask!
    expect(Setting::getValue('google_analytics.ga4_property_id'))->toBe('123456789');
    expect(Setting::getValue('google_analytics.service_account_credentials'))->toBe('my-original-credentials-json');

    // Save settings with new unmasked credentials
    $response = $this
        ->actingAs($user)
        ->put(route('settings.google-analytics.update'), [
            'enabled' => true,
            'ga4_property_id' => '123456789',
            'service_account_credentials' => 'my-new-credentials-json',
        ]);

    $response->assertSessionHasNoErrors();

    // The credentials in the database should be updated
    expect(Setting::getValue('google_analytics.service_account_credentials'))->toBe('my-new-credentials-json');

    // Save settings and clear credentials (empty string)
    $response = $this
        ->actingAs($user)
        ->put(route('settings.google-analytics.update'), [
            'enabled' => true,
            'ga4_property_id' => '123456789',
            'service_account_credentials' => '',
        ]);

    $response->assertSessionHasNoErrors();
    expect(Setting::getValue('google_analytics.service_account_credentials'))->toBe('');
});

test('google analytics test connection returns translated messages and handles empty inputs', function () {
    $user = User::factory()->create();
    Permission::create(['name' => 'settings.google_analytics']);
    $user->givePermissionTo('settings.google_analytics');

    // Test with missing property and credentials
    $response = $this
        ->actingAs($user)
        ->postJson(route('settings.google-analytics.test'), [
            'ga4_property_id' => '',
            'service_account_credentials' => '',
        ]);

    $response->assertStatus(400)
        ->assertJson([
            'success' => false,
            'message' => __('settings.ga_incomplete_config'),
        ]);

    expect(__('settings.ga_connection_success'))->not->toBe('settings.ga_connection_success');
    expect(__('settings.ga_incomplete_config'))->not->toBe('settings.ga_incomplete_config');
});
