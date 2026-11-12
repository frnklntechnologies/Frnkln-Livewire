<?php

use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Frnkln\Support\Helpers;
use Frnkln\Themes\Assets\ThemeAssets;
use Frnkln\Themes\Options\ThemeOptions;
use Frnkln\Themes\Settings\ThemeFonts;
use Frnkln\Themes\Settings\ThemeSettingsForm;
use Frnkln\Themes\Theme;
use Illuminate\Support\ViewErrorBag;
use Plugins\Blog\Models\Post;
use Spatie\Permission\Models\Permission;
use Themes\Landor\LandorTheme;

beforeEach(function () {
    useTheme('landor');
    view()->share('errors', new ViewErrorBag);
    config(['app.locale' => 'pt_BR']);
    Setting::clearRuntimeCache();
    app(ThemeOptions::class)->flush();
});

describe('assets', function () {
    test('assets render in dependency order with versions and attributes', function () {
        $assets = new ThemeAssets('vendor/themes/demo', '2.0.0');
        $assets->container(ThemeAssets::FOOTER)
            ->add('app', 'js/app.js', ['vendor'], ['defer' => true])
            ->add('vendor', 'js/vendor.js')
            ->add('cdn', 'https://cdn.example.com/lib.js', [], ['type' => 'module']);
        $assets->container(ThemeAssets::HEAD)->add('main', 'css/main.css');

        $footer = (string) $assets->render(ThemeAssets::FOOTER);

        expect(strpos($footer, 'js/vendor.js'))->toBeLessThan(strpos($footer, 'js/app.js'))
            ->and($footer)->toContain(asset('vendor/themes/demo/js/app.js').'?v=2.0.0" defer>')
            ->and($footer)->toContain('src="https://cdn.example.com/lib.js" type="module"')
            ->and((string) $assets->render(ThemeAssets::HEAD))->toBe('<link rel="stylesheet" href="'.asset('vendor/themes/demo/css/main.css').'?v=2.0.0">');
    });

    test('circular dependencies are rejected', function () {
        $assets = (new ThemeAssets('x'))->add('a', 'a.js', ['b'])->add('b', 'b.js', ['a']);

        expect(fn () => $assets->ordered(ThemeAssets::HEAD))->toThrow(InvalidArgumentException::class);
    });

    test('landor declares the template stylesheets in the head and its scripts in the footer, in order', function () {
        $theme = app(Theme::class);

        expect($theme->instance())->toBeInstanceOf(LandorTheme::class);

        $head = (string) $theme->head();
        $footer = (string) $theme->footer();

        expect(strpos($head, 'css/bootstrap.css'))->toBeLessThan(strpos($head, 'css/main.css'))
            ->and(strpos($footer, 'js/vendor/jquery.js'))->toBeLessThan(strpos($footer, 'js/main.js'))
            ->and($head)->toContain('?v=1.1.0')->not->toContain('<script');
    });
});

describe('options', function () {
    test('options are scoped per theme and fall back to the declared defaults', function () {
        $options = app(ThemeOptions::class);

        expect($options->get('contact_phone'))->toBe('+55 11 4002-8922');

        Setting::setValue('theme_options.other-theme.contact_phone', '+1 555 0100');
        expect($options->get('contact_phone'))->toBe('+55 11 4002-8922');

        Setting::setValue('theme_options.landor.contact_phone', '+55 21 1234-5678');
        expect(theme_option('contact_phone'))->toBe('+55 21 1234-5678')
            ->and(theme_option('undeclared', 'fallback'))->toBe('fallback');
    });

    test('themes have no translations: one value per option and site text, whatever the locale', function () {
        $admin = User::factory()->create();
        Permission::firstOrCreate(['name' => 'settings.general', 'guard_name' => 'web']);
        $admin->givePermissionTo('settings.general');

        $this->actingAs($admin)->get(route('settings.theme', ['locale' => 'en']))->assertOk()
            ->assertDontSee('data-theme-locale-switcher', false)
            ->assertDontSee('hugeicons-translate', false);

        $this->actingAs($admin)->put(route('settings.theme.update'), [
            'site_title' => 'Imobiliária Exemplo', 'seo_index' => '1', 'theme_locale' => 'en', 'header_cta_text' => 'Agende uma visita',
        ])->assertSessionHasNoErrors();

        expect(Setting::getValue('theme.site_title'))->toBe('Imobiliária Exemplo')
            ->and(Setting::getValue('theme_options.landor.header_cta_text'))->toBe('Agende uma visita')
            ->and(Setting::query()->where('key', 'like', 'site_i18n.%')->exists())->toBeFalse()
            ->and(Setting::query()->where('key', 'like', 'theme_options.landor.header_cta_text.%')->exists())->toBeFalse()
            ->and(collect(app(ThemeOptions::class)->fields('landor'))->pluck('translatable')->filter()->all())->toBe([]);

        $this->withSession(['locale' => 'en'])->get('/')->assertOk()->assertSee('<title>Imobiliária Exemplo', false);
    });

    test('each theme has its own custom css, printed after the site css only while it is active', function () {
        Permission::firstOrCreate(['name' => 'settings.custom_code', 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->givePermissionTo('settings.custom_code');

        $this->actingAs($admin)->put(route('settings.custom-css.update'), [
            'value' => '.site-wide { color: red; }',
            'theme_value' => '.landor-only { color: blue; } </style><script>x</script>',
        ])->assertSessionHasNoErrors();

        expect(Setting::getValue('custom_css'))->toBe('.site-wide { color: red; }')
            ->and(Setting::getValue('theme_options.landor.custom_css'))->toBe('.landor-only { color: blue; } x');

        $head = (string) app(Theme::class)->head();
        expect(strpos($head, '.site-wide'))->toBeLessThan(strpos($head, '.landor-only'));

        Setting::setValue('theme_options.other-theme.custom_css', '.other-theme { color: green; }');
        expect((string) app(Theme::class)->head())->not->toContain('.other-theme');

        $this->actingAs($admin)->get(route('settings.custom-css'))->assertOk()
            ->assertSee('name="theme_value"', false)
            ->assertSee(__('appearance.editors.css_theme_title', ['theme' => 'Landor Real Estate']));
    });

    test('changed color and font options become css variables and load the font', function () {
        $head = (string) app(Theme::class)->head();
        expect($head)->toContain('--color-brand-accent: #D9D813;')
            ->not->toContain('--tp-theme-color')
            ->not->toContain('fonts.googleapis.com');

        Setting::setValue('theme_options.landor.primary_color', '#123456');
        Setting::setValue('theme_options.landor.body_font', 'DM Sans');

        $head = (string) app(Theme::class)->head();
        expect($head)->toContain('--tp-theme-color: #123456;')
            ->toContain('--color-brand-primary: #123456;')
            ->toContain("--tp-theme-font: 'DM Sans', sans-serif;")
            ->toContain(e(ThemeFonts::googleUrl(['DM Sans'])));
    });

    test('unsafe stored option values never reach the css', function () {
        Setting::setValue('theme_options.landor.primary_color', 'red;} body{display:none');
        Setting::setValue('theme_options.landor.body_font', "Inter'; } body { x");

        $head = (string) app(Theme::class)->head();

        expect($head)->not->toContain('display:none')->not->toContain('body { x')
            ->not->toContain('--tp-theme-color')
            ->toContain("--tp-theme-font: 'Inter  body  x', sans-serif;");
    });

    test('custom css and html of Appearance are printed, unable to break out of their tags', function () {
        Setting::setValue('custom_css', 'body { color: red; } </style><script>alert(1)</script>');
        Setting::setValue('custom_html', '<div id="custom-footer-html">Olá</div>');

        $theme = app(Theme::class);

        expect((string) $theme->head())->toContain('<style id="theme-custom-css">body { color: red; } alert(1)</style>')
            ->and((string) $theme->footer())->toContain('<div id="custom-footer-html">Olá</div>');
    });
});

describe('public routing', function () {
    test('the core serves the homepage with the theme index view', function () {
        $this->get('/')->assertOk()
            ->assertViewIs('theme::index')
            ->assertSee('Definindo o padrão em')
            ->assertSee('landor-theme', false);
    });

    test('pages render with the layout of their template', function () {
        Page::create(['title' => 'Landing', 'slug' => 'landing', 'status' => 'published', 'template' => 'without_layout', 'content' => '<p>Oferta</p>']);
        Page::create(['title' => 'Normal', 'slug' => 'normal', 'status' => 'published', 'template' => 'default', 'content' => '<p>Texto</p>']);

        $this->get('/landing')->assertOk()->assertSee('Oferta')->assertDontSee('tp-header-area', false)->assertDontSee('tp-footer-area', false);
        $this->get('/normal')->assertOk()->assertSee('Texto')->assertSee('tp-header-area', false)->assertSee('tp-footer-area', false);
    });

    test('blog posts are resolved by the blog plugin and their views are counted', function () {
        $post = Post::create(['title' => 'Post publicado', 'slug' => 'post-publicado', 'content' => '<p>Corpo do post</p>', 'status' => 'published', 'published_at' => now(), 'views' => 0, 'author_id' => User::factory()->create()->id]);

        $this->get('/post-publicado')->assertOk()->assertViewIs('theme::post')->assertSee('Corpo do post')
            ->assertSee(route('post.view', $post->id), false);

        $this->post(route('post.view', $post->id))->assertNoContent();
        expect($post->fresh()->views)->toBe(1);
    });

    test('the locale route only accepts the configured site locales', function () {
        $this->from('/')->post(route('locale.update'), ['locale' => 'en'])->assertRedirect('/')->assertSessionHas('locale', 'en');
        $this->from('/')->post(route('locale.update'), ['locale' => 'xx'])->assertSessionHasErrors('locale');
    });

    test('robots.txt is served by the core', function () {
        Setting::setValue('robots_txt', "User-agent: *\nDisallow: /private");

        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /private')->assertHeader('Content-Type', 'text/plain; charset=UTF-8');
    });

    test('dashboard and json requests keep the core not found response', function () {
        $admin = trim(Helpers::adminPrefix(), '/');

        $this->get("/{$admin}/rota-inexistente")->assertNotFound()->assertDontSee('tp-error-area', false);
        $this->getJson('/pagina-inexistente')->assertNotFound()->assertDontSee('tp-error-area', false);
    });
});
