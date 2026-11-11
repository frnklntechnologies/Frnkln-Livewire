<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('password update page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('user-password.edit'));

    $response->assertOk();
});

test('password can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('user-password.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('user-password.edit'));

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('user-password.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'wrong-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

    $response
        ->assertSessionHasErrors('current_password')
        ->assertRedirect(route('user-password.edit'));
});

test('password update page provides sessions and passkeys props', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('user-password.edit'));

    $response->assertOk();
    $response->assertViewIs('dashboard::pages.account.password')
        ->assertViewHas('passkeys')
        ->assertViewHas('sessions');
});

test('individual browser session can be terminated', function () {
    $user = User::factory()->create();

    // Insert dummy sessions in the sessions table
    DB::table('sessions')->insert([
        [
            'id' => 'session_1',
            'user_id' => $user->id,
            'ip_address' => '192.168.1.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'payload' => 'dummy',
            'last_activity' => time(),
        ],
        [
            'id' => 'session_2',
            'user_id' => $user->id,
            'ip_address' => '192.168.1.2',
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X)',
            'payload' => 'dummy',
            'last_activity' => time(),
        ],
    ]);

    $response = $this
        ->actingAs($user)
        ->delete(route('user-sessions.destroy', 'session_2'));

    $response->assertRedirect();

    expect(DB::table('sessions')->where('id', 'session_2')->exists())->toBeFalse();
    expect(DB::table('sessions')->where('id', 'session_1')->exists())->toBeTrue();
});

test('all other browser sessions can be terminated', function () {
    $user = User::factory()->create();

    DB::table('sessions')->insert([
        [
            'id' => 'session_current',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'payload' => 'dummy',
            'last_activity' => time(),
        ],
        [
            'id' => 'session_other_1',
            'user_id' => $user->id,
            'ip_address' => '192.168.1.1',
            'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
            'payload' => 'dummy',
            'last_activity' => time(),
        ],
        [
            'id' => 'session_other_2',
            'user_id' => $user->id,
            'ip_address' => '192.168.1.2',
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X)',
            'payload' => 'dummy',
            'last_activity' => time(),
        ],
    ]);

    // Request with current session
    $response = $this
        ->actingAs($user)
        ->withSession(['_token' => 'dummy'])
        ->delete(route('user-sessions.destroy-others'));

    $response->assertRedirect();

    expect(DB::table('sessions')->where('id', 'session_other_1')->exists())->toBeFalse();
    expect(DB::table('sessions')->where('id', 'session_other_2')->exists())->toBeFalse();
});

test('current session can be terminated and redirects to home', function () {
    $user = User::factory()->create();

    $this->startSession();
    $sessionId = session()->getId();

    $response = $this
        ->actingAs($user)
        ->delete(route('user-sessions.destroy', $sessionId));

    $response->assertRedirect('/');
    expect($response->getSession()->get('login_web_59ba36addc2b2f9401580f014c7f58ea4e30989d'))->toBeNull();
});
