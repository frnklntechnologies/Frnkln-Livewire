<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'settings.custom_code', 'guard_name' => 'web']);
    $this->user = User::factory()->create();
    $this->user->givePermissionTo('settings.custom_code');
});

test('robots.txt page shows the upload option', function () {
    $this->actingAs($this->user)
        ->get(route('settings.robots-txt'))
        ->assertOk()
        ->assertSee('name="robots_file"', false)
        ->assertSee(route('settings.robots-txt.upload'), false);
});

test('uploading a robots.txt file replaces the stored content', function () {
    $file = UploadedFile::fake()->createWithContent('robots.txt', "\xEF\xBB\xBFUser-agent: *\r\nDisallow: /admin\r\n\r\nSitemap: https://example.com/sitemap.xml\r\n");

    $this->actingAs($this->user)
        ->from(route('settings.robots-txt'))
        ->post(route('settings.robots-txt.upload'), ['robots_file' => $file])
        ->assertRedirect(route('settings.robots-txt'))
        ->assertSessionHasNoErrors();

    expect(Setting::getValue('robots_txt'))
        ->toBe("User-agent: *\nDisallow: /admin\n\nSitemap: https://example.com/sitemap.xml");

    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin');
});

test('upload rejects non-text files and invalid encodings', function () {
    $this->actingAs($this->user)
        ->post(route('settings.robots-txt.upload'), ['robots_file' => UploadedFile::fake()->image('robots.png')])
        ->assertSessionHasErrors('robots_file');

    $this->actingAs($this->user)
        ->post(route('settings.robots-txt.upload'), ['robots_file' => UploadedFile::fake()->createWithContent('robots.txt', "User-agent: *\n\xC3\x28")])
        ->assertSessionHasErrors('robots_file');

    expect(Setting::getValue('robots_txt'))->toBeNull();
});

test('upload requires the custom code permission', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('settings.robots-txt.upload'), ['robots_file' => UploadedFile::fake()->createWithContent('robots.txt', 'User-agent: *')])
        ->assertForbidden();
});
