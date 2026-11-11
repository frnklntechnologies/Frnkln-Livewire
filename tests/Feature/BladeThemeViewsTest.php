<?php

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ViewErrorBag;

beforeEach(function () {
    $user = new User([
        'id' => 1,
        'name' => 'Admin Test',
        'email' => 'admin@test.com',
        'is_active' => true,
    ]);
    $this->actingAs($user);
    Gate::before(fn () => true);
    view()->share('errors', new ViewErrorBag);
});

test('the active theme renders a plain page with its title and sanitized content', function () {
    $html = Blade::render('@include("website::page", ["page" => $page, "menuItems" => [], "footerMenuItems" => [], "theme" => ["site_title" => "Consora"]])', [
        'page' => [
            'title' => 'Termos de Uso',
            'description' => 'Condições de uso da plataforma.',
            'content' => '<p>Estes são os termos oficiais de uso da plataforma.</p>',
            'template' => 'default',
            'use_builder' => false,
        ],
    ]);

    expect($html)
        ->toContain('Termos de Uso')
        ->toContain('Estes são os termos oficiais de uso da plataforma.')
        ->toContain('consora-content');
});

test('public homepage route serves blade content directly', function () {
    auth()->logout();

    $this->get('/')->assertOk()->assertSee('Orientação estratégica para');
});
