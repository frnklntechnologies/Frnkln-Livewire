<?php

use App\Models\User;

test('password page passes user passkeys list', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $user->passkeys()->create([
        'name' => 'MacBook Touch ID',
        'credential_id' => 'test-credential-id-123',
        'credential' => ['type' => 'public-key', 'id' => 'test-credential-id-123'],
    ]);

    $response = $this
        ->actingAs($user)
        ->get(route('user-password.edit'));

    $response->assertOk()
        ->assertViewIs('dashboard::pages.account.password')
        ->assertViewHas('passkeys');

    $passkeys = $response->viewData('passkeys');
    expect($passkeys)->toHaveCount(1)
        ->and($passkeys[0]['name'])->toBe('MacBook Touch ID');
});

test('user can fetch passkey registration options', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $response = $this
        ->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('passkey.registration-options'));

    $response->assertOk()
        ->assertJsonStructure([
            'options' => [
                'challenge',
                'rp',
                'user',
                'pubKeyCredParams',
            ],
        ]);
});

test('user can delete their own passkey', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $passkey = $user->passkeys()->create([
        'name' => 'iPhone Face ID',
        'credential_id' => 'test-credential-id-456',
        'credential' => ['type' => 'public-key', 'id' => 'test-credential-id-456'],
    ]);

    $response = $this
        ->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('passkey.destroy', $passkey->id));

    $response->assertRedirect();

    $this->assertDatabaseMissing('passkeys', [
        'id' => $passkey->id,
    ]);
});

test('user cannot delete another user passkey', function () {
    $user1 = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    $user2 = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    $passkey = $user2->passkeys()->create([
        'name' => 'Other User Key',
        'credential_id' => 'test-credential-id-789',
        'credential' => ['type' => 'public-key', 'id' => 'test-credential-id-789'],
    ]);

    $response = $this
        ->actingAs($user1)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('passkey.destroy', $passkey->id));

    $response->assertStatus(403);

    $this->assertDatabaseHas('passkeys', [
        'id' => $passkey->id,
    ]);
});

test('guest can fetch passkey login options', function () {
    $response = $this->get(route('passkey.login-options'));

    $response->assertOk()
        ->assertJsonStructure([
            'options' => [
                'challenge',
                'rpId',
                'userVerification',
            ],
        ]);
});
