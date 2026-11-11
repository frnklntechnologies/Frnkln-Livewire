<?php

use App\Models\Setting;
use App\Models\User;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'settings.google_analytics', 'guard_name' => 'web']);

    $this->user = User::factory()->create();
    $this->user->givePermissionTo('settings.google_analytics');
});

test('analytics dashboard renders with valid date range', function () {
    $this->actingAs($this->user)
        ->get(route('analytics.index', ['start_date' => '2026-01-01', 'end_date' => '2026-01-31']))
        ->assertOk();
});

test('analytics dashboard rejects malformed dates instead of crashing', function () {
    Setting::updateOrCreate(['key' => 'google_analytics.enabled'], ['value' => '1']);
    Setting::updateOrCreate(['key' => 'google_analytics.ga4_property_id'], ['value' => '123']);
    Setting::updateOrCreate(['key' => 'google_analytics.service_account_credentials'], ['value' => '{}']);

    $this->actingAs($this->user)
        ->get(route('analytics.index', ['end_date' => 'not-a-date']))
        ->assertRedirect()
        ->assertSessionHasErrors('end_date');

    $this->actingAs($this->user)
        ->get(route('analytics.index', ['start_date' => ['x']]))
        ->assertSessionHasErrors('start_date');
});
