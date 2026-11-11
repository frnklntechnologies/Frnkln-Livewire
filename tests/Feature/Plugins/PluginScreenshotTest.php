<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $this->admin = User::factory()->create();
    $this->admin->assignRole($role);
    $this->screenshot = resource_path('plugins/faq/screenshot.png');
});

afterEach(function () {
    if (is_file($this->screenshot)) {
        unlink($this->screenshot);
    }
});

test('plugin screenshot is served from inside the plugin directory', function () {
    file_put_contents($this->screenshot, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));

    $this->actingAs($this->admin)
        ->get(route('plugins.screenshot', 'faq'))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');
});

test('plugin screenshot returns 404 when missing or plugin is unknown', function () {
    $this->actingAs($this->admin)->get(route('plugins.screenshot', 'faq'))->assertNotFound();
    $this->actingAs($this->admin)->get(route('plugins.screenshot', 'does-not-exist'))->assertNotFound();
});
