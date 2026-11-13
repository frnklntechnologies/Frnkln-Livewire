<?php

use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Services\PageRendererService;
use App\Services\UiBlocksRegistry;
use Frnkln\Themes\Blocks\ThemeBlockCatalog;
use Frnkln\Themes\ThemeManager;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;
use Plugins\Blog\Models\Post;
use Plugins\Faq\Models\FaqCategory;
use Plugins\Faq\Models\FaqItem;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Themes\Landor\Blocks\LandorBlocks;
use Themes\Landor\Database\Seeders\LandorDemoSeeder;
use Themes\Landor\Support\Landor;

beforeEach(function () {
    useTheme('landor');
    view()->share('errors', new ViewErrorBag);
});

/*
 * Literal list: datasets are resolved before the app boots (and registers the theme autoloader).
 */
const LANDOR_BLOCK_TYPES = [
    'landor/hero-video', 'landor/features', 'landor/about', 'landor/mission', 'landor/services', 'landor/portfolio',
    'landor/testimonials', 'landor/brands', 'landor/choose', 'landor/team', 'landor/blog-posts', 'landor/page-title',
    'landor/about-intro', 'landor/highlight', 'landor/heritage', 'landor/faq', 'landor/services-grid', 'landor/projects',
    'landor/team-grid', 'landor/contact', 'landor/contact-form', 'landor/blog-grid', 'landor/content',
];

dataset('landor blocks', LANDOR_BLOCK_TYPES);

test('landor is the installed default theme', function () {
    $themes = app(ThemeManager::class);

    expect($themes->has('landor'))->toBeTrue()
        ->and($themes->has('consora'))->toBeFalse()
        ->and(config('frnkln.themes.default'))->toBe('landor');
});

test('the dataset covers every block in the landor blocks folder, all of them valid', function () {
    $theme = app(ThemeManager::class)->get('landor');

    expect($theme['blocks_errors'] ?? [])->toBe([])
        ->and(collect(app(ThemeBlockCatalog::class)->blocks('landor'))->pluck('type')->sort()->values()->all())
        ->toBe(collect(LANDOR_BLOCK_TYPES)->sort()->values()->all());
});

test('landor blocks use the theme icons option set and bundled assets', function () {
    $block = app(UiBlocksRegistry::class)->getBlock('landor/choose');
    $iconField = collect(collect($block['fields'])->firstWhere('key', 'items')['fields'])->firstWhere('key', 'icon');

    expect($block['view'])->toBe('landor-blocks::choose.view')
        ->and($iconField['options'])->toBe(Landor::iconOptions())
        ->and(LandorBlocks::defaults('hero-video')['video'])->toBe('/vendor/themes/landor/img/hero/hero-video.mp4');
});

test('every landor block is registered as a view-backed theme section with translated labels', function (string $type) {
    $block = app(UiBlocksRegistry::class)->getBlock($type);

    expect($block)->not->toBeNull()
        ->and($block['category'])->toBe('theme')
        ->and($block['name'])->not->toStartWith('landor::')
        ->and(view()->exists($block['view']))->toBeTrue();

    foreach ($block['fields'] as $field) {
        expect($field['label'])->not->toStartWith('landor::');
        expect($field['help'] ?? '')->not->toStartWith('landor::');
    }
})->with('landor blocks');

test('every landor block renders with its default props', function (string $type) {
    $html = app(UiBlocksRegistry::class)->renderViewBlock($type, []);

    expect($html)->toBeString()->not->toBeEmpty()->not->toContain('landor::');
})->with('landor blocks');

test('the default home renders the real estate sections inside the template layout', function () {
    $html = Blade::render('@include("website::index", ["page" => null, "menuItems" => [], "footerMenuItems" => [], "theme" => ["site_title" => "Landor"], "sliders" => []])');

    expect($html)
        ->toContain('Definindo o padrão em')
        ->toContain('<span>imobiliários</span>')
        ->toContain('tp-services-area')
        ->toContain('landor-theme')
        ->toContain('id="smooth-wrapper"')
        ->toContain('vendor/themes/landor/css/main.css')
        ->toContain('vendor/themes/landor/js/main.js')
        ->toContain('tp-mobile-menu-active')
        ->toContain('logo-black.png')
        ->not->toContain('vendor/themes/consora');
});

test('pages opening with the page title use the transparent header with the light logo', function () {
    $html = Blade::render('@include("website::page", ["page" => ["title" => "Política", "content" => "<p>Texto</p>"], "menuItems" => [], "footerMenuItems" => [], "theme" => []])');

    expect($html)
        ->toContain('tp-breadcrumb-area')
        ->toContain('Política')
        ->toContain('sticky-black')
        ->toContain('logo-white.png')
        ->toContain('landor-content');
});

test('header and footer use the menus and panel settings', function () {
    $html = Blade::render('@include("website::page", ["page" => ["title" => "Política", "content" => "<p>Texto</p>"], "menuItems" => $menu, "footerMenuItems" => $footer, "theme" => $theme])', [
        'menu' => [['title' => 'Imóveis', 'url' => '/imoveis', 'children' => [['title' => 'Lançamentos', 'url' => '/lancamentos']]]],
        'footer' => [['title' => 'Institucional', 'children' => [['title' => 'Carreiras', 'url' => '/carreiras']]]],
        'theme' => [
            'site_title' => 'Minha Imobiliária',
            'site_logo_light' => '/storage/media/logo-branco.png',
            'contact_phone' => '+55 21 3333-4444',
            'contact_email' => 'oi@imob.test',
            'header_cta_text' => 'Agende uma visita',
            'footer_heading' => "Seu novo\n*endereço*",
            'copyright' => '© %Y Minha Imobiliária',
            'social_links' => json_encode([['name' => 'Instagram', 'icon' => 'instagram', 'url' => 'https://instagram.com/imob']]),
        ],
    ]);

    expect($html)
        ->toContain('Imóveis')->toContain('Lançamentos')->toContain('sub-menu')
        ->toContain('Carreiras')
        ->toContain(url('/storage/media/logo-branco.png'))
        ->toContain('+55 21 3333-4444')->toContain('tel:+552133334444')
        ->toContain('mailto:oi@imob.test')
        ->toContain('Agende uma visita')
        ->toContain('Seu novo <br> <span>endereço</span>')
        ->toContain('© '.date('Y').' Minha Imobiliária')
        ->toContain('https://instagram.com/imob')
        // The theme has no translations: no language switcher in the header.
        ->not->toContain('landor-locale')
        ->not->toContain('name="locale"');
});

test('titles escape editor content and only turn asterisks into highlights', function () {
    expect((string) Landor::title("Linha <b>um</b>\n*destaque*"))
        ->toBe('Linha &lt;b&gt;um&lt;/b&gt; <br> <span>destaque</span>');
});

test('theme blocks escape editor content and reject unsafe links', function () {
    $html = app(UiBlocksRegistry::class)->renderViewBlock('landor/about', [
        'heading' => '<script>alert(1)</script>',
        'buttonText' => 'Ir',
        'buttonUrl' => 'javascript:alert(1)',
        'videoUrl' => 'javascript:alert(2)',
        'image' => 'x.jpg" onerror="alert(3)',
    ]);

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->toContain('&lt;script&gt;')
        ->not->toContain('javascript:alert')
        ->not->toContain('onerror="alert');
});

test('background images cannot break out of the url', function () {
    $html = app(UiBlocksRegistry::class)->renderViewBlock('landor/page-title', [
        'title' => 'Teste',
        'image' => "x.jpg'); background:url('evil",
    ]);

    expect($html)->not->toContain("url('evil")->not->toContain("x.jpg')");
});

test('the free text block sanitizes its HTML', function () {
    $html = app(UiBlocksRegistry::class)->renderViewBlock('landor/content', [
        'body' => '<p>Seguro</p><script>alert(1)</script><a href="javascript:alert(1)">x</a>',
    ]);

    expect($html)->toContain('<p>Seguro</p>')->not->toContain('<script>')->not->toContain('javascript:');
});

test('the contact block embeds Google Maps for the address', function () {
    expect(app(UiBlocksRegistry::class)->renderViewBlock('landor/contact', ['mapAddress' => 'Av. Paulista, 1000']))
        ->toContain('https://www.google.com/maps?q=Av.+Paulista%2C+1000&amp;output=embed');
});

test('the page renderer compiles theme blocks for search and SEO', function () {
    $text = app(PageRendererService::class)->compileToText(LandorBlocks::pageContent([
        ['page-title', ['title' => 'Título compilado', 'subtitle' => 'Subtítulo compilado']],
    ]));

    expect($text)->toContain('Título compilado')->toContain('Subtítulo compilado');
});

test('the faq block lists published questions of published categories', function () {
    $category = FaqCategory::create(['name' => 'Geral', 'slug' => 'geral', 'order' => 0, 'status' => 'published']);
    FaqItem::create(['category_id' => $category->id, 'question' => 'Pergunta publicada?', 'answer' => '<p>Sim.</p>', 'order' => 0, 'status' => 'published']);
    FaqItem::create(['category_id' => $category->id, 'question' => 'Pergunta em rascunho?', 'answer' => '<p>Não.</p>', 'order' => 1, 'status' => 'draft']);

    $html = app(UiBlocksRegistry::class)->renderViewBlock('landor/faq', []);

    expect($html)->toContain('Pergunta publicada?')->not->toContain('Pergunta em rascunho?');
});

test('the faq block can be limited to several categories', function () {
    foreach (['compra' => 'Pergunta de compra?', 'locacao' => 'Pergunta de locação?', 'consultoria' => 'Pergunta de consultoria?'] as $slug => $question) {
        $category = FaqCategory::create(['name' => ucfirst($slug), 'slug' => $slug, 'order' => 0, 'status' => 'published']);
        FaqItem::create(['category_id' => $category->id, 'question' => $question, 'answer' => '<p>Sim.</p>', 'order' => 0, 'status' => 'published']);
    }

    $html = app(UiBlocksRegistry::class)->renderViewBlock('landor/faq', ['category' => 'compra, locacao']);

    expect($html)->toContain('Pergunta de compra?')->toContain('Pergunta de locação?')->not->toContain('Pergunta de consultoria?');
});

test('the contact blocks post to the contacts plugin with the fields it validates', function (string $type) {
    $html = app(UiBlocksRegistry::class)->renderViewBlock($type, []);

    expect($html)->toContain('action="'.route('contacts.public.submit').'"')
        ->toContain('name="name"')->toContain('name="email"')->toContain('name="subject"')->toContain('name="content"')
        ->toContain('name="_hp_contact_check"');
})->with(['landor/contact', 'landor/contact-form']);

test('the block preview renders inside the theme layout without header, loader or smooth scroll', function () {
    Permission::firstOrCreate(['name' => 'pages.edit', 'guard_name' => 'web']);
    $editor = User::factory()->create();
    $editor->givePermissionTo('pages.edit');

    $response = $this->actingAs($editor)->postJson(route('pages.builder.block_preview'), [
        'type' => 'landor/hero-video',
        'props' => ['heading' => 'Chamada do preview'],
    ]);

    $response->assertOk();
    expect($response->json('html'))
        ->toContain('Chamada do preview')
        ->toContain('landor-preview')
        ->toContain('vendor/themes/landor/css/main.css')
        ->not->toContain('id="loading"')
        ->not->toContain('id="smooth-wrapper"')
        ->not->toContain('tp-header-area');
});

test('social links are limited to the networks the theme can draw', function () {
    $links = Landor::socialLinks(['social_links' => json_encode([
        ['name' => 'Instagram', 'icon' => 'instagram', 'url' => 'https://instagram.com'],
        ['name' => 'Desconhecida', 'icon' => 'myspace', 'url' => 'https://myspace.com'],
        ['name' => 'Ruim', 'icon' => 'x', 'url' => 'javascript:alert(1)'],
    ])]);

    expect($links)->toHaveCount(1)->and($links[0]['icon'])->toBe('instagram');
});

test('an admin can activate landor from the panel, which publishes its assets', function () {
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');

    $this->actingAs($admin)->post(route('themes.activate', 'landor'))->assertRedirect()->assertSessionHasNoErrors();
    expect(Setting::getValue('theme.active'))->toBe('landor')
        ->and(app(ThemeManager::class)->active())->toBe('landor')
        ->and(public_path('vendor/themes/landor/css/main.css'))->toBeFile();
});

describe('404 page', function () {
    test('unknown public URLs render the theme 404 page with header and footer', function () {
        $this->get('/pagina-que-nao-existe')
            ->assertNotFound()
            ->assertSee('tp-error-area', false)
            ->assertSee('404')
            ->assertSee(__('landor::theme.not_found_text'))
            ->assertSee('tp-header-area', false)
            ->assertSee('tp-footer-area', false)
            ->assertSee('noindex', false);
    });

    test('draft pages are not found either', function () {
        Page::create(['title' => 'Rascunho', 'slug' => 'rascunho', 'status' => 'draft', 'content' => '<p>x</p>']);

        $this->get('/rascunho')->assertNotFound()->assertSee('tp-error-area', false);
    });

    test('JSON requests keep the default not found response', function () {
        $this->getJson('/pagina-que-nao-existe')
            ->assertNotFound()
            ->assertDontSee('tp-error-area', false);
    });
});

describe('demo content', function () {
    beforeEach(function () {
        User::factory()->create();
        $this->seed(LandorDemoSeeder::class);
    });

    test('the seeder creates blog, faq, builder pages, menus and settings', function () {
        expect(Post::published()->count())->toBe(6)
            ->and(FaqItem::count())->toBe(6)
            ->and(Page::whereNull('slug')->first()->builder_content['sections'][0]['rows'][0]['columns'][0]['blocks'][0]['type'])->toBe('landor/hero-video')
            ->and(Page::where('slug', 'time')->first()->use_builder)->toBeTrue()
            ->and(Setting::getValue('theme.site_title'))->toBe('Landor');
    });

    test('the seeder can run twice without duplicating records', function () {
        $this->seed(LandorDemoSeeder::class);

        expect(Post::count())->toBe(6)
            ->and(FaqItem::count())->toBe(6)
            ->and(Page::where('slug', 'contato')->count())->toBe(1);
    });

    test('every demo page renders publicly with the landor layout', function () {
        foreach (['/', '/sobre-nos', '/time', '/servicos', '/portfolio', '/blog', '/faq', '/contato', '/termos-de-uso', '/privacidade'] as $path) {
            $this->get($path)->assertOk()->assertSee('landor-theme', false)->assertSee('tp-footer-area', false);
        }

        $this->get('/')->assertSee('Definindo o padrão em')->assertSee('Como escolher o bairro ideal para morar');
        $this->get('/faq')->assertSee('Como começo o processo de compra de um imóvel?');
        $this->get('/como-escolher-o-bairro-ideal-para-morar')->assertOk()->assertSee('O que considerar')->assertSee('tp-postbox-details-wrap', false);
    });
});
