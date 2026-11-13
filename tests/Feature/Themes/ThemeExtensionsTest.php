<?php

use App\Models\Page;
use App\Models\Setting;
use App\Models\ThemeWidget;
use App\Models\User;
use App\Services\UiBlocksRegistry;
use Frnkln\Themes\AbstractTheme;
use Frnkln\Themes\Blocks\ThemeBlockSchema;
use Frnkln\Themes\Options\ThemeOptions;
use Frnkln\Themes\Services\ThemePresetService;
use Frnkln\Themes\Theme;
use Frnkln\Themes\ThemeManager;
use Frnkln\Themes\Widgets\WidgetRegistry;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ViewErrorBag;
use Plugins\Blog\Models\Post;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Themes\Landor\LandorTheme;

beforeEach(function () {
    useTheme('landor');
    view()->share('errors', new ViewErrorBag);

    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
    $this->admin = User::factory()->create(['email_verified_at' => now()]);
    $this->admin->assignRole('Admin');
});

/**
 * A throwaway theme folder (removed by cleanupTheme), never touching the real themes.
 *
 * @param  array<string, mixed>  $manifest
 * @param  array<string, string>  $files  relative path => content
 */
function makeFixtureTheme(string $id, array $manifest = [], array $files = []): string
{
    $path = resource_path("themes/{$id}");
    File::ensureDirectoryExists($path);
    File::put($path.'/theme.json', json_encode(['id' => $id, 'name' => "Fixture {$id}", 'version' => '1.0.0', ...$manifest]));

    foreach ($files as $relative => $content) {
        File::ensureDirectoryExists(dirname($path.'/'.$relative));
        File::put($path.'/'.$relative, $content);
    }

    app(ThemeManager::class)->reset();

    return $path;
}

function cleanupTheme(string $id): void
{
    File::deleteDirectory(resource_path("themes/{$id}"));
    app(ThemeManager::class)->reset();
    useTheme('landor');
}

function publishedPost(string $slug): Post
{
    return Post::create([
        'title' => 'Post '.$slug, 'slug' => $slug, 'content' => '<p>Texto</p>', 'status' => 'published',
        'published_at' => now(), 'author_id' => User::factory()->create()->id,
    ]);
}

describe('widgets', function () {
    test('landor declares the blog sidebar and renders its default content without widgets', function () {
        publishedPost('primeiro-post');
        publishedPost('segundo-post');

        expect(array_keys(app(Theme::class)->sidebars()))->toBe(['blog_sidebar']);

        $this->get('/primeiro-post')->assertOk()
            ->assertSee(__('landor::theme.recent_posts'))
            ->assertSee('Post segundo-post');
    });

    test('placed widgets replace the default sidebar and use the theme markup', function () {
        publishedPost('com-widgets');
        ThemeWidget::factory()->in('landor', 'blog_sidebar')->widget('text', ['title' => 'Sobre a imobiliária', 'text' => "Linha um\nLinha dois"])->create();
        ThemeWidget::factory()->in('landor', 'blog_sidebar')->widget('html', ['title' => 'Aviso', 'html' => '<p>Seguro</p><script>alert(1)</script>'])->create(['position' => 1]);
        ThemeWidget::factory()->in('landor', 'blog_sidebar')->widget('unknown_widget')->create(['position' => 2]);

        $html = $this->get('/com-widgets')->assertOk()->getContent();

        expect($html)->toContain('Sobre a imobiliária')->toContain('>Linha um</p>')->toContain('>Linha dois</p>')
            ->toContain('tp-sidebar-title')
            ->toContain('<p>Seguro</p>')->not->toContain('<script>alert(1)</script>')
            ->not->toContain(__('landor::theme.recent_posts'));
    });

    test('widgets of another theme are not rendered', function () {
        publishedPost('outro-tema');
        ThemeWidget::factory()->in('other-theme', 'blog_sidebar')->widget('text', ['title' => 'Widget alheio', 'text' => 'x'])->create();

        $this->get('/outro-tema')->assertOk()->assertDontSee('Widget alheio');
    });

    test('the blog plugin registers its widgets', function () {
        $widget = app(WidgetRegistry::class)->get('blog_recent_posts');

        expect(trim($widget->render(['title' => 'Últimos', 'limit' => 1], 'blog_sidebar')))->toBe('');

        publishedPost('widget-post');
        $html = $widget->render(['title' => 'Últimos', 'limit' => 1], 'blog_sidebar');

        expect($html)->toContain('Últimos')->toContain('Post widget-post')->toContain('tprecentpost');
    });

    test('admins add, configure, reorder and remove widgets', function () {
        $this->actingAs($this->admin)->get(route('themes.widgets.index'))->assertOk()
            ->assertSee(__('landor::theme.sidebars.blog.name'))
            ->assertSee(__('themes.widgets.types.text.name'));

        $this->actingAs($this->admin)->post(route('themes.widgets.store'), ['sidebar' => 'blog_sidebar', 'widget' => 'text'])->assertRedirect();
        $this->actingAs($this->admin)->post(route('themes.widgets.store'), ['sidebar' => 'blog_sidebar', 'widget' => 'social_links'])->assertRedirect();
        [$text, $social] = ThemeWidget::query()->orderBy('position')->get()->all();

        expect($text->theme)->toBe('landor')->and($text->position)->toBe(1)->and($social->position)->toBe(2);

        $this->actingAs($this->admin)->put(route('themes.widgets.update', $text), ['title' => 'Novo título', 'text' => 'Conteúdo'])->assertSessionHasNoErrors();
        expect($text->fresh()->settings)->toMatchArray(['title' => 'Novo título', 'text' => 'Conteúdo']);

        $this->actingAs($this->admin)->postJson(route('themes.widgets.reorder'), ['sidebars' => ['blog_sidebar' => [$social->uuid, $text->uuid]]])->assertOk();
        expect($social->fresh()->position)->toBe(0)->and($text->fresh()->position)->toBe(1);

        $this->actingAs($this->admin)->delete(route('themes.widgets.destroy', $text))->assertRedirect();
        expect(ThemeWidget::query()->count())->toBe(1);
    });

    test('the page lists the available widgets next to the theme areas, ready for drag and drop', function () {
        ThemeWidget::factory()->in('landor', 'blog_sidebar')->widget('menu', ['title' => 'Links úteis'])->create();

        $html = $this->actingAs($this->admin)->get(route('themes.widgets.index'))->assertOk()->getContent();

        expect($html)->toContain('data-alpine-lazy="themeWidgets"')
            ->toContain(__('themes.widgets.available_title'))
            ->toContain(__('themes.widgets.areas_title'))
            ->toContain('data-widget-key="text"')->toContain('data-widget-key="blog_recent_posts"')
            ->toContain('data-widget-list="blog_sidebar"')
            ->toContain('data-widget-empty')
            ->toContain('Links úteis');
    });

    test('dropping a widget creates it and returns its uuid for the new order', function () {
        $response = $this->actingAs($this->admin)
            ->postJson(route('themes.widgets.store'), ['sidebar' => 'blog_sidebar', 'widget' => 'text'])
            ->assertCreated()
            ->assertJsonStructure(['message', 'uuid']);

        expect(ThemeWidget::query()->where('uuid', $response->json('uuid'))->value('widget'))->toBe('text');
    });

    test('widget requests are validated and authorized', function () {
        $this->actingAs($this->admin)->post(route('themes.widgets.store'), ['sidebar' => 'unknown', 'widget' => 'text'])->assertSessionHasErrors('sidebar');
        $this->actingAs($this->admin)->post(route('themes.widgets.store'), ['sidebar' => 'blog_sidebar', 'widget' => 'nope'])->assertSessionHasErrors('widget');

        $foreign = ThemeWidget::factory()->in('other-theme', 'blog_sidebar')->create();
        $this->actingAs($this->admin)->delete(route('themes.widgets.destroy', $foreign))->assertNotFound();

        $this->actingAs(User::factory()->create())->get(route('themes.widgets.index'))->assertForbidden();

        expect(app('router')->getRoutes()->getByName('themes.widgets.destroy')->gatherMiddleware())->toContain('throttle:frnkln.destructive');
    });
});

describe('child themes and declarations', function () {
    test('a child theme inherits the parent views, class, options and translations and overrides what it ships', function () {
        makeFixtureTheme('zz-landor-child', ['inherit' => 'landor'], [
            'resources/views/partials/page-title.blade.php' => '<h1 class="child-page-title">{{ $title }}</h1>',
        ]);

        try {
            useTheme('zz-landor-child');
            $theme = app(Theme::class);

            expect($theme->parentId())->toBe('landor')
                ->and($theme->instance())->toBeInstanceOf(LandorTheme::class)
                ->and($theme->viewPaths())->toHaveCount(2)
                ->and(array_keys(app(ThemeOptions::class)->fields('zz-landor-child')))->toContain('contact_phone')
                ->and(__('landor::theme.recent_posts'))->not->toBe('landor::theme.recent_posts');

            Page::create(['title' => 'Página filha', 'slug' => 'pagina-filha', 'status' => 'published', 'content' => '<p>x</p>']);

            $this->get('/pagina-filha')->assertOk()
                ->assertSee('<h1 class="child-page-title">Página filha</h1>', false)
                ->assertSee('tp-footer-area', false)
                ->assertSee('vendor/themes/zz-landor-child/css/main.css', false);
        } finally {
            cleanupTheme('zz-landor-child');
        }
    });

    test('page templates and menu locations declared by the theme class are offered and validated', function () {
        $class = 'Themes\\ZzTemplates\\ZzTemplatesTheme';
        makeFixtureTheme('zz-templates', ['inherit' => 'landor', 'namespace' => 'Themes\\ZzTemplates\\'], [
            'src/ZzTemplatesTheme.php' => "<?php\nnamespace Themes\\ZzTemplates;\nclass ZzTemplatesTheme extends \\Themes\\Landor\\LandorTheme {\n    public function pageTemplates(): array { return ['landing' => ['label' => 'Landing', 'layout' => 'without-layout']]; }\n    public function menuLocations(): array { return ['mobile_menu' => 'Menu mobile']; }\n}\n",
            'resources/views/templates/landing.blade.php' => "@extends(\\Frnkln\\Facades\\Theme::layout('landing'))\n@section('content')<div class=\"landing-template\">{{ \$page['title'] }}</div>@endsection",
        ]);

        try {
            app(ThemeManager::class)->registerAutoload();
            useTheme('zz-templates');
            $theme = app(Theme::class);

            expect($theme->instance())->toBeInstanceOf($class)
                ->and(array_keys($theme->pageTemplates()))->toBe(['default', 'full_width', 'without_layout', 'landing'])
                ->and($theme->layout('landing'))->toBe('theme::layouts.without-layout')
                ->and($theme->layout('full_width'))->toBe('theme::layouts.default')
                ->and($theme->menuLocations())->toHaveKey('mobile_menu', 'Menu mobile');

            Page::create(['title' => 'Oferta', 'slug' => 'oferta', 'status' => 'published', 'template' => 'landing', 'content' => '<p>x</p>']);
            $this->get('/oferta')->assertOk()->assertSee('<div class="landing-template">Oferta</div>', false)->assertDontSee('tp-header-area', false);

            Permission::firstOrCreate(['name' => 'pages.create', 'guard_name' => 'web']);
            $this->actingAs($this->admin)->post(route('pages.store'), ['title' => 'Nova', 'status' => 'draft', 'template' => 'landing'])->assertSessionDoesntHaveErrors('template');
            $this->actingAs($this->admin)->post(route('pages.store'), ['title' => 'Inválida', 'status' => 'draft', 'template' => 'nao-existe'])->assertSessionHasErrors('template');
        } finally {
            cleanupTheme('zz-templates');
        }
    });

    test('activating a theme with a missing parent or missing required plugins fails with the reason', function () {
        makeFixtureTheme('zz-orphan', ['inherit' => 'not-installed']);
        makeFixtureTheme('zz-needs-plugin', ['required_plugins' => ['plugin-que-nao-existe']]);

        try {
            $this->actingAs($this->admin)->post(route('themes.activate', 'zz-orphan'))->assertSessionHas('error', __('themes.flash_parent_missing', ['parent' => 'not-installed']));
            $this->actingAs($this->admin)->post(route('themes.activate', 'zz-needs-plugin'))->assertSessionHas('error', __('themes.flash_required_plugins_missing', ['plugins' => 'plugin-que-nao-existe']));

            $this->actingAs($this->admin)->getJson(route('themes.impact', 'zz-needs-plugin'))->assertOk()
                ->assertJsonPath('plugins_missing', ['plugin-que-nao-existe']);

            expect(app(ThemeManager::class)->active())->toBe('landor');
        } finally {
            cleanupTheme('zz-orphan');
            cleanupTheme('zz-needs-plugin');
        }
    });

    test('activation copies the options and widgets the new theme shares with the previous one', function () {
        makeFixtureTheme('zz-copy', ['inherit' => 'landor']);

        try {
            Setting::setValue('theme.active', 'landor');
            Setting::setValue('theme_options.landor.contact_phone', '+55 11 1111-1111');
            Setting::setValue('theme_options.landor.header_cta_text', 'Fale com a gente');
            ThemeWidget::factory()->in('landor', 'blog_sidebar')->widget('text', ['title' => 'Copiado', 'text' => 'x'])->create();

            expect(app(ThemeManager::class)->activate('zz-copy'))->toBeTrue();

            expect(Setting::getValue('theme_options.zz-copy.contact_phone'))->toBe('+55 11 1111-1111')
                ->and(Setting::getValue('theme_options.zz-copy.header_cta_text'))->toBe('Fale com a gente')
                ->and(ThemeWidget::query()->where('theme', 'zz-copy')->where('sidebar', 'blog_sidebar')->count())->toBe(1);

            // Values the target already has are never overwritten.
            Setting::setValue('theme_options.landor.contact_phone', '+55 11 2222-2222');
            app(ThemeOptions::class)->copy('landor', 'zz-copy');
            expect(Setting::getValue('theme_options.zz-copy.contact_phone'))->toBe('+55 11 1111-1111');
        } finally {
            Setting::setValue('theme.active', 'landor');
            cleanupTheme('zz-copy');
        }
    });

    test('the theme base class exposes the manifest entry', function () {
        $instance = app(Theme::class)->instance();

        expect($instance)->toBeInstanceOf(AbstractTheme::class)
            ->and($instance->id())->toBe('landor')
            ->and($instance->version())->toBe('1.1.0')
            ->and($instance->path('theme.json'))->toBeFile();
    });
});

describe('presets', function () {
    test('landor declares its demo preset', function () {
        expect(app(ThemePresetService::class)->presets('landor'))->toHaveCount(1)
            ->and(app(ThemePresetService::class)->find('landor')['id'])->toBe('real-estate');
    });

    test('the demo command imports the preset of the active theme', function () {
        User::factory()->create();

        $this->artisan('frnkln:theme:demo', ['theme' => 'landor', '--preset' => 'real-estate', '--force' => true])->assertSuccessful();

        expect(Page::where('slug', 'contato')->exists())->toBeTrue()
            ->and(Setting::getValue('theme_options.landor.contact_email'))->toBe('contato@landor.com.br');

        $this->artisan('frnkln:theme:demo', ['theme' => 'landor', '--preset' => 'missing', '--force' => true])->assertFailed();
    });

    test('only super admins import presets from the panel, and only for the active theme', function () {
        User::factory()->create();
        $url = route('themes.presets.import', ['id' => 'landor', 'preset' => 'real-estate']);

        $this->actingAs($this->admin)->post($url)->assertForbidden();

        $superAdmin = User::factory()->create(['email_verified_at' => now()]);
        $superAdmin->assignRole('Super Admin');

        $this->actingAs($superAdmin)->post($url)->assertRedirect()->assertSessionHas('success');
        expect(Page::where('slug', 'sobre-nos')->exists())->toBeTrue();

        expect(app('router')->getRoutes()->getByName('themes.presets.import')->gatherMiddleware())->toContain('throttle:frnkln.destructive');
    });

    test('preset seeders outside the theme namespace are refused', function () {
        makeFixtureTheme('zz-evil', ['namespace' => 'Themes\\ZzEvil\\', 'presets' => [['id' => 'x', 'name' => 'X', 'seeder' => 'Database\\Seeders\\DatabaseSeeder']]]);

        try {
            useTheme('zz-evil');
            expect(fn () => app(ThemePresetService::class)->import('zz-evil', 'x'))->toThrow(InvalidArgumentException::class);
        } finally {
            cleanupTheme('zz-evil');
        }
    });
});

describe('admin bar', function () {
    test('staff see shortcuts to edit the current page and the theme on the public site', function () {
        $page = Page::create(['title' => 'Sobre', 'slug' => 'sobre', 'status' => 'published', 'content' => '<p>x</p>']);

        $html = $this->actingAs($this->admin)->get('/sobre')->assertOk()->getContent();

        expect($html)->toContain('data-frnkln-admin-bar')
            ->toContain('vendor/frnkln/css/admin-bar.css')
            ->toContain(route('pages.edit', $page->uuid))
            ->toContain(route('themes.widgets.index'))
            ->toContain(route('settings.theme'))
            ->toContain(route('dashboard'));
    });

    test('builder pages and posts link to their own editors', function () {
        $page = Page::create(['title' => 'Montada', 'slug' => 'montada', 'status' => 'published', 'use_builder' => true, 'builder_content' => ['version' => '1.0', 'sections' => []]]);
        $post = publishedPost('post-editavel');

        $this->actingAs($this->admin)->get('/montada')->assertSee(route('pages.builder', $page->uuid), false);
        $this->actingAs($this->admin)->get('/post-editavel')->assertSee(route('blog.posts.edit', $post), false);
    });

    test('visitors, users without management permissions and json requests get no admin bar', function () {
        Page::create(['title' => 'Sobre', 'slug' => 'sobre', 'status' => 'published', 'content' => '<p>x</p>']);

        $this->get('/sobre')->assertOk()->assertDontSee('data-frnkln-admin-bar', false);
        $this->actingAs(User::factory()->create())->get('/sobre')->assertOk()->assertDontSee('data-frnkln-admin-bar', false);
    });

    test('the bar is fixed to the top with the animated logo and the Admin Title, and pushes the theme headers down', function () {
        Setting::setValue('general.admin_title', 'Painel Imobiliária');
        Page::create(['title' => 'Sobre', 'slug' => 'sobre', 'status' => 'published', 'content' => '<p>x</p>']);

        $html = $this->actingAs($this->admin)->get('/sobre')->assertOk()->getContent();

        expect($html)->toContain('id="frnkln-admin-bar"')
            ->toContain('fab-logo')
            ->toContain('app-logo-rail--3')
            ->toContain('<span class="fab-brand-name">Painel Imobiliária</span>')
            ->not->toContain('<span class="fab-brand-name">Frnkln</span>')
            ->and(substr_count($html, 'data-frnkln-admin-bar'))->toBe(1)
            ->and(strrpos($html, 'id="frnkln-admin-bar"'))->toBeLessThan(strrpos($html, '</body>'));

        expect($html)
            ->toContain('title="'.e($this->admin->name).'"')
            ->toContain('data-appearance="system"');

        $this->actingAs($this->admin)->withUnencryptedCookie('appearance', 'dark')->get('/sobre')->assertSee('data-appearance="dark"', false);

        // Dashboard (shadcn) tokens, light and dark.
        $css = file_get_contents(public_path('vendor/frnkln/css/admin-bar.css'));
        expect($css)->toContain('position: fixed;')->toContain('top: 0;')
            ->toContain('--frnkln-admin-bar-height: 44px;')
            ->toContain('--fab-border: oklch(0.922 0 0);')
            ->toContain('#frnkln-admin-bar[data-appearance="dark"]')
            ->toContain('@keyframes frnkln-bar-logo-slide');

        expect(file_get_contents(resource_path('themes/landor/resources/css/app.css')))
            ->toContain('html:has(#frnkln-admin-bar) .header-sticky');
    });

    test('the bar offers content shortcuts, a "New" menu and the user menu with photo, but no css link', function () {
        $this->admin->update(['avatar' => 'https://example.com/foto.jpg']);
        Page::create(['title' => 'Sobre', 'slug' => 'sobre', 'status' => 'published', 'content' => '<p>x</p>']);

        $html = $this->actingAs($this->admin)->get('/sobre')->assertOk()->getContent();

        expect($html)->toContain('data-admin-bar-link="pages"')
            ->toContain('data-admin-bar-link="posts"')
            ->toContain('data-admin-bar-link="media"')
            ->toContain('data-admin-bar-new="page"')->toContain(route('pages.create'))
            ->toContain('data-admin-bar-new="post"')->toContain(route('blog.posts.create'))
            ->toContain('<img src="https://example.com/foto.jpg"')
            ->toContain('data-admin-bar-user="account"')->toContain(route('profile.edit'))
            ->toContain('data-admin-bar-user="notifications"')
            ->toContain('data-admin-bar-user="logout"')->toContain('action="'.route('logout').'"')
            ->toContain('vendor/frnkln/js/admin-bar.js')
            ->not->toContain('data-admin-bar-link="css"')
            ->not->toContain(route('settings.custom-css'));
    });

    test('users without a photo get their initials', function () {
        $this->admin->update(['name' => 'Ana Fernandes', 'avatar' => null]);
        Page::create(['title' => 'Sobre', 'slug' => 'sobre', 'status' => 'published', 'content' => '<p>x</p>']);

        $html = $this->actingAs($this->admin)->get('/sobre')->assertOk()->getContent();

        expect($html)->toMatch('#<span class="fab-avatar">\s*AF\s*</span>#');
    });

    test('the bar is core: it shows on any theme, even one that prints no theme directives', function () {
        makeFixtureTheme('zz-bare', [], [
            'resources/views/layouts/default.blade.php' => "<!DOCTYPE html><html><head><title>Bare</title></head><body class=\"bare-theme\">@yield('content')</body></html>",
            'resources/views/page.blade.php' => "@extends('theme::layouts.default')\n@section('content')<h1>{{ \$page['title'] }}</h1>@endsection",
        ]);

        try {
            useTheme('zz-bare');
            Page::create(['title' => 'Página nua', 'slug' => 'pagina-nua', 'status' => 'published', 'content' => '<p>x</p>']);

            $this->actingAs($this->admin)->get('/pagina-nua')->assertOk()
                ->assertSee('<h1>Página nua</h1>', false)
                ->assertSee('data-frnkln-admin-bar', false)
                ->assertSee('vendor/frnkln/css/admin-bar.css', false);

            // Visitors, the dashboard and JSON requests never get it.
            auth()->logout();
            $this->get('/pagina-nua')->assertOk()->assertDontSee('data-frnkln-admin-bar', false);
            $this->actingAs($this->admin)->get(route('dashboard'))->assertDontSee('data-frnkln-admin-bar', false);
        } finally {
            cleanupTheme('zz-bare');
        }
    });

    test('the admin bar is turned on or off in Settings → General, not in Settings → Theme', function () {
        Permission::firstOrCreate(['name' => 'settings.general', 'guard_name' => 'web']);
        Page::create(['title' => 'Sobre', 'slug' => 'sobre', 'status' => 'published', 'content' => '<p>x</p>']);
        $general = ['timezone' => 'UTC', 'default_locale' => 'pt_BR', 'enable_locale_selector' => '1', 'layout_style' => 'sidebar'];

        $this->actingAs($this->admin)->get(route('settings.theme'))->assertOk()
            ->assertDontSee('data-setting="show_admin_bar"', false);

        $this->actingAs($this->admin)->get(route('settings.general'))->assertOk()
            ->assertSee('data-setting="show_admin_bar"', false)
            ->assertSee(__('settings.show_admin_bar'));

        $this->actingAs($this->admin)->put(route('settings.general.update'), [...$general, 'show_admin_bar' => '0'])
            ->assertSessionHasNoErrors();

        expect(Setting::getValue('general.show_admin_bar'))->toBeIn([false, '0', 0, ''])
            ->and(Setting::query()->where('key', 'theme.show_admin_bar')->exists())->toBeFalse();
        $this->actingAs($this->admin)->get('/sobre')->assertOk()->assertDontSee('data-frnkln-admin-bar', false);

        $this->actingAs($this->admin)->put(route('settings.general.update'), [...$general, 'show_admin_bar' => '1'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->get('/sobre')->assertOk()->assertSee('data-frnkln-admin-bar', false);
    });

    test('links follow the permissions of the user', function () {
        Permission::firstOrCreate(['name' => 'menus.view', 'guard_name' => 'web']);
        $editor = User::factory()->create();
        $editor->givePermissionTo('menus.view');
        Page::create(['title' => 'Sobre', 'slug' => 'sobre', 'status' => 'published', 'content' => '<p>x</p>']);

        $html = $this->actingAs($editor)->get('/sobre')->assertOk()->getContent();

        expect($html)->toContain('data-admin-bar-link="menus"')
            ->not->toContain('data-admin-bar-link="edit"')
            ->not->toContain('data-admin-bar-link="widgets"');
    });
});

describe('builder', function () {
    test('the builder shows theme block thumbnails and a visual picker for variants', function () {
        $page = Page::create(['title' => 'Builder', 'slug' => 'builder-page', 'status' => 'draft', 'use_builder' => true, 'builder_content' => ['version' => '1.0', 'sections' => []]]);

        $this->actingAs($this->admin)->get(route('pages.builder', $page->uuid))->assertOk()
            ->assertSee('data-block-thumbnail', false)
            ->assertSee('data-variant-picker', false)
            ->assertViewHas('registeredBlocks', fn (array $blocks): bool => collect($blocks)->firstWhere('type', 'landor/page-title')['thumbnail'] === '/vendor/themes/landor/img/hero/hero-gallery-4.jpg');
    });
});

describe('block variants', function () {
    test('blocks with variants get a variant select, a default and their thumbnail', function () {
        $block = app(UiBlocksRegistry::class)->getBlock('landor/page-title');
        $variantField = collect($block['fields'])->firstWhere('key', ThemeBlockSchema::VARIANT_PROP);

        expect($variantField['type'])->toBe('select')
            ->and(array_column($variantField['options'], 'value'))->toBe(['image', 'solid'])
            ->and($variantField['options'][0]['image'])->toBe('/vendor/themes/landor/img/hero/hero-gallery-4.jpg')
            ->and($variantField['label'])->toBe(__('landor::blocks.fields.variant'))
            ->and($block['defaultProps']['variant'])->toBe('image')
            ->and($block['thumbnail'])->toBe('/vendor/themes/landor/img/hero/hero-gallery-4.jpg');
    });

    test('the view receives the chosen variant', function () {
        $registry = app(UiBlocksRegistry::class);

        expect($registry->renderViewBlock('landor/page-title', ['title' => 'A', 'variant' => 'solid']))
            ->toContain('landor-breadcrumb-solid')->not->toContain('background-image');
        expect($registry->renderViewBlock('landor/page-title', ['title' => 'A']))
            ->toContain('background-image')->not->toContain('landor-breadcrumb-solid');
    });

    test('invalid variants are reported', function () {
        $result = ThemeBlockSchema::normalize([
            'variants' => [['value' => 'a']],
            'thumbnail' => ['x'],
            'defaultProps' => ['variant' => 'a'],
            'fields' => [['key' => 'variant', 'type' => 'text']],
        ], 'demo', 'bad-block');

        expect($result['block'])->toBeNull()
            ->and(implode("\n", $result['errors']))->toContain('variants.0')->toContain('"thumbnail"')->toContain('cannot declare its own');
    });
});

test('the theme scaffold creates a theme the core can activate and render', function () {
    $this->artisan('frnkln:theme:create', ['name' => 'zz-scaffold'])->assertSuccessful();

    try {
        $path = resource_path('themes/zz-scaffold');
        expect($path.'/src/ZzScaffoldTheme.php')->toBeFile()
            ->and($path.'/config/options.json')->toBeFile()
            ->and($path.'/routes')->not->toBeDirectory();

        app(ThemeManager::class)->reset();
        app(ThemeManager::class)->registerAutoload();
        useTheme('zz-scaffold');
        app(ThemeManager::class)->publishAssets('zz-scaffold');

        $this->get('/')->assertOk()
            ->assertSee('vendor/themes/zz-scaffold/css/theme.css', false)
            ->assertSee('Fale conosco');

        $this->get('/pagina-que-nao-existe')->assertNotFound()->assertSee('noindex', false);
    } finally {
        File::deleteDirectory(public_path('vendor/themes/zz-scaffold'));
        cleanupTheme('zz-scaffold');
    }
});
