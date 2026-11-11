<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('sidebar menu items are compact and open their submenus without animation', function () {
    $this->actingAs(User::factory()->create());

    $html = $this->get(route('dashboard'))->assertOk()->getContent();
    $sidebar = substr($html, (int) strpos($html, 'data-slot="sidebar-menu"'));

    expect($sidebar)->toContain('px-2 py-1.5 text-left text-sm')
        ->not->toContain('border-transparent p-2 text-left');

    $sidebarSource = file_get_contents(resource_path('dashboard/views/components/app-sidebar.blade.php'));
    expect($sidebarSource)->not->toContain('x-collapse')
        ->not->toContain('transition-transform duration-200');
});
