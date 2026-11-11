<?php

use App\Models\Setting;
use App\Models\User;
use Spatie\Permission\Models\Permission;

test('general settings update configures app timezone and date default timezone', function () {
    $user = User::factory()->create();
    Permission::findOrCreate('settings.general');
    $user->givePermissionTo('settings.general');

    $response = $this
        ->actingAs($user)
        ->put(route('settings.general.update'), [
            'admin_title' => 'Test Admin',
            'timezone' => 'America/Sao_Paulo',
            'default_locale' => 'pt_BR',
            'enable_locale_selector' => true,
            'layout_style' => 'sidebar',
            'error_reporting' => false,
            'enable_idle_timeout' => false,
            'idle_timeout_minutes' => 15,
        ]);

    $response->assertSessionHasNoErrors();
    $response->assertRedirect();

    expect(Setting::getValue('general.timezone'))->toBe('America/Sao_Paulo');
    expect(config('app.timezone'))->toBe('America/Sao_Paulo');
    expect(date_default_timezone_get())->toBe('America/Sao_Paulo');
});
