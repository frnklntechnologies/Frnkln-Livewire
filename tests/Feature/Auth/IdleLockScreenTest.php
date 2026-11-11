<?php

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $settings = app(SettingsService::class);
    $settings->set('general.enable_idle_timeout', true);
    $settings->set('general.idle_timeout_minutes', 15);
});

test('lock screen requires authentication', function () {
    $response = $this->get(route('user.lock-screen'));

    $response->assertRedirect(route('login'));
});

test('lock screen redirects to dashboard if idle timeout is disabled', function () {
    app(SettingsService::class)->set('general.enable_idle_timeout', false);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('user.lock-screen'));

    $response->assertRedirect(route('dashboard'));
});

test('lock screen redirects to dashboard if session is not locked', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('user.lock-screen'));

    $response->assertRedirect(route('dashboard'));
});

test('lock screen can be rendered when session is locked', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->withSession(['dashboard_is_locked' => true])
        ->get(route('user.lock-screen'));

    $response->assertOk();
    $response->assertViewIs('dashboard::pages.auth.lock-screen');
    $response->assertViewHas('lockedUser');
    expect($response->viewData('lockedUser')['email'])->toBe($user->email);
});

test('dashboard request redirects to lock screen when session is locked and preserves intended url', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->withSession(['dashboard_is_locked' => true])
        ->get(route('dashboard'));

    $response->assertRedirect(route('user.lock-screen'));
    $this->assertEquals(route('dashboard'), session('url.intended'));
});

test('dashboard request redirects to lock screen when inactivity timeout has expired', function () {
    $user = User::factory()->create();

    // 20 minutes ago (exceeding the 15-minute threshold)
    $expiredTime = time() - (20 * 60);

    $response = $this->actingAs($user)
        ->withSession(['dashboard_last_activity' => $expiredTime])
        ->get(route('dashboard'));

    $response->assertRedirect(route('user.lock-screen'));
    $this->assertTrue(session('dashboard_is_locked'));
});

test('session can be unlocked with correct password and redirects to intended url', function () {
    $user = User::factory()->create([
        'password' => Hash::make('secret123'),
    ]);

    $response = $this->actingAs($user)
        ->withSession([
            'dashboard_is_locked' => true,
            'url.intended' => route('dashboard'),
        ])
        ->post(route('user.unlock'), [
            'password' => 'secret123',
        ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertFalse(session()->has('dashboard_is_locked'));
    $this->assertNotNull(session('dashboard_last_activity'));
    $this->assertNotNull(session('auth.password_confirmed_at'));
});

test('unlock fails with incorrect password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('secret123'),
    ]);

    $response = $this->actingAs($user)
        ->withSession(['dashboard_is_locked' => true])
        ->post(route('user.unlock'), [
            'password' => 'wrong-password',
        ]);

    $response->assertSessionHasErrors('password');
    $this->assertTrue(session('dashboard_is_locked'));
});

test('session can be explicitly locked via trigger route', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('user.lock'));

    $response->assertRedirect(route('user.lock-screen'));
    $this->assertTrue(session('dashboard_is_locked'));
});

test('api requests receive 423 status when locked', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->withSession(['dashboard_is_locked' => true])
        ->postJson(route('users.store'), []);

    $response->assertStatus(423);
    $response->assertJson([
        'locked' => true,
        'redirect' => route('user.lock-screen'),
    ]);
});

test('background polling requests do not refresh idle activity timestamp', function () {
    $user = User::factory()->create();
    $oldActivity = time() - 30;

    $response = $this->actingAs($user)
        ->withSession(['dashboard_last_activity' => $oldActivity])
        ->getJson(route('notifications.unread'));

    $response->assertOk();
    // The activity timestamp should NOT be updated to current time
    $this->assertEquals($oldActivity, session('dashboard_last_activity'));
});

test('session unlock sanitizes api or polling intended url to dashboard', function () {
    $user = User::factory()->create([
        'password' => Hash::make('secret123'),
    ]);

    $response = $this->actingAs($user)
        ->withSession([
            'dashboard_is_locked' => true,
            'url.intended' => route('notifications.unread'),
        ])
        ->post(route('user.unlock'), [
            'password' => 'secret123',
        ]);

    $response->assertRedirect(route('dashboard'));
});

test('public routes are not blocked or redirected when session is locked', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->withSession(['dashboard_is_locked' => true])
        ->get('/');

    $response->assertOk();
});

test('public routes are not blocked or redirected when inactivity timeout has expired', function () {
    $user = User::factory()->create();
    $expiredTime = time() - (30 * 60);

    $response = $this->actingAs($user)
        ->withSession(['dashboard_last_activity' => $expiredTime])
        ->get('/');

    $response->assertOk();
});
