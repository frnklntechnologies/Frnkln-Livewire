<?php

use App\Models\Setting;
use App\Models\SocialAccount;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Plugins\MediaManager\Models\Media;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

test('unauthorized users cannot trigger mail test', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->post(route('settings.mail.test'), [
        'test_email' => 'test@example.com',
    ]);

    $response->assertForbidden();
});

test('social account tokens are encrypted at rest', function () {
    $user = User::factory()->create();

    $account = SocialAccount::create([
        'user_id' => $user->id,
        'provider_name' => 'google',
        'provider_id' => '123456789',
        'token' => 'secret-oauth-access-token',
        'refresh_token' => 'secret-oauth-refresh-token',
    ]);

    // Transparent accessor decrypts
    expect($account->token)->toBe('secret-oauth-access-token');

    // Database stores encrypted value
    $rawToken = $account->getAttributes()['token'];
    expect($rawToken)->not->toBe('secret-oauth-access-token');
    expect(Crypt::decryptString($rawToken))->toBe('secret-oauth-access-token');
});

test('admin password reset invalidates user active sessions', function () {
    $admin = User::factory()->create();
    $permission = Permission::firstOrCreate(['name' => 'users.edit', 'guard_name' => 'web']);
    $admin->givePermissionTo($permission);
    $this->actingAs($admin);

    $targetUser = User::factory()->create();

    // Insert dummy session for target user
    DB::table('sessions')->insert([
        'id' => 'dummy_session_123',
        'user_id' => $targetUser->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'TestBrowser',
        'payload' => base64_encode('dummy_payload'),
        'last_activity' => time(),
    ]);

    expect(DB::table('sessions')->where('user_id', $targetUser->id)->count())->toBe(1);

    $response = $this->post(route('users.reset-password', $targetUser));
    $response->assertRedirect();

    // Verify session was deleted
    expect(DB::table('sessions')->where('user_id', $targetUser->id)->count())->toBe(0);
});

test('lock screen unlock rejects external open redirect URLs', function () {
    $user = User::factory()->create([
        'password' => bcrypt('secret-password-123'),
    ]);
    $this->actingAs($user);

    session(['url.intended' => 'https://malicious-phishing.com/steal']);

    $response = $this->post(route('user.unlock'), [
        'password' => 'secret-password-123',
    ]);

    $response->assertRedirect(route('dashboard'));
});

test('lock screen unlock accepts safe internal relative redirect URLs', function () {
    $user = User::factory()->create([
        'password' => bcrypt('secret-password-123'),
    ]);
    $this->actingAs($user);

    session(['url.intended' => '/dashboard/kanban']);

    $response = $this->post(route('user.unlock'), [
        'password' => 'secret-password-123',
    ]);

    $response->assertRedirect('/dashboard/kanban');
});

test('unauthorized users without settings permissions are forbidden from settings hub', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('settings.index'));

    $response->assertForbidden();
});

test('mail credentials and API keys are included in encrypted_settings configuration', function () {
    $encrypted = config('frnkln.security.encrypted_settings', []);

    expect($encrypted)->toContain('mail.sendgrid_api_key')
        ->toContain('mail.brevo_key')
        ->toContain('mail.smtp_password')
        ->toContain('mail.resend_api_key')
        ->toContain('mail.mailgun_secret')
        ->toContain('mail.ses_secret');
});

test('media policy restricts access to other users media when own_media_only is enabled', function () {
    app(SettingsService::class)->set('media.own_media_only', true);

    $userA = User::factory()->create();
    $permission = Permission::firstOrCreate(['name' => 'media.view', 'guard_name' => 'web']);
    $userA->givePermissionTo($permission);

    $userB = User::factory()->create();

    $media = Media::create([
        'user_id' => $userB->id,
        'name' => 'test.jpg',
        'path' => 'media/test.jpg',
        'mime_type' => 'image/jpeg',
        'type' => 'image',
        'size' => 1024,
    ]);

    expect($userA->can('view', $media))->toBeFalse();

    $superAdmin = User::factory()->create();
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $superAdmin->assignRole($role);
    expect($superAdmin->can('view', $media))->toBeTrue();
});

test('media policy restricts update and delete to file author by default', function () {
    // Delete any existing setting so it tests the default behavior
    Setting::where('key', 'media.own_media_only')->delete();

    $author = User::factory()->create();
    $otherUser = User::factory()->create();
    $admin = User::factory()->create();

    $editPerm = Permission::firstOrCreate(['name' => 'media.files.edit', 'guard_name' => 'web']);
    $deletePerm = Permission::firstOrCreate(['name' => 'media.files.delete', 'guard_name' => 'web']);
    $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);

    $author->givePermissionTo([$editPerm, $deletePerm]);
    $otherUser->givePermissionTo([$editPerm, $deletePerm]);
    $admin->assignRole($adminRole);

    $media = Media::create([
        'user_id' => $author->id,
        'name' => 'author-doc.pdf',
        'path' => 'media/author-doc.pdf',
        'mime_type' => 'application/pdf',
        'type' => 'document',
        'size' => 2048,
    ]);

    // Author can update and delete
    expect($author->can('update', $media))->toBeTrue();
    expect($author->can('delete', $media))->toBeTrue();

    // Other user with same permissions CANNOT update or delete
    expect($otherUser->can('update', $media))->toBeFalse();
    expect($otherUser->can('delete', $media))->toBeFalse();

    // Admin can update and delete
    expect($admin->can('update', $media))->toBeTrue();
    expect($admin->can('delete', $media))->toBeTrue();
});

test('media listing scopes by author by default for non-privileged users', function () {
    Setting::where('key', 'media.own_media_only')->delete();

    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $viewPerm = Permission::firstOrCreate(['name' => 'media.view', 'guard_name' => 'web']);
    $userA->givePermissionTo($viewPerm);

    $mediaA = Media::create([
        'user_id' => $userA->id,
        'name' => 'file_a.jpg',
        'path' => 'media/file_a.jpg',
        'mime_type' => 'image/jpeg',
        'type' => 'image',
        'size' => 1024,
    ]);

    $mediaB = Media::create([
        'user_id' => $userB->id,
        'name' => 'file_b.jpg',
        'path' => 'media/file_b.jpg',
        'mime_type' => 'image/jpeg',
        'type' => 'image',
        'size' => 1024,
    ]);

    $this->actingAs($userA);
    $response = $this->get(route('media.index'));
    $response->assertOk();

    // Verify response media only contains userA media
    $response->assertViewIs('media-manager::index');
    $mediaData = $response->viewData('media');
    expect($mediaData)->toHaveCount(1)
        ->and($mediaData->first()->id)->toBe($mediaA->id);
});
