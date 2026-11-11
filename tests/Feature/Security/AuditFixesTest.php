<?php

use App\Http\Middleware\SecurityHeaders;
use App\Models\ApiKey;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Services\EmailService;
use App\Support\Registration;
use Frnkln\Support\Helpers;
use Plugins\Members\Models\Member;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    foreach (['users.view', 'users.create', 'users.edit', 'users.delete', 'roles.edit', 'settings.general'] as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }

    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    $this->managerRole = Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web']);
    $this->managerRole->syncPermissions(['users.view', 'users.create', 'users.edit']);

    // Grants a permission the manager does not hold.
    $this->powerRole = Role::firstOrCreate(['name' => 'Power', 'guard_name' => 'web']);
    $this->powerRole->syncPermissions(['users.view', 'users.delete']);

    $this->manager = User::factory()->create(['email_verified_at' => now()]);
    $this->manager->assignRole($this->managerRole);
});

function userPayload(User $user, ?string $role): array
{
    return ['name' => $user->name, 'email' => $user->email, 'role' => $role, 'is_active' => true];
}

test('a user manager cannot grant a role with permissions they do not hold', function () {
    $target = User::factory()->create();

    $this->actingAs($this->manager)
        ->put(route('users.update', $target), userPayload($target, 'Power'))
        ->assertSessionHas('error', __('platform.flash_role_not_assignable'));

    expect($target->fresh()->hasRole('Power'))->toBeFalse();
});

test('a user manager can grant a role within their own permissions', function () {
    $target = User::factory()->create();
    $limited = Role::firstOrCreate(['name' => 'Viewer', 'guard_name' => 'web']);
    $limited->syncPermissions(['users.view']);

    $this->actingAs($this->manager)
        ->put(route('users.update', $target), userPayload($target, 'Viewer'))
        ->assertSessionHas('success');

    expect($target->fresh()->hasRole('Viewer'))->toBeTrue();
});

test('a user manager cannot change their own role', function () {
    $limited = Role::firstOrCreate(['name' => 'Viewer', 'guard_name' => 'web']);
    $limited->syncPermissions(['users.view']);

    $this->actingAs($this->manager)
        ->put(route('users.update', $this->manager), userPayload($this->manager, 'Viewer'))
        ->assertSessionHas('error', __('platform.flash_role_not_assignable'));

    expect($this->manager->fresh()->hasRole('Manager'))->toBeTrue();
});

test('a user manager cannot create users with a role above their permissions', function () {
    $this->actingAs($this->manager)->post(route('users.store'), [
        'name' => 'Created', 'email' => 'created@example.com', 'password' => 'Password123!',
        'password_confirmation' => 'Password123!', 'role' => 'Power', 'is_active' => true,
    ])->assertSessionHas('error', __('platform.flash_role_not_assignable'));

    expect(User::where('email', 'created@example.com')->exists())->toBeFalse();
});

test('admins can still grant any role', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');
    $target = User::factory()->create();

    $this->actingAs($admin)
        ->put(route('users.update', $target), userPayload($target, 'Power'))
        ->assertSessionHas('success');

    expect($target->fresh()->hasRole('Power'))->toBeTrue();
});

test('administrative roles can never become the default sign-up role', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');
    $adminRole = Role::findByName('Admin', 'web');

    $this->actingAs($admin)->put(route('roles.update', $adminRole), [
        'name' => 'Admin', 'is_default' => true, 'permissions' => [],
    ]);

    expect((bool) $adminRole->fresh()->is_default)->toBeFalse();
});

test('general settings save the public sign-up switch', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');

    expect(Registration::isOpen())->toBeFalse();

    $this->actingAs($admin)->put(route('settings.general.update'), [
        'timezone' => 'UTC', 'default_locale' => 'pt_BR', 'enable_locale_selector' => true,
        'layout_style' => 'sidebar', 'allow_registration' => true,
    ])->assertSessionHasNoErrors();

    Setting::clearRuntimeCache();
    expect(Registration::isOpen())->toBeTrue();
});

test('email template variables are escaped except the ones that carry html', function () {
    $html = app(EmailService::class)->interpolateVariables(
        '<p>{{ contact_name }}</p>{{ reply_content }}',
        ['contact_name' => '<a href="https://evil.test">Clique</a>', 'reply_content' => '<strong>Olá</strong>'],
    );

    expect($html)
        ->toContain('&lt;a href=&quot;https://evil.test&quot;&gt;Clique&lt;/a&gt;')
        ->not->toContain('<a href="https://evil.test">')
        ->toContain('<strong>Olá</strong>');
});

test('a member changing their email loses the verified status', function () {
    $member = Member::create([
        'name' => 'Member', 'email' => 'old@member.test', 'password' => 'Secret123!',
        'is_active' => true, 'email_verified_at' => now(),
    ]);

    $this->actingAs($member, 'member')->put(route('member.profile.update'), [
        'name' => 'Member', 'email' => 'new@member.test',
    ])->assertSessionHasNoErrors();

    expect($member->fresh()->email)->toBe('new@member.test')
        ->and($member->fresh()->email_verified_at)->toBeNull();
});

test('api finds pages by slug and by numeric id', function () {
    Setting::setValue('api_enabled', 1);
    $token = ApiKey::generateToken();
    ApiKey::create(['name' => 'Client', 'key_prefix' => $token['prefix'], 'key_hash' => $token['hash'], 'scopes' => ['*'], 'is_active' => true]);
    $page = Page::create(['title' => 'Sobre', 'slug' => 'sobre', 'template' => 'default', 'status' => 'published']);

    $this->withHeader('Authorization', 'Bearer '.$token['plainTextToken'])
        ->getJson('/api/v1/pages/sobre')->assertOk()->assertJsonPath('data.slug', 'sobre');
    $this->withHeader('Authorization', 'Bearer '.$token['plainTextToken'])
        ->getJson('/api/v1/pages/'.$page->id)->assertOk()->assertJsonPath('data.slug', 'sobre');
});

test('revision routes reject non numeric revision ids', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');
    $page = Page::create(['title' => 'Página', 'slug' => 'pagina', 'template' => 'default', 'status' => 'published']);

    $this->actingAs($admin)->post('/'.Helpers::adminPrefix()."/revisions/page/{$page->uuid}/abc/restore")->assertNotFound();
});

test('web responses carry baseline security headers', function () {
    $response = $this->get(route('login'))->assertOk();

    foreach (SecurityHeaders::HEADERS as $name => $value) {
        $response->assertHeader($name, $value);
    }
});

test('api formats page dates as ISO-8601 in the site timezone', function () {
    Setting::setValue('api_enabled', 1);
    Setting::setValue('general.timezone', 'America/Sao_Paulo');
    $token = ApiKey::generateToken();
    ApiKey::create(['name' => 'Client', 'key_prefix' => $token['prefix'], 'key_hash' => $token['hash'], 'scopes' => ['*'], 'is_active' => true]);
    $page = Page::create(['title' => 'Datas', 'slug' => 'datas', 'template' => 'default', 'status' => 'published']);
    $page->forceFill(['created_at' => '2026-01-10 12:00:00', 'updated_at' => '2026-01-11 12:00:00'])->saveQuietly();

    $expectedCreated = $page->fresh()->created_at->setTimezone('America/Sao_Paulo')->toIso8601String();
    $expectedUpdated = $page->fresh()->updated_at->setTimezone('America/Sao_Paulo')->toIso8601String();

    $this->withHeader('Authorization', 'Bearer '.$token['plainTextToken'])
        ->getJson('/api/v1/pages/datas')
        ->assertOk()
        ->assertJsonPath('data.created_at', $expectedCreated)
        ->assertJsonPath('data.updated_at', $expectedUpdated);

    $this->withHeader('Authorization', 'Bearer '.$token['plainTextToken'])
        ->getJson('/api/v1/pages')
        ->assertOk()
        ->assertJsonPath('data.0.created_at', $expectedCreated)
        ->assertJsonMissingPath('data.0.updated_at');
});
