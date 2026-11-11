<?php

use App\Models\Setting;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'settings.custom_code', 'guard_name' => 'web']);
});

test('saving custom css strips style breakout tags and expression vectors', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('settings.custom_code');

    $maliciousCss = "</style><script>alert('xss')</script>body { background: expression(alert(1)); color: red; }";

    $response = $this->actingAs($admin)->put(route('settings.custom-css.update'), [
        'value' => $maliciousCss,
    ]);

    $response->assertRedirect();

    $saved = Setting::getValue('custom_css');
    expect($saved)->not->toContain('</style>')
        ->not->toContain('<script>')
        ->not->toContain('</script>')
        ->not->toContain('expression(')
        ->toContain('color: red;');
});

test('saving custom html strips dangerous inline event handlers and object tags', function () {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $admin->givePermissionTo('settings.custom_code');

    $maliciousHtml = '<img src=x onerror=alert(1)><svg/onload=alert(3)><a href="javascript:alert(2)">Link</a><object data="evil.swf"></object><p>Safe content</p>';

    $response = $this->actingAs($admin)->put(route('settings.custom-html.update'), [
        'value' => $maliciousHtml,
    ]);

    $response->assertRedirect();

    $saved = Setting::getValue('custom_html');
    expect($saved)->not->toContain('onerror=')
        ->not->toContain('onload=')
        ->not->toContain('javascript:')
        ->not->toContain('<object')
        ->toContain('Safe content');
});
