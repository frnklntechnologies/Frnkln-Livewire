<?php

use App\Models\Setting;
use App\Models\User;
use App\Support\Registration;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // Sign-up is closed by default; these tests cover the opened flow.
    Setting::setValue(Registration::SETTING_KEY, true);
});

test('registration is closed by default: screen, submit and email check return 404', function () {
    Setting::setValue(Registration::SETTING_KEY, false);

    $this->get(route('register'))->assertNotFound();
    $this->post(route('register.store'), [
        'name' => 'Intruder', 'email' => 'intruder@example.com', 'phone' => '123456789',
        'password' => 'password', 'password_confirmation' => 'password',
    ])->assertNotFound();
    $this->postJson(route('auth.check_email'), ['email' => 'someone@example.com'])->assertNotFound();

    expect(User::where('email', 'intruder@example.com')->exists())->toBeFalse();
    $this->assertGuest();
    $this->get(route('login'))->assertOk()->assertDontSee('href="'.route('register').'"', false);
});

test('sign-up never grants an administrative role even when it is the default', function () {
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web'])->forceFill(['is_default' => true])->save();

    $this->post(route('register.store'), [
        'name' => 'New User', 'email' => 'new.user@example.com', 'phone' => '123456789',
        'password' => 'password', 'password_confirmation' => 'password',
    ]);

    expect(User::where('email', 'new.user@example.com')->firstOrFail()->hasRole('Admin'))->toBeFalse();
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'phone' => '123456789',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('email check endpoint returns available true for unregistered email', function () {
    $response = $this->postJson(route('auth.check_email'), [
        'email' => 'unique.new.user@example.com',
    ]);

    $response->assertOk()
        ->assertJson([
            'available' => true,
        ]);
});

test('email check endpoint returns available false for already registered email', function () {
    User::factory()->create([
        'email' => 'existing.user@example.com',
    ]);

    $response = $this->postJson(route('auth.check_email'), [
        'email' => 'existing.user@example.com',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'available' => false,
        ]);
});

test('email check endpoint returns validation error for invalid email format', function () {
    $response = $this->postJson(route('auth.check_email'), [
        'email' => 'not-a-valid-email',
    ]);

    $response->assertStatus(422)
        ->assertJson([
            'available' => false,
        ]);
});
