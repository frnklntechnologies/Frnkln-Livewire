<?php

use App\Models\Setting;
use App\Models\User;
use App\Services\ThemeContextService;
use Frnkln\Themes\Settings\ThemeSettingsForm;
use Frnkln\Themes\Settings\ThemeSettingsSchema;
use Frnkln\Themes\ThemeManager;
use Frnkln\Themes\ThemeValidator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'settings.general', 'guard_name' => 'web']);
    $this->admin = User::factory()->create();
    $this->admin->givePermissionTo('settings.general');

    $this->corePayload = ['site_title' => 'Minha empresa', 'seo_index' => '1'];
});

/**
 * A throwaway theme with its own settings tabs, removed after the test (never touches real themes).
 */
function makeThemeWithTabs(string $id, array $schema): string
{
    $path = resource_path("themes/{$id}");
    File::ensureDirectoryExists($path.'/config');
    File::put($path.'/theme.json', json_encode(['id' => $id, 'name' => 'Tabs test theme', 'version' => '1.0.0']));
    File::put($path.'/config/settings_schema.json', json_encode($schema));

    return $path;
}

test('the theme settings page shows the tabs declared by the active theme', function () {
    $html = $this->actingAs($this->admin)->get(route('settings.theme'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-theme-tab="theme-contact"')
        ->toContain('data-theme-tab="theme-header"')
        ->toContain('data-theme-panel="theme-contact"')
        ->toContain('name="contact_phone"')
        ->toContain('name="header_cta_url"')
        ->toContain('Telefone de atendimento')
        ->not->toContain("setTab('contact-info')")
        ->not->toContain('name="topbar_text"');
});

test('a theme tab can be opened directly from the url', function () {
    $this->actingAs($this->admin)->get(route('settings.theme', ['tab' => 'theme-header']))
        ->assertOk()
        ->assertViewHas('initialTab', 'theme-header');

    $this->actingAs($this->admin)->get(route('settings.theme', ['tab' => 'theme-unknown']))
        ->assertViewHas('initialTab', 'theme-options');
});

test('saving stores the theme fields as options of the active theme and ignores undeclared keys', function () {
    $this->actingAs($this->admin)->put(route('settings.theme.update'), [
        ...$this->corePayload,
        'contact_phone' => '+55 21 3333-4444',
        'contact_email' => 'oi@empresa.com.br',
        'header_cta_url' => '/orcamento',
        'topbar_text' => 'não declarado pelo tema',
        'injected_key' => 'x',
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(Setting::getValue('theme_options.landor.contact_phone'))->toBe('+55 21 3333-4444')
        ->and(Setting::getValue('theme_options.landor.contact_email'))->toBe('oi@empresa.com.br')
        ->and(Setting::getValue('theme_options.landor.header_cta_url'))->toBe('/orcamento')
        ->and(Setting::getValue('theme.site_title'))->toBe('Minha empresa')
        ->and(Setting::query()->where('key', 'theme.contact_phone')->exists())->toBeFalse()
        ->and(Setting::query()->where('key', 'like', '%topbar_text%')->exists())->toBeFalse()
        ->and(Setting::query()->where('key', 'like', '%injected_key%')->exists())->toBeFalse();
});

test('theme fields are validated by the theme schema', function () {
    $this->actingAs($this->admin)->put(route('settings.theme.update'), [
        ...$this->corePayload,
        'contact_email' => 'not-an-email',
        'header_cta_url' => 'javascript:alert(1)',
        'primary_color' => 'red; background: url(x)',
        'body_font' => 'Inter; } body { display:none',
    ])->assertSessionHasErrors(['contact_email', 'header_cta_url', 'primary_color', 'body_font']);

    expect(Setting::query()->where('key', 'theme_options.landor.header_cta_url')->exists())->toBeFalse();
});

test('schema defaults fill empty theme settings and saved values win', function () {
    $context = app(ThemeContextService::class);

    expect($context->getThemeSettingsMap()['contact_phone'])->toBe('+55 11 4002-8922');

    Setting::setValue('theme_options.landor.contact_phone', '+55 31 2222-1111');
    Cache::forget('theme_settings_map');
    Setting::clearRuntimeCache();

    expect($context->getThemeSettingsMap()['contact_phone'])->toBe('+55 31 2222-1111')
        ->and(theme_option('contact_phone'))->toBe('+55 31 2222-1111');
});

test('switching the active theme switches the tabs and keeps the other theme values stored', function () {
    $themeId = 'zz-tabs-test-theme';
    $path = makeThemeWithTabs($themeId, ['sections' => [[
        'name' => 'brand',
        'title' => 'Marca',
        'icon' => 'paint-board',
        'fields' => [['name' => 'brand_tagline', 'label' => 'Slogan', 'type' => 'text', 'default' => 'Slogan padrão']],
    ]]]);

    try {
        Setting::setValue('theme_options.landor.contact_phone', '+55 11 9999-0000');

        $manager = app(ThemeManager::class);
        $manager->reset();
        $manager->setActiveTheme($themeId);

        $html = $this->actingAs($this->admin)->get(route('settings.theme'))->assertOk()->getContent();
        expect($html)->toContain('data-theme-tab="theme-brand"')
            ->toContain('name="brand_tagline"')
            ->not->toContain('data-theme-tab="theme-contact"');

        $this->actingAs($this->admin)->put(route('settings.theme.update'), [...$this->corePayload, 'brand_tagline' => 'Novo slogan'])
            ->assertSessionHasNoErrors();
        expect(Setting::getValue("theme_options.{$themeId}.brand_tagline"))->toBe('Novo slogan')
            ->and(Setting::getValue('theme_options.landor.contact_phone'))->toBe('+55 11 9999-0000');

        $manager->setActiveTheme('landor');
        expect(ThemeSettingsForm::forActiveTheme()->getValues()['contact_phone'])->toBe('+55 11 9999-0000');
    } finally {
        File::deleteDirectory($path);
        app(ThemeManager::class)->reset();
    }
});

test('a theme without a settings schema only has the core tabs', function () {
    $themeId = 'zz-no-tabs-test-theme';
    $path = resource_path("themes/{$themeId}");
    File::ensureDirectoryExists($path);
    File::put($path.'/theme.json', json_encode(['id' => $themeId, 'name' => 'No tabs', 'version' => '1.0.0']));

    try {
        $manager = app(ThemeManager::class);
        $manager->reset();
        $manager->setActiveTheme($themeId);

        expect(ThemeSettingsForm::forActiveTheme())->toBeNull();

        $html = $this->actingAs($this->admin)->get(route('settings.theme'))->assertOk()->getContent();
        expect($html)->not->toContain('data-theme-tab=');
    } finally {
        File::deleteDirectory($path);
        app(ThemeManager::class)->reset();
    }
});

test('invalid schemas are rejected with clear errors and do not add tabs', function () {
    $errors = ThemeSettingsSchema::errors(['sections' => [[
        'name' => 'Bad Name',
        'fields' => [
            ['name' => 'site_title', 'type' => 'text'],
            ['name' => 'color_x', 'type' => 'unknown'],
            ['name' => 'color_x', 'type' => 'select'],
        ],
    ]]]);

    expect(implode("\n", $errors))
        ->toContain('sections.0.name')
        ->toContain('sections.0.title is required')
        ->toContain('"site_title" belongs to the core theme settings')
        ->toContain('type "unknown" is not supported')
        ->toContain('"color_x" is declared more than once')
        ->toContain('options is required for select');

    $themeId = 'zz-invalid-tabs-test-theme';
    $path = makeThemeWithTabs($themeId, ['sections' => [['name' => 'x', 'title' => 'X', 'fields' => [['name' => 'favicon']]]]]);

    try {
        expect(app(ThemeValidator::class)->validateSettingsSchema($path))->not->toBe([])
            ->and(ThemeSettingsForm::forTheme($themeId, $path))->toBeNull();
    } finally {
        File::deleteDirectory($path);
        app(ThemeManager::class)->reset();
    }
});

test('the landor options schema is valid', function () {
    expect(app(ThemeValidator::class)->validateSettingsSchema(resource_path('themes/landor')))->toBe([]);
});

test('the theme settings form can be submitted: no native validation can silently block it', function () {
    $html = $this->actingAs($this->admin)->get(route('settings.theme'))->assertOk()->getContent();

    // Links such as "/contato" are valid for the server but not for a native type="url" input, which would block
    // the submit without any message when the field sits in a hidden tab.
    expect($html)->toMatch('#<form method="POST" action="[^"]*/settings/theme" novalidate#')
        ->toMatch('#<input[^>]*type="text"[^>]*name="header_cta_url"|<input[^>]*name="header_cta_url"[^>]*type="text"#')
        ->not->toMatch('#<input[^>]*type="url"[^>]*name="header_cta_url"#');
});

test('saving the page with the values it shows passes validation', function () {
    $form = ThemeSettingsForm::forActiveTheme();

    $this->actingAs($this->admin)->put(route('settings.theme.update'), [
        ...$this->corePayload,
        ...array_map(fn ($value) => is_bool($value) ? (int) $value : $value, $form->getValues()),
    ])->assertSessionHasNoErrors();

    expect(Setting::getValue('theme_options.landor.header_cta_url'))->toBe('/contato')
        ->and(Setting::getValue('theme_options.landor.body_font'))->toBe('Manrope');
});
