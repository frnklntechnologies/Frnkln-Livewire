<?php

use App\Models\Setting;
use App\Services\TranslationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

uses(RefreshDatabase::class);

beforeEach(function () {
    Session::flush();
    Setting::clearRuntimeCache();
});

test('resolveLocale resolves from session if set', function () {
    Session::put('locale', 'en');

    $service = app(TranslationService::class);
    expect($service->resolveLocale())->toBe('en');
    expect(app()->getLocale())->toBe('en');
});

test('resolveLocale resolves from general.default_locale setting if session is unset', function () {
    Session::forget('locale');
    Setting::setValue('general.default_locale', 'es');

    $service = app(TranslationService::class);
    expect($service->resolveLocale())->toBe('es');
    expect(app()->getLocale())->toBe('es');
});

test('resolveLocale falls back to app locale if session and setting are unset', function () {
    Session::forget('locale');
    Setting::query()->where('key', 'general.default_locale')->delete();
    app()->setLocale('pt_BR');

    $service = app(TranslationService::class);
    expect($service->resolveLocale())->toBe('pt_BR');
});

test('getTranslations loads translation files into structured array', function () {
    $service = app(TranslationService::class);
    $translations = $service->getTranslations('pt_BR');

    expect($translations)->toBeArray();
    expect($translations)->not->toBeEmpty();
});

test('clearCache purges cached translation entries and runtime state', function () {
    $service = app(TranslationService::class);
    $service->getTranslations('pt_BR');

    expect(Cache::has('translations.dashboard.pt_BR'))->toBeTrue();

    $service->clearCache();

    expect(Cache::has('translations.dashboard.pt_BR'))->toBeFalse();
});

test('TranslationService resolves locale and translations cleanly', function () {
    Session::put('locale', 'en');

    $service = app(TranslationService::class);
    expect($service->resolveLocale())->toBe('en');

    $translations = $service->getTranslations('en');
    expect($translations)->toBeArray();

    $service->clearCache();
    expect(Cache::has('translations.dashboard.en'))->toBeFalse();
});
