<?php

use App\Models\User;
use Frnkln\Core\Frnkln;
use Illuminate\Support\Facades\Blade;

test('frnkln helper returns default or configured version', function () {
    expect(Frnkln::name())->toBe('Frnkln CMS');
    expect(Frnkln::version())->toBe('1.0.0');

    config(['frnkln.version' => '2.5.1']);
    expect(Frnkln::version())->toBe('2.5.1');
});

test('frnkln generator respects version exposition settings', function () {
    config([
        'frnkln.fingerprints.enabled' => true,
        'frnkln.fingerprints.expose_version' => true,
        'frnkln.version' => '1.0.0',
    ]);

    expect(Frnkln::generator())->toBe('Frnkln CMS 1.0.0');

    config(['frnkln.fingerprints.expose_version' => false]);
    expect(Frnkln::generator())->toBe('Frnkln CMS');

    config(['frnkln.fingerprints.enabled' => false]);
    expect(Frnkln::generator())->toBe('');
});

test('frnklnHead blade directive outputs meta generator and window object', function () {
    config([
        'frnkln.fingerprints.enabled' => true,
        'frnkln.fingerprints.expose_version' => true,
        'frnkln.version' => '1.0.0',
    ]);

    $rendered = Blade::render('@frnklnHead');

    expect($rendered)
        ->toContain('<meta name="generator" content="Frnkln CMS 1.0.0">')
        ->toContain('window.Frnkln = { version: "1.0.0" };');
});

test('frnklnHead blade directive produces no output when fingerprints are disabled', function () {
    config(['frnkln.fingerprints.enabled' => false]);

    $rendered = Blade::render('@frnklnHead');

    expect(trim($rendered))->toBe('');
});

test('public and dashboard pages contain frnkln fingerprints', function () {
    config([
        'frnkln.fingerprints.enabled' => true,
        'frnkln.fingerprints.expose_version' => true,
        'frnkln.version' => '1.0.0',
    ]);

    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));
    $response->assertOk();
    $response->assertSee('<meta name="generator" content="Frnkln CMS 1.0.0">', false);
    $response->assertSee('window.Frnkln = { version: "1.0.0" };', false);
});

test('frnklnHead blade directive hides the version when version exposition is disabled', function () {
    config([
        'frnkln.fingerprints.enabled' => true,
        'frnkln.fingerprints.expose_version' => false,
        'frnkln.version' => '1.0.0',
    ]);

    $rendered = Blade::render('@frnklnHead');

    expect($rendered)
        ->toContain('<meta name="generator" content="Frnkln CMS">')
        ->not->toContain('1.0.0')
        ->not->toContain('window.Frnkln');
});
