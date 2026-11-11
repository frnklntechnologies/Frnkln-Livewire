<?php

use App\Models\Setting;
use App\Models\User;
use App\Services\DashboardNavigationService;
use Frnkln\Support\Helpers;
use Illuminate\Support\Facades\DB;

it('loads the full settings map once per request', function () {
    Setting::clearRuntimeCache();
    Setting::setValue('perf.sample', 'a');
    Setting::clearRuntimeCache();

    DB::enableQueryLog();
    Setting::getAllSettingsMap();
    $afterFirstCall = count(DB::getQueryLog());

    Setting::getAllSettingsMap();
    Setting::getAllSettingsMap();
    $afterRepeatedCalls = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($afterRepeatedCalls)->toBe($afterFirstCall);
});

it('refreshes the memoized settings map after a save', function () {
    Setting::clearRuntimeCache();
    Setting::setValue('perf.value', 'first');
    expect(Setting::getAllSettingsMap()['perf.value'])->toBe('first');

    Setting::setValue('perf.value', 'second');
    expect(Setting::getAllSettingsMap()['perf.value'])->toBe('second');
});

it('resolves the navigation service as a singleton and memoizes the result', function () {
    $user = User::factory()->create();

    $service = app(DashboardNavigationService::class);

    expect(app(DashboardNavigationService::class))->toBe($service);

    $first = $service->buildNavigation($user, [], 'admin');
    $second = $service->buildNavigation($user, [], 'admin');

    expect($second)->toBe($first);
});

it('renders the dashboard within a bounded number of queries', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))->assertOk();

    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get(route('dashboard'))->assertOk();
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($queries)->toBeLessThanOrEqual(15);
});

it('does not embed the media picker or ui blocks markup in the page', function () {
    $this->actingAs(User::factory()->create());

    $html = $this->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->toContain('open-media-picker')
        ->and($html)->toContain(str_replace('/', '\/', route('dashboard.partials', 'media-picker', false)))
        ->and($html)->not->toContain('id="global-media-picker"');
});

it('serves lazy partials to authenticated users only', function (string $partial) {
    $this->get(route('dashboard.partials', $partial))->assertRedirect();

    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard.partials', $partial))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8');
})->with(['media-picker']);

it('rejects unknown partials', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/'.Helpers::adminPrefix().'/_partials/unknown')->assertNotFound();
});

it('never caches sensitive settings in decrypted form', function () {
    Setting::clearRuntimeCache();
    Setting::setValue('mail.smtp_password', 'super-secret-value');
    Setting::clearRuntimeCache();

    expect(Setting::getAllSettingsMap()['mail.smtp_password'])->toBe('super-secret-value');

    $cached = Cache::get(Setting::ALL_MAP_CACHE_KEY);

    expect($cached['mail.smtp_password'])->not->toBe('super-secret-value')
        ->and(Setting::getValue('mail.smtp_password'))->toBe('super-secret-value');
});

it('loads command palette items lazily from the navigation endpoint', function () {
    $this->get(route('dashboard.navigation'))->assertRedirect();

    $this->actingAs(User::factory()->create());

    $html = $this->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->not->toContain('"href":"\/'.Helpers::adminPrefix().'\/analytics"');

    $this->get(route('dashboard.navigation'))
        ->assertOk()
        ->assertJsonStructure([['title', 'href']]);
});
