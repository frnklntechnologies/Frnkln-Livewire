<?php

use Frnkln\Themes\Services\ThemeAssetManager;
use Frnkln\Themes\Services\ThemeLifecycleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('ThemeAssetManager detects screenshots and handles missing files gracefully', function () {
    $assetManager = app(ThemeAssetManager::class);

    expect($assetManager->hasScreenshot('non-existent-theme'))->toBeFalse();
    expect($assetManager->getScreenshotPath('non-existent-theme'))->toBeNull();
    expect($assetManager->getScreenshotPath('invalid/traversal'))->toBeNull();
});

test('ThemeLifecycleManager rejects invalid theme IDs or non-existent themes', function () {
    $lifecycleManager = app(ThemeLifecycleManager::class);

    $themes = [];

    expect($lifecycleManager->activate('../traversal', $themes))->toBeFalse();
    expect($lifecycleManager->getLastError())->toBe('Invalid theme identifier.');

    expect($lifecycleManager->activate('missing-theme', $themes))->toBeFalse();
    expect($lifecycleManager->getLastError())->toBe('Theme [missing-theme] not found.');

    config(['frnkln.themes.default' => 'base-theme']);
    expect($lifecycleManager->delete('base-theme', ['base-theme' => []], 'active-theme'))->toBeFalse();
    expect($lifecycleManager->getLastError())->toBe('The default theme cannot be deleted.');

    expect($lifecycleManager->delete('active-theme', ['active-theme' => []], 'active-theme'))->toBeFalse();
    expect($lifecycleManager->getLastError())->toBe('The currently active theme cannot be deleted.');

    // The configured default theme is the fallback when the active one is missing, so it is never deletable.
    $defaultTheme = config('frnkln.themes.default');
    expect($lifecycleManager->delete($defaultTheme, [$defaultTheme => []], 'some-other-theme'))->toBeFalse()
        ->and($lifecycleManager->getLastError())->toBe('The default theme cannot be deleted.');
});
