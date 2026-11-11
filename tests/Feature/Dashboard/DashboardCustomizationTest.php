<?php

use App\Models\Setting;
use App\Models\User;
use Frnkln\Plugins\PluginManager;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    app(PluginManager::class)->enable('slider');

    Permission::firstOrCreate(['name' => 'settings.dashboard_customize', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'settings.general', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'slider.view', 'guard_name' => 'web']);

    $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    $adminRole->syncPermissions(Permission::all());
    Role::firstOrCreate(['name' => 'User', 'guard_name' => 'web']);

    $this->admin = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    $this->admin->assignRole($adminRole);

    $this->regularUser = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    $this->regularUser->assignRole('User');

    $this->customizerUser = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    $this->customizerUser->assignRole('User');
    $this->customizerUser->givePermissionTo('settings.dashboard_customize');
});

test('guests are redirected when attempting to update or reset layout', function () {
    $this->post(route('dashboard.layout.update'), [
        'layout' => [['id' => 'slider-dashboard-card', 'size' => '12', 'visible' => true, 'order' => 10]],
    ])->assertRedirect(route('login'));

    $this->post(route('dashboard.layout.reset'))->assertRedirect(route('login'));
});

test('unauthorized users without dashboard_customize permission get 403 when updating layout', function () {
    $response = $this->actingAs($this->regularUser)->post(route('dashboard.layout.update'), [
        'layout' => [
            ['id' => 'slider-dashboard-card', 'size' => '12', 'visible' => true, 'order' => 10],
        ],
    ]);

    $response->assertForbidden();
});

test('authorized users with settings.dashboard_customize permission can update layout', function () {
    $layoutPayload = [
        ['id' => 'slider-dashboard-card', 'size' => '6', 'visible' => false, 'order' => 20],
    ];

    $response = $this->actingAs($this->customizerUser)->post(route('dashboard.layout.update'), [
        'layout' => $layoutPayload,
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();

    // Verify the layout is stored on the user, not in the global settings table
    $saved = $this->customizerUser->fresh()->dashboard_layout;
    expect($saved)->toBeArray();
    expect(Setting::getValue("dashboard.layout.user_{$this->customizerUser->id}"))->toBeNull();
    expect($saved[0]['id'])->toBe('slider-dashboard-card');
    expect($saved[0]['size'])->toBe('6');
    expect($saved[0]['visible'])->toBeFalse();
});

test('dashboard index props return customized layout and canCustomize flag', function () {
    // Save layout for admin
    $this->actingAs($this->admin)->post(route('dashboard.layout.update'), [
        'layout' => [
            ['id' => 'slider-dashboard-card', 'size' => '8', 'visible' => false, 'order' => 15],
        ],
    ]);

    $response = $this->actingAs($this->admin)->get(route('dashboard'));
    $response->assertOk();

    expect($response->viewData('canCustomize'))->toBeTrue();

    $cards = $response->viewData('pluginCards');
    expect($cards)->toBeArray();

    $sliderCard = collect($cards)->firstWhere('id', 'slider-dashboard-card');
    if ($sliderCard) {
        expect($sliderCard['size'])->toBe('8');
        expect($sliderCard['visible'])->toBeFalse();
        expect($sliderCard['order'])->toBe(15);
    }
});

test('user can reset dashboard layout back to system defaults', function () {
    // Custom user saves layout first
    $this->actingAs($this->customizerUser)->post(route('dashboard.layout.update'), [
        'layout' => [
            ['id' => 'slider-dashboard-card', 'size' => '4', 'visible' => false, 'order' => 99],
        ],
    ]);

    expect($this->customizerUser->fresh()->dashboard_layout)->not->toBeNull();

    // Now reset
    $response = $this->actingAs($this->customizerUser)->post(route('dashboard.layout.reset'));
    $response->assertRedirect();
    $response->assertSessionHasNoErrors();

    expect($this->customizerUser->fresh()->dashboard_layout)->toBeNull();
});

test('layout update validates payload strictly', function () {
    // Invalid size
    $response = $this->actingAs($this->admin)->post(route('dashboard.layout.update'), [
        'layout' => [
            ['id' => 'slider-dashboard-card', 'size' => '99', 'visible' => true, 'order' => 10],
        ],
    ]);
    $response->assertSessionHasErrors('layout.0.size');

    // Missing id
    $response = $this->actingAs($this->admin)->post(route('dashboard.layout.update'), [
        'layout' => [
            ['size' => '12', 'visible' => true, 'order' => 10],
        ],
    ]);
    $response->assertSessionHasErrors('layout.0.id');

    // Invalid internal_cards order
    $response = $this->actingAs($this->admin)->post(route('dashboard.layout.update'), [
        'layout' => [
            [
                'id' => 'slider-dashboard-card',
                'size' => '12',
                'visible' => true,
                'order' => 10,
                'internal_cards' => [
                    ['id' => 'sliders_stats', 'visible' => true, 'order' => 'not-an-int'],
                ],
            ],
        ],
    ]);
    $response->assertSessionHasErrors('layout.0.internal_cards.0.order');
});

test('authorized users can save and retrieve customized internal_cards layout', function () {
    $this->customizerUser->givePermissionTo('slider.view');

    $layoutPayload = [
        [
            'id' => 'slider-dashboard-card',
            'size' => '12',
            'visible' => true,
            'order' => 10,
            'internal_cards' => [
                ['id' => 'total_slides', 'visible' => true, 'order' => 10],
                ['id' => 'registered_sliders', 'visible' => false, 'order' => 20],
                ['id' => 'banner_status', 'visible' => true, 'order' => 30],
            ],
        ],
    ];

    $response = $this->actingAs($this->customizerUser)->post(route('dashboard.layout.update'), [
        'layout' => $layoutPayload,
    ]);

    $response->assertRedirect();
    $response->assertSessionHasNoErrors();

    // Verify the stored layout
    $saved = $this->customizerUser->fresh()->dashboard_layout;
    expect($saved)->not->toBeNull();
    expect($saved[0]['internal_cards'])->toBeArray();
    expect($saved[0]['internal_cards'][0]['id'])->toBe('total_slides');
    expect($saved[0]['internal_cards'][1]['visible'])->toBeFalse();

    // Verify index returns merged & ordered internal cards
    $indexResponse = $this->actingAs($this->customizerUser)->get(route('dashboard'));
    $indexResponse->assertOk();

    $cards = $indexResponse->viewData('pluginCards');
    $sliderCard = collect($cards)->firstWhere('id', 'slider-dashboard-card');

    expect($sliderCard)->not->toBeNull();
    expect($sliderCard['internal_cards'])->toBeArray();

    // total_slides should be first
    expect($sliderCard['internal_cards'][0]['id'])->toBe('total_slides');
    expect($sliderCard['internal_cards'][0]['visible'])->toBeTrue();

    // registered_sliders should be second and invisible
    expect($sliderCard['internal_cards'][1]['id'])->toBe('registered_sliders');
    expect($sliderCard['internal_cards'][1]['visible'])->toBeFalse();

    // banner_status should be third
    expect($sliderCard['internal_cards'][2]['id'])->toBe('banner_status');
    expect($sliderCard['internal_cards'][2]['visible'])->toBeTrue();
});

test('customizer dialog shows translated card and section titles with width options', function () {
    $html = $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()->getContent();

    // @js() encodes quotes as " inside the x-data attribute.
    $quote = chr(92).'u0022';
    $encodedTitle = fn (string $key): string => $quote.'title'.$quote.':'.$quote.__($key).$quote;

    expect($html)
        ->toContain($encodedTitle('slider::slider.dashboard.registered_sliders'))
        ->toContain($encodedTitle('slider::slider.dashboard.banner_status'))
        ->not->toContain('slider::slider.dashboard.registered_sliders')
        ->toContain('drag-handle-main')
        ->toContain('x-model="card.visible"')
        ->toContain(__('dashboard.customizer.layout_preview'))
        ->toContain(__('dashboard.customizer.sections'))
        ->not->toContain('12 col')
        ->toContain('x-show="isExpanded(card.id)" x-collapse')
        ->toContain($quote.'preview'.$quote.':'.$quote.'stat'.$quote)
        ->toContain("internal.preview === 'chart'");
});

test('internal cards keep their saved width and order and render with it', function () {
    $this->customizerUser->givePermissionTo('slider.view');

    $this->actingAs($this->customizerUser)->post(route('dashboard.layout.update'), [
        'layout' => [[
            'id' => 'slider-dashboard-card',
            'size' => '12',
            'visible' => true,
            'order' => 10,
            'internal_cards' => [
                ['id' => 'banner_status', 'visible' => true, 'size' => '12', 'order' => 0],
                ['id' => 'total_slides', 'visible' => true, 'size' => '6', 'order' => 1],
                ['id' => 'registered_sliders', 'visible' => true, 'order' => 2],
            ],
        ]],
    ])->assertSessionHasNoErrors();

    $saved = $this->customizerUser->fresh()->dashboard_layout;
    expect(array_column($saved[0]['internal_cards'], 'size'))->toBe(['12', '6', '12']);

    $response = $this->actingAs($this->customizerUser)->get(route('dashboard'))->assertOk();
    $internals = collect($response->viewData('pluginCards'))->firstWhere('id', 'slider-dashboard-card')['internal_cards'];

    expect(array_column($internals, 'id'))->toBe(['banner_status', 'total_slides', 'registered_sliders'])
        ->and(array_column($internals, 'size'))->toBe(['12', '6', '12']);

    $html = $response->getContent();
    $bannerPosition = strpos($html, __('slider::views.dashboard_cards.module_status'));
    $slidesPosition = strpos($html, __('slider::views.dashboard_cards.total_slides'));

    expect($bannerPosition)->toBeLessThan($slidesPosition)
        ->and($html)->toContain('col-span-12 sm:col-span-6');
});

test('internal cards fall back to the provider width and reject invalid widths', function () {
    $this->customizerUser->givePermissionTo('slider.view');

    $internals = collect($this->actingAs($this->customizerUser)->get(route('dashboard'))->viewData('pluginCards'))
        ->firstWhere('id', 'slider-dashboard-card')['internal_cards'];
    expect(array_column($internals, 'size'))->toBe(['4', '4', '4']);

    $this->actingAs($this->customizerUser)->post(route('dashboard.layout.update'), [
        'layout' => [[
            'id' => 'slider-dashboard-card', 'size' => '12', 'visible' => true, 'order' => 10,
            'internal_cards' => [['id' => 'total_slides', 'visible' => true, 'size' => '5', 'order' => 0]],
        ]],
    ])->assertSessionHasErrors('layout.0.internal_cards.0.size');
});

test('migration moves legacy per-user layouts out of the settings table', function () {
    DB::table('settings')->insert([
        'key' => "dashboard.layout.user_{$this->customizerUser->id}",
        'value' => json_encode([['id' => 'slider-dashboard-card', 'size' => '6', 'visible' => true, 'order' => 10]]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $migration = require database_path('migrations/2026_11_11_115948_move_dashboard_layouts_to_users_table.php');
    $migration->up();

    expect($this->customizerUser->fresh()->dashboard_layout[0]['size'])->toBe('6')
        ->and(DB::table('settings')->where('key', 'like', 'dashboard.layout.user_%')->count())->toBe(0);
});
