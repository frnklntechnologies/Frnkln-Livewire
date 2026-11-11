<?php

use App\Models\ApiKey;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'settings.api_key', 'guard_name' => 'web']);
    Setting::setValue('api_enabled', 1);
});

test('unauthenticated users cannot access api settings', function () {
    $this->get(route('settings.api'))
        ->assertRedirect(route('login'));
});

test('users without permission cannot access api settings', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings.api'))
        ->assertForbidden();
});

test('users with permission can view api settings and keys', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.api_key');

    $tokenData = ApiKey::generateToken();
    ApiKey::create([
        'name' => 'Test Mobile App',
        'key_prefix' => $tokenData['prefix'],
        'key_hash' => $tokenData['hash'],
        'scopes' => ['*'],
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)
        ->get(route('settings.api'));

    $response->assertOk();
    $response->assertViewIs('dashboard::pages.settings.api');
    $response->assertViewHas('apiKeys');
    $apiKeys = $response->viewData('apiKeys');
    expect($apiKeys)->toHaveCount(1)
        ->and($apiKeys[0]['name'])->toBe('Test Mobile App');
});

test('admin can update global api settings', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.api_key');

    $this->actingAs($user)
        ->put(route('settings.api.update'), [
            'enabled' => true,
            'default_rate_limit' => 120,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(Setting::getValue('api_enabled'))->toBe('1');
    expect((int) Setting::getValue('api_default_rate_limit'))->toBe(120);
});

test('admin can create a new api key and receives one-time raw token in flash', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.api_key');

    $response = $this->actingAs($user)
        ->post(route('settings.api.keys.store'), [
            'name' => 'Zapier Integration',
            'expiration' => '30_days',
            'scopes' => ['pages:read'],
            'allowed_ips' => '192.168.1.1, 10.0.0.0/24',
            'rate_limit' => 300,
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    $apiKey = ApiKey::where('name', 'Zapier Integration')->first();
    expect($apiKey)->not->toBeNull();
    expect($apiKey->scopes)->toBe(['pages:read']);
    expect($apiKey->allowed_ips)->toBe(['192.168.1.1', '10.0.0.0/24']);
    expect($apiKey->rate_limit)->toBe(300);
    expect($apiKey->is_active)->toBeTrue();
    expect($apiKey->expires_at)->not->toBeNull();

    // Check flash session contains the raw plainTextToken
    $newKeyFlash = session('new_api_key');
    expect($newKeyFlash)->toBeArray();
    expect($newKeyFlash['token'])->toStartWith('frk_live_');
    expect(hash('sha256', $newKeyFlash['token']))->toBe($apiKey->key_hash);
});

test('admin can toggle api key active status', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.api_key');

    $tokenData = ApiKey::generateToken();
    $key = ApiKey::create([
        'name' => 'Toggle Key',
        'key_prefix' => $tokenData['prefix'],
        'key_hash' => $tokenData['hash'],
        'scopes' => ['*'],
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->patch(route('settings.api.keys.toggle', $key))
        ->assertRedirect();

    expect($key->fresh()->is_active)->toBeFalse();

    $this->actingAs($user)
        ->patch(route('settings.api.keys.toggle', $key))
        ->assertRedirect();

    expect($key->fresh()->is_active)->toBeTrue();
});

test('admin can revoke and delete an api key', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.api_key');

    $tokenData = ApiKey::generateToken();
    $key = ApiKey::create([
        'name' => 'Delete Key',
        'key_prefix' => $tokenData['prefix'],
        'key_hash' => $tokenData['hash'],
        'scopes' => ['*'],
        'is_active' => true,
    ]);

    $this->actingAs($user)
        ->delete(route('settings.api.keys.destroy', $key))
        ->assertRedirect();

    expect(ApiKey::find($key->id))->toBeNull();
});

test('api ping endpoint is accessible without token as healthcheck', function () {
    $this->getJson('/api/v1/ping')
        ->assertStatus(200)
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('authenticated', false);
});

test('api rejects unauthenticated requests to protected endpoints with 401 unauthorized', function () {
    $this->getJson('/api/v1/pages')
        ->assertStatus(401)
        ->assertJsonPath('error.code', 'UNAUTHORIZED');
});

test('api rejects invalid tokens with 401 unauthorized', function () {
    $this->withHeader('Authorization', 'Bearer invalid_token_12345')
        ->getJson('/api/v1/ping')
        ->assertStatus(401)
        ->assertJsonPath('error.code', 'UNAUTHORIZED');
});

test('api authenticates via bearer token and updates last used timestamp', function () {
    $tokenData = ApiKey::generateToken();
    $key = ApiKey::create([
        'name' => 'Valid Client',
        'key_prefix' => $tokenData['prefix'],
        'key_hash' => $tokenData['hash'],
        'scopes' => ['*'],
        'is_active' => true,
    ]);

    expect($key->last_used_at)->toBeNull();

    $response = $this->withHeader('Authorization', 'Bearer '.$tokenData['plainTextToken'])
        ->getJson('/api/v1/ping');

    $response->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('authenticated_as', 'Valid Client');

    expect($key->fresh()->last_used_at)->not->toBeNull();
});

test('api authenticates via X-API-KEY header', function () {
    $tokenData = ApiKey::generateToken();
    $key = ApiKey::create([
        'name' => 'Header Client',
        'key_prefix' => $tokenData['prefix'],
        'key_hash' => $tokenData['hash'],
        'scopes' => ['*'],
        'is_active' => true,
    ]);

    $response = $this->withHeader('X-API-KEY', $tokenData['plainTextToken'])
        ->getJson('/api/v1/ping');

    $response->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('authenticated_as', 'Header Client');
});

test('deactivated api key returns 403 forbidden', function () {
    $tokenData = ApiKey::generateToken();
    ApiKey::create([
        'name' => 'Inactive Client',
        'key_prefix' => $tokenData['prefix'],
        'key_hash' => $tokenData['hash'],
        'scopes' => ['*'],
        'is_active' => false,
    ]);

    $this->withHeader('Authorization', 'Bearer '.$tokenData['plainTextToken'])
        ->getJson('/api/v1/ping')
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'FORBIDDEN');
});

test('expired api key returns 401 unauthorized', function () {
    $tokenData = ApiKey::generateToken();
    ApiKey::create([
        'name' => 'Expired Client',
        'key_prefix' => $tokenData['prefix'],
        'key_hash' => $tokenData['hash'],
        'scopes' => ['*'],
        'is_active' => true,
        'expires_at' => Carbon::now()->subDay(),
    ]);

    $this->withHeader('Authorization', 'Bearer '.$tokenData['plainTextToken'])
        ->getJson('/api/v1/ping')
        ->assertStatus(401)
        ->assertJsonPath('error.code', 'UNAUTHORIZED');
});

test('ip whitelist blocks unauthorized client ips', function () {
    $tokenData = ApiKey::generateToken();
    ApiKey::create([
        'name' => 'IP Restricted Client',
        'key_prefix' => $tokenData['prefix'],
        'key_hash' => $tokenData['hash'],
        'scopes' => ['*'],
        'allowed_ips' => ['10.0.0.1'],
        'is_active' => true,
    ]);

    // Request from 127.0.0.1 (not in allowed list)
    $this->withHeader('Authorization', 'Bearer '.$tokenData['plainTextToken'])
        ->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->getJson('/api/v1/ping')
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'FORBIDDEN');

    // Request from allowed IP
    $this->withHeader('Authorization', 'Bearer '.$tokenData['plainTextToken'])
        ->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->getJson('/api/v1/ping')
        ->assertOk();
});

test('api scope middleware enforces endpoint permissions', function () {
    // Key with only posts:read (does NOT have pages:read)
    $tokenDataNoPages = ApiKey::generateToken();
    ApiKey::create([
        'name' => 'Blog Client',
        'key_prefix' => $tokenDataNoPages['prefix'],
        'key_hash' => $tokenDataNoPages['hash'],
        'scopes' => ['posts:read'],
        'is_active' => true,
    ]);

    $this->withHeader('Authorization', 'Bearer '.$tokenDataNoPages['plainTextToken'])
        ->getJson('/api/v1/pages')
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'INSUFFICIENT_SCOPE');

    // Key with pages:read
    $tokenDataWithPages = ApiKey::generateToken();
    ApiKey::create([
        'name' => 'Pages Client',
        'key_prefix' => $tokenDataWithPages['prefix'],
        'key_hash' => $tokenDataWithPages['hash'],
        'scopes' => ['pages:read'],
        'is_active' => true,
    ]);

    $this->withHeader('Authorization', 'Bearer '.$tokenDataWithPages['plainTextToken'])
        ->getJson('/api/v1/pages')
        ->assertOk();
});

test('globally disabled api returns 403 forbidden', function () {
    Setting::setValue('api_enabled', 0);

    $tokenData = ApiKey::generateToken();
    ApiKey::create([
        'name' => 'Client',
        'key_prefix' => $tokenData['prefix'],
        'key_hash' => $tokenData['hash'],
        'scopes' => ['*'],
        'is_active' => true,
    ]);

    $this->withHeader('Authorization', 'Bearer '.$tokenData['plainTextToken'])
        ->getJson('/api/v1/ping')
        ->assertStatus(403);
});

test('api keys list in settings does not expose plaintext token', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('settings.api_key');

    $tokenData = ApiKey::generateToken();
    ApiKey::create([
        'name' => 'Secret Token Key',
        'key_prefix' => $tokenData['prefix'],
        'key_hash' => $tokenData['hash'],
        'key_token' => $tokenData['plainTextToken'],
        'scopes' => ['*'],
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)->get(route('settings.api'));
    $response->assertOk();
    $response->assertViewIs('dashboard::pages.settings.api');
    $response->assertViewHas('apiKeys');
    $apiKeys = $response->viewData('apiKeys');
    expect($apiKeys)->not->toBeEmpty()
        ->and($apiKeys[0]['name'])->toBe('Secret Token Key')
        ->and($apiKeys[0]['key_prefix'])->toBe($tokenData['prefix'])
        ->and(array_key_exists('key_token', $apiKeys[0]))->toBeFalse();
});
