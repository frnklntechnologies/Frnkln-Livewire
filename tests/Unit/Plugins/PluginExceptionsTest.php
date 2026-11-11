<?php

use Frnkln\Plugins\Exceptions\PluginCoreVersionMismatchException;
use Frnkln\Plugins\Exceptions\PluginDependencyException;
use Frnkln\Plugins\Exceptions\PluginDisabledException;
use Frnkln\Plugins\Exceptions\PluginHasDependentsException;
use Frnkln\Plugins\Exceptions\PluginNotFoundException;
use Frnkln\Plugins\Http\Middleware\EnsurePluginEnabled;
use Frnkln\Plugins\PluginManager;
use Illuminate\Http\Request;

test('PluginNotFoundException is thrown on enableOrFail for missing plugin', function () {
    $pluginManager = app(PluginManager::class);

    expect(fn () => $pluginManager->enableOrFail('totally-non-existent-plugin-xyz'))
        ->toThrow(PluginNotFoundException::class, 'Plugin [totally-non-existent-plugin-xyz] not found.');
});

test('PluginNotFoundException is thrown on disableOrFail for missing plugin', function () {
    $pluginManager = app(PluginManager::class);

    expect(fn () => $pluginManager->disableOrFail('totally-non-existent-plugin-xyz'))
        ->toThrow(PluginNotFoundException::class, 'Plugin [totally-non-existent-plugin-xyz] not found.');
});

test('PluginNotFoundException is thrown on deleteOrFail for missing plugin', function () {
    $pluginManager = app(PluginManager::class);

    expect(fn () => $pluginManager->deleteOrFail('totally-non-existent-plugin-xyz'))
        ->toThrow(PluginNotFoundException::class, 'Plugin [totally-non-existent-plugin-xyz] not found.');
});

test('EnsurePluginEnabled middleware throws PluginDisabledException with 404 status', function () {
    $pluginManager = app(PluginManager::class);
    $middleware = new EnsurePluginEnabled($pluginManager);
    $request = Request::create('/test');

    try {
        $middleware->handle($request, fn () => response('ok'), 'non-existent-plugin');
        test()->fail('Expected PluginDisabledException was not thrown.');
    } catch (PluginDisabledException $e) {
        expect($e->getPluginId())->toBe('non-existent-plugin')
            ->and($e->getStatusCode())->toBe(404);
    }
});

test('specialized plugin exceptions retain their metadata', function () {
    $depEx = new PluginDependencyException('blog', 'categories');
    expect($depEx->getPluginId())->toBe('blog')
        ->and($depEx->getDependencyId())->toBe('categories')
        ->and($depEx->getMessage())->toContain('Plugin [blog] requires missing dependency [categories].');

    $depsEx = new PluginHasDependentsException('categories', ['blog', 'products'], 'disabled');
    expect($depsEx->getPluginId())->toBe('categories')
        ->and($depsEx->getDependents())->toBe(['blog', 'products'])
        ->and($depsEx->getMessage())->toContain('cannot be disabled because the following enabled plugins depend on it: blog, products');

    $coreVerEx = new PluginCoreVersionMismatchException('members', '2.0.0');
    expect($coreVerEx->getPluginId())->toBe('members')
        ->and($coreVerEx->getRequiredVersion())->toBe('2.0.0')
        ->and($coreVerEx->getMessage())->toContain('requires core version >= 2.0.0');
});
