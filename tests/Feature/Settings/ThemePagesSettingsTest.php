<?php

use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'settings.theme', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'settings.general', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'pages.delete', 'guard_name' => 'web']);

    $this->admin = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    $this->admin->assignRole('Admin');
    $this->admin->givePermissionTo([
        'settings.theme',
        'settings.general',
        'pages.view',
        'pages.create',
        'pages.edit',
        'pages.delete',
    ]);
});

test('theme settings edit provides pages list and current homepage id', function () {
    $homePage = Page::create([
        'title' => 'Home Page',
        'slug' => null,
        'template' => 'default',
        'status' => 'published',
    ]);

    $aboutPage = Page::create([
        'title' => 'About Us',
        'slug' => 'about-us',
        'template' => 'default',
        'status' => 'published',
    ]);

    $response = $this->actingAs($this->admin)->get(route('settings.theme'));
    $response->assertOk();
    $response->assertViewIs('dashboard::pages.settings.theme');

    expect($response->viewData('settings'))->toHaveKey('homepage_id');
    expect($response->viewData('settings')['homepage_id'])->toBe((string) $homePage->id);

    $pageIds = collect($response->viewData('pages'))->pluck('id')->all();
    expect($pageIds)->toContain($homePage->id, $aboutPage->id);
});

test('selecting a new homepage in theme settings sets new page slug to null and gives old homepage a slug', function () {
    $initialHome = Page::create([
        'title' => 'Initial Home',
        'slug' => null,
        'template' => 'default',
        'status' => 'published',
    ]);

    $servicesPage = Page::create([
        'title' => 'Our Services',
        'slug' => 'our-services',
        'template' => 'default',
        'status' => 'published',
    ]);

    $response = $this->actingAs($this->admin)->put(route('settings.theme.update'), [
        'homepage_id' => $servicesPage->id,
        'seo_index' => true,
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();
    $response->assertSessionHas('success');

    $initialHome->refresh();
    $servicesPage->refresh();

    expect($servicesPage->slug)->toBeNull();
    expect($servicesPage->isHomepage())->toBeTrue();

    expect($initialHome->slug)->not->toBeNull();
    expect($initialHome->slug)->toBe('initial-home');
    expect($initialHome->isHomepage())->toBeFalse();

    expect(Setting::getValue('theme.homepage_id'))->toBe((string) $servicesPage->id);
});

test('homepage slug cannot be changed via page update endpoint', function () {
    $homePage = Page::create([
        'title' => 'Home Page',
        'slug' => null,
        'template' => 'default',
        'status' => 'published',
    ]);

    $response = $this->actingAs($this->admin)->put(route('pages.update', $homePage), [
        'title' => 'Updated Home Page Title',
        'slug' => 'attempted-slug-change',
        'template' => 'default',
        'status' => 'published',
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();

    $homePage->refresh();
    expect($homePage->title)->toBe('Updated Home Page Title');
    expect($homePage->slug)->toBeNull();
    expect($homePage->isHomepage())->toBeTrue();
});

test('homepage cannot be deleted or bulk deleted', function () {
    $homePage = Page::create([
        'title' => 'Main Home',
        'slug' => null,
        'template' => 'default',
        'status' => 'published',
    ]);

    $otherPage = Page::create([
        'title' => 'Contact',
        'slug' => 'contact',
        'template' => 'default',
        'status' => 'published',
    ]);

    // Single destroy
    $response = $this->actingAs($this->admin)->delete(route('pages.destroy', $homePage));
    $response->assertRedirect();
    $response->assertSessionHas('error');
    expect(Page::find($homePage->id))->not->toBeNull();

    // Bulk delete only homepage
    $response = $this->actingAs($this->admin)->post(route('pages.bulk-delete'), [
        'ids' => [$homePage->id],
    ]);
    $response->assertRedirect();
    $response->assertSessionHas('error');
    expect(Page::find($homePage->id))->not->toBeNull();

    // Bulk delete both - only otherPage should be deleted
    $response = $this->actingAs($this->admin)->post(route('pages.bulk-delete'), [
        'ids' => [$homePage->id, $otherPage->id],
    ]);
    $response->assertRedirect();
    $response->assertSessionHas('success');

    expect(Page::find($homePage->id))->not->toBeNull();
    expect(Page::find($otherPage->id))->toBeNull();
});

test('page edit endpoint passes is_homepage flag correctly', function () {
    $homePage = Page::create([
        'title' => 'Home Page',
        'slug' => null,
        'template' => 'default',
        'status' => 'published',
    ]);

    $otherPage = Page::create([
        'title' => 'About',
        'slug' => 'about',
        'template' => 'default',
        'status' => 'published',
    ]);

    $responseHome = $this->actingAs($this->admin)->get(route('pages.edit', $homePage));
    $responseHome->assertOk();
    expect($responseHome->viewData('page')['is_homepage'])->toBeTrue();

    $responseOther = $this->actingAs($this->admin)->get(route('pages.edit', $otherPage));
    $responseOther->assertOk();
    expect($responseOther->viewData('page')['is_homepage'])->toBeFalse();
});

test('the public controller loads the selected homepage with null slug', function () {
    $customHome = Page::create([
        'title' => 'Termos de uso',
        'slug' => null,
        'template' => 'default',
        'status' => 'published',
        'content' => null,
    ]);

    Setting::setValue('theme.homepage_id', (string) $customHome->id);

    $response = $this->get('/');
    $response->assertOk();
    $response->assertViewIs('theme::page');

    $page = $response->viewData('page');
    expect($page)->not->toBeNull();
    expect($page['title'])->toBe('Termos de uso');
});

test('the public controller loads the default landing page when home page is seeded initial page', function () {
    $seededHome = Page::create([
        'title' => 'Página Inicial',
        'slug' => null,
        'template' => 'default',
        'status' => 'published',
        'content' => null,
    ]);

    Setting::setValue('theme.homepage_id', (string) $seededHome->id);

    $response = $this->get('/');
    $response->assertOk();
    $response->assertViewIs('theme::index');
});

test('the public controller loads a published slug page and compiles shortcodes', function () {
    $blogPage = Page::create([
        'title' => 'Blog Page',
        'slug' => 'blog',
        'template' => 'default',
        'status' => 'published',
        'content' => '<p>Current year is [year].</p>',
    ]);

    $response = $this->get('/blog');
    $response->assertOk();
    $response->assertViewIs('theme::page');

    $page = $response->viewData('page');
    expect($page)->not->toBeNull();
    expect($page['title'])->toBe('Blog Page');
    expect($page['content'])->toContain(date('Y'));
});

test('pages bulk update works with integer ids without postgresql uuid cast errors', function () {
    $page1 = Page::create([
        'title' => 'Page 1',
        'slug' => 'page-1',
        'template' => 'default',
        'status' => 'draft',
    ]);

    $page2 = Page::create([
        'title' => 'Page 2',
        'slug' => 'page-2',
        'template' => 'default',
        'status' => 'draft',
    ]);

    $response = $this->actingAs($this->admin)->post(route('pages.bulk-update'), [
        'ids' => [$page1->id, $page2->id],
        'field' => 'status',
        'value' => 'published',
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();
    $response->assertSessionHas('success');

    expect($page1->refresh()->status)->toBe('published');
    expect($page2->refresh()->status)->toBe('published');
});
