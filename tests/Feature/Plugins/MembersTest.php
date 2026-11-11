<?php

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Setting;
use App\Models\User;
use App\Services\ThemeContextService;
use Frnkln\Facades\PanelSection;
use Frnkln\Support\Locks\EditLockManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Plugins\Members\Models\Member;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // Clear rate limiters between tests
    RateLimiter::clear('member-login:*');
});

test('member can view login and register pages with active theme layout', function () {
    $response = $this->get('/login');
    $response->assertOk();
    $response->assertViewIs('website::plugins.members.auth.login');

    $registerResponse = $this->get('/register');
    $registerResponse->assertOk();
    $registerResponse->assertViewIs('website::plugins.members.auth.register');
});

test('member pages render inside the active theme with the site menus and the form only once', function (string $path, string $formAction) {
    $menu = Menu::query()->create(['name' => 'Principal', 'slug' => 'principal', 'location' => 'main_navigation', 'is_active' => true]);
    MenuItem::query()->create(['menu_id' => $menu->id, 'title' => 'Item do menu do site', 'url' => '/sobre', 'order' => 0, 'type' => 'custom']);
    ThemeContextService::clearMenuCaches();

    $html = $this->get($path)->assertOk()->getContent();

    expect($html)
        ->toContain('theme-consulting')
        ->toContain('vendor/themes/consora/css/main.css')
        ->toContain('tp-breadcrumb-title')
        ->toContain('tp-contact-from')->toContain('tp-contact-input')->toContain('tp-btn')
        ->toContain('Item do menu do site')
        ->not->toContain('data-slot="alert"')
        ->not->toContain("{' '}")
        ->and(substr_count($html, 'action="'.$formAction.'"'))->toBe(1);
})->with([
    'login' => ['/login', fn () => route('member.login.store')],
    'register' => ['/register', fn () => route('member.register.store')],
    'forgot password' => ['/forgot-password', fn () => route('member.password.email')],
]);

test('member pages use only the theme markup, not the plugin styling', function () {
    $html = $this->get('/login')->assertOk()->getContent();

    expect($html)->not->toContain('--member-primary')
        ->not->toContain('rounded-3xl')
        ->not->toContain('members-area');
});

test('themes without their own member pages fall back to the plugin views', function () {
    $emptyTheme = storage_path('framework/testing/theme-without-member-pages');
    File::ensureDirectoryExists($emptyTheme);
    View::replaceNamespace('website', $emptyTheme);
    View::getFinder()->flush();

    $this->get('/login')
        ->assertOk()
        ->assertViewIs('members::auth.login')
        ->assertSee('--member-primary: #063A2F', false);

    File::deleteDirectory($emptyTheme);
});

test('member portal pages render inside the active theme', function () {
    $member = Member::create(['name' => 'Portal Member', 'email' => 'portal@member.test', 'password' => 'SecretPassword123!', 'is_active' => true]);

    foreach (['/account/profile', '/account/profile/edit'] as $path) {
        $this->actingAs($member, 'member')->get($path)
            ->assertOk()
            ->assertSee('theme-consulting', false)
            ->assertSee('tp-section-title', false)
            ->assertSee(route('member.logout'), false);
    }
});

test('member can register and is logged into member guard', function () {
    $response = $this->post('/register', [
        'name' => 'Jane Member',
        'email' => 'jane@member.test',
        'phone' => '11999999999',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertRedirect('/account/profile');

    $this->assertDatabaseHas('members', [
        'email' => 'jane@member.test',
        'name' => 'Jane Member',
        'is_active' => true,
    ]);

    expect(Auth::guard('member')->check())->toBeTrue();
    expect(Auth::guard('member')->user()->email)->toBe('jane@member.test');
});

test('member can login and access /account/profile and /account/profile/edit', function () {
    $member = Member::create([
        'name' => 'John Member',
        'email' => 'john@member.test',
        'password' => 'SecretPassword123!',
        'is_active' => true,
    ]);

    $response = $this->post('/login', [
        'email' => 'john@member.test',
        'password' => 'SecretPassword123!',
    ]);

    $response->assertRedirect('/account/profile');
    expect(Auth::guard('member')->check())->toBeTrue();

    // /account redirects to /account/profile
    $redirectResponse = $this->actingAs($member, 'member')->get('/account');
    $redirectResponse->assertRedirect('/account/profile');

    // /account/profile shows dashboard
    $accountResponse = $this->actingAs($member, 'member')->get('/account/profile');
    $accountResponse->assertOk();
    $accountResponse->assertViewIs('website::plugins.members.portal.dashboard');
    $accountResponse->assertViewHas('member');
    expect($accountResponse->viewData('member')['email'])->toBe('john@member.test');

    // /account/profile/edit shows profile edit page
    $editResponse = $this->actingAs($member, 'member')->get('/account/profile/edit');
    $editResponse->assertOk();
    $editResponse->assertViewIs('website::plugins.members.portal.profile');
    $editResponse->assertViewHas('member');
    expect($editResponse->viewData('member')['email'])->toBe('john@member.test');
});

test('member is blocked when is_active is false', function () {
    $member = Member::create([
        'name' => 'Inactive Member',
        'email' => 'inactive@member.test',
        'password' => 'SecretPassword123!',
        'is_active' => false,
    ]);

    $response = $this->post('/login', [
        'email' => 'inactive@member.test',
        'password' => 'SecretPassword123!',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('email');
    expect(Auth::guard('member')->check())->toBeFalse();

    // Trying to access /account/profile directly with an inactive member
    $accountResponse = $this->actingAs($member, 'member')->get('/account/profile');
    $accountResponse->assertRedirect('/login');
});

test('member login applies rate limiting on brute force', function () {
    $email = 'brute@member.test';

    // 5 failed attempts
    for ($i = 0; $i < 5; $i++) {
        $response = $this->post('/login', [
            'email' => $email,
            'password' => 'wrongpassword',
        ]);
        $response->assertSessionHasErrors('email');
    }

    // 6th attempt should be blocked by rate limiter
    $blockedResponse = $this->post('/login', [
        'email' => $email,
        'password' => 'wrongpassword',
    ]);

    $blockedResponse->assertSessionHasErrors('email');
    $errors = session('errors')->get('email');
    expect(collect($errors)->first())->toContain('tentativas');
});

test('member cannot access admin dashboard', function () {
    $member = Member::create([
        'name' => 'Regular Member',
        'email' => 'regular@member.test',
        'password' => 'SecretPassword123!',
        'is_active' => true,
    ]);

    // Member attempting to access admin dashboard
    $adminDir = config('frnkln.admin_dir', 'dashboard');
    $response = $this->actingAs($member, 'member')->get("/{$adminDir}");
    $response->assertRedirect(); // redirected to login because not authenticated on 'web' guard
});

test('guest accessing /account routes is redirected to member login', function () {
    $this->get('/account')->assertRedirect('/login');
    $this->get('/account/profile')->assertRedirect('/login');
    $this->get('/account/profile/edit')->assertRedirect('/login');
});

test('admin can manage members via admin SmartTable', function () {
    Permission::firstOrCreate(['name' => 'members.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'members.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'members.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'members.delete', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->givePermissionTo(['members.view', 'members.create', 'members.edit', 'members.delete']);

    $member = Member::create([
        'name' => 'Manageable Member',
        'email' => 'manage@member.test',
        'password' => 'SecretPassword123!',
        'is_active' => true,
    ]);

    $adminDir = config('frnkln.admin_dir', 'dashboard');

    // View index
    $indexResponse = $this->actingAs($admin, 'web')->get("/{$adminDir}/members");
    $indexResponse->assertViewIs('members::admin.index');
    $indexResponse->assertViewHas('table');

    // Create member via admin
    $createResponse = $this->actingAs($admin, 'web')->post("/{$adminDir}/members", [
        'name' => 'New Admin Member',
        'email' => 'admincreated@member.test',
        'password' => 'SecurePass123!',
        'password_confirmation' => 'SecurePass123!',
        'phone' => '11999998888',
        'bio' => 'Sample bio text for member',
        'birthday' => '1995-06-15',
        'is_active' => true,
    ]);

    $createResponse->assertRedirect("/{$adminDir}/members");
    $createdMember = Member::where('email', 'admincreated@member.test')->first();
    expect($createdMember)->not->toBeNull();
    expect($createdMember->name)->toBe('New Admin Member');
    expect($createdMember->bio)->toBe('Sample bio text for member');
    expect($createdMember->birthday?->format('Y-m-d'))->toBe('1995-06-15');
    expect($createdMember->is_active)->toBeTrue();

    // Edit member
    $updateResponse = $this->actingAs($admin, 'web')->put("/{$adminDir}/members/{$member->uuid}", [
        'name' => 'Updated Member Name',
        'email' => 'manage@member.test',
        'bio' => 'Updated bio description',
        'birthday' => '1990-01-01',
        'is_active' => false,
    ]);

    $updateResponse->assertRedirect("/{$adminDir}/members");
    $member->refresh();
    expect($member->name)->toBe('Updated Member Name');
    expect($member->bio)->toBe('Updated bio description');
    expect($member->birthday?->format('Y-m-d'))->toBe('1990-01-01');
    expect($member->is_active)->toBeFalse();
});

test('member supports soft deletes and address relations', function () {
    $member = Member::create([
        'name' => 'Soft Delete Member',
        'email' => 'softdelete@member.test',
        'password' => 'Pass123456!',
        'is_active' => true,
    ]);

    $address = $member->addresses()->create([
        'name' => 'Home',
        'phone' => '11999990000',
        'country' => 'Brazil',
        'state' => 'SP',
        'city' => 'São Paulo',
        'address' => 'Av Paulista, 1000',
        'zip_code' => '01310-100',
        'is_default' => true,
    ]);

    expect($member->addresses)->toHaveCount(1);
    expect($address->uuid)->not->toBeNull();
    expect($address->member_id)->toBe($member->id);

    $member->delete();

    expect(Member::find($member->id))->toBeNull();
    expect(Member::withTrashed()->find($member->id))->not->toBeNull();
    expect(Member::withTrashed()->find($member->id)->deleted_at)->not->toBeNull();
});

test('member settings are registered in panel section', function () {
    $admin = User::factory()->create();
    Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $admin->assignRole('Super Admin');

    $this->actingAs($admin, 'web');

    $sections = PanelSection::getSections();
    $systemSection = collect($sections)->firstWhere('id', 'system');

    expect($systemSection)->not->toBeNull();
    $items = collect($systemSection['items']);
    expect($items->firstWhere('id', 'members_settings'))->not->toBeNull();
});

test('editing a member renders the lock banner and saving releases the edit lock', function () {
    Setting::setValue('tables.enable_edit_lock', true);
    Permission::firstOrCreate(['name' => 'members.edit', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->givePermissionTo('members.edit');

    $member = Member::create([
        'name' => 'Locked Member',
        'email' => 'locked@member.test',
        'password' => 'SecretPassword123!',
        'is_active' => true,
    ]);

    $adminDir = config('frnkln.admin_dir', 'dashboard');
    $manager = app(EditLockManager::class);

    $this->actingAs($admin, 'web')->get("/{$adminDir}/members/{$member->uuid}/edit")->assertOk();
    expect($manager->check('members', $member->uuid, $admin))->not->toBeNull();

    $this->actingAs($admin, 'web')->put("/{$adminDir}/members/{$member->uuid}", [
        'name' => 'Locked Member',
        'email' => 'locked@member.test',
        'is_active' => true,
    ])->assertRedirect("/{$adminDir}/members");

    expect($manager->check('members', $member->uuid, $admin))->toBeNull();
});
