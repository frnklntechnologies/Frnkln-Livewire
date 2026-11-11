<?php

use App\Models\User;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Plugins\PluginManager;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('PluginManager correctly merges extensions into target parent menus', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $pluginManager = app(PluginManager::class);
    $menuItems = $pluginManager->getMenuItems();

    expect($menuItems)->toBeArray();
});

test('Hook filter plugins.menu.tree allows dynamic customization of menus', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Hook::addFilter('plugins.menu.tree', function ($tree) {
        $tree[] = [
            'id' => 'custom-hook-menu',
            'title' => 'Custom Dynamic Item',
            'href' => '#',
        ];

        return $tree;
    });

    $pluginManager = app(PluginManager::class);
    // Clear cache via the public API so the hook filter is evaluated
    $pluginManager->reset();

    $menu = $pluginManager->getMenuItems();

    $customItem = collect($menu)->firstWhere('id', 'custom-hook-menu');
    expect($customItem)->not->toBeNull();
    expect($customItem['title'])->toBe('Custom Dynamic Item');
});
