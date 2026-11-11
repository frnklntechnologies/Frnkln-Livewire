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
use Plugins\Slider\Models\Slider;
use Spatie\Permission\Models\Permission;
use Themes\Consora\Blocks\ConsoraBlocks;
use Themes\Consora\Database\Seeders\ConsoraDemoSeeder;
use Themes\Consora\Support\Consora;

beforeEach(function () {
    useTheme('consora');
    view()->share('errors', new ViewErrorBag);
});

/*
 * Literal list: datasets are resolved before the app boots (and registers the theme autoloader).
 */
const CONSORA_BLOCK_TYPES = [
    'consora/hero', 'consora/brands', 'consora/features', 'consora/about', 'consora/banner', 'consora/services',
    'consora/philosophy', 'consora/counters', 'consora/industries', 'consora/success', 'consora/contact-form',
    'consora/blog-posts', 'consora/cta', 'consora/page-title', 'consora/about-intro', 'consora/vision',
    'consora/values', 'consora/team', 'consora/testimonials', 'consora/faq', 'consora/case-studies',
    'consora/contact-info', 'consora/image', 'consora/map', 'consora/content',
];

dataset('consora blocks', CONSORA_BLOCK_TYPES);

test('consora is the default theme', function () {
    expect(config('frnkln.themes.default'))->toBe('consora');
});

test('the dataset covers every block in the consora blocks folder, all of them valid', function () {
    $theme = app(ThemeManager::class)->get('consora');

    expect($theme['blocks_errors'] ?? [])->toBe([])
        ->and(collect(app(ThemeBlockCatalog::class)->blocks('consora'))->pluck('type')->sort()->values()->all())
        ->toBe(collect(CONSORA_BLOCK_TYPES)->sort()->values()->all());
});

test('consora blocks are discovered from the theme folder and use the icons option set', function () {
    $block = app(UiBlocksRegistry::class)->getBlock('consora/features');
    $iconField = collect($block['fields'][0]['fields'])->firstWhere('key', 'icon');

    expect($block['view'])->toBe('consora-blocks::features.view')
        ->and($block['strictProps'])->toBeTrue()
        ->and($iconField['options'])->toBe(Consora::iconOptions())
        ->and(ConsoraBlocks::defaults('hero')['slides'][0]['image'])->toStartWith('/vendor/themes/consora/img/');
});

test('every consora block is registered as a view-backed theme section with translated labels', function (string $type) {
    $block = app(UiBlocksRegistry::class)->getBlock($type);

    expect($block)->not->toBeNull()
        ->and($block['category'])->toBe('theme')
        ->and($block['preview'])->toBe('iframe')
        ->and($block['name'])->not->toStartWith('consora::')
        ->and(view()->exists($block['view']))->toBeTrue();

    foreach ($block['fields'] as $field) {
        expect($field['label'])->not->toStartWith('consora::');
    }
})->with('consora blocks');

test('every consora block renders with its default props', function (string $type) {
    $html = app(UiBlocksRegistry::class)->renderViewBlock($type, []);

    expect($html)->toBeString()->not->toBeEmpty()->not->toContain('consora::');
})->with('consora blocks');

test('the default home renders the consulting sections inside the template layout', function () {
    $html = Blade::render('@include("website::index", ["page" => null, "menuItems" => [], "footerMenuItems" => [], "theme" => ["site_title" => "Consora"], "sliders" => []])');

    expect($html)
        ->toContain('Orientação estratégica para')
        ->toContain('Intervenções estratégicas ousadas que')
        ->toContain('Ajudamos empresas a')
        ->toContain('theme-consulting')
        ->toContain('vendor/themes/consora/css/main.css')
        ->toContain('vendor/themes/consora/js/main.js')
        ->toContain('tp-mobile-menu-active')
        ->not->toContain('â€');
});

test('header and footer use the menus and panel settings', function () {
    $html = Blade::render('@include("website::page", ["page" => ["title" => "Política", "content" => "<p>Texto</p>"], "menuItems" => $menu, "footerMenuItems" => $footer, "theme" => $theme])', [
        'menu' => [['title' => 'Soluções', 'url' => '/solucoes', 'children' => [['title' => 'Auditoria', 'url' => '/auditoria']]]],
        'footer' => [['title' => 'Institucional', 'children' => [['title' => 'Carreiras', 'url' => '/carreiras']]]],
        'theme' => [
            'site_title' => 'Minha Consultoria',
            'site_logo' => '/storage/media/logo.png',
            'contact_phone' => '+55 21 3333-4444',
            'contact_address' => 'Rua das Flores, 10 – Rio de Janeiro',
            'header_cta_text' => 'Fale agora',
            'copyright' => '© %Y Minha Consultoria',
            'social_links' => json_encode([['name' => 'LinkedIn', 'icon' => 'linkedin', 'url' => 'https://linkedin.com/company/x']]),
        ],
    ]);

    expect($html)
        ->toContain('Soluções')->toContain('Auditoria')->toContain('has-dropdown')
        ->toContain('Institucional')->toContain('Carreiras')
        ->toContain(url('/storage/media/logo.png'))
        ->toContain('+55 21 3333-4444')->toContain('tel:+552133334444')
        ->toContain('Rua das Flores, 10')
        ->toContain('Fale agora')
        ->toContain('© '.date('Y').' Minha Consultoria')
        ->toContain('https://linkedin.com/company/x')
        ->not->toContain('citrus-logo.png');
});

test('theme blocks escape editor content and reject unsafe links', function () {
    $html = app(UiBlocksRegistry::class)->renderViewBlock('consora/banner', [
        'heading' => '<script>alert(1)</script>',
        'buttonText' => 'Ir',
        'buttonUrl' => 'javascript:alert(1)',
        'image' => "x.jpg') ; background:url('evil",
    ]);

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->toContain('&lt;script&gt;')
        ->not->toContain('javascript:alert')
        ->not->toContain("url('evil");
});

test('the free text block sanitizes its HTML', function () {
    $html = app(UiBlocksRegistry::class)->renderViewBlock('consora/content', [
        'body' => '<p>Seguro</p><script>alert(1)</script><a href="javascript:alert(1)">x</a>',
    ]);

    expect($html)->toContain('<p>Seguro</p>')->not->toContain('<script>')->not->toContain('javascript:');
});

test('the map block only embeds Google Maps', function () {
    $registry = app(UiBlocksRegistry::class);

    expect($registry->renderViewBlock('consora/map', ['address' => 'Av. Paulista, 1000', 'mapUrl' => 'https://evil.test/embed']))
        ->toContain('https://www.google.com/maps?q=Av.+Paulista%2C+1000&amp;output=embed')
        ->not->toContain('evil.test');
});

test('the page renderer compiles theme blocks for search and SEO', function () {
    $text = app(PageRendererService::class)->compileToText(ConsoraBlocks::pageContent([
        ['page-title', ['title' => 'Título compilado', 'subtitle' => 'Subtítulo compilado']],
    ]));

    expect($text)->toContain('Título compilado')->toContain('Subtítulo compilado');
});

test('the hero block uses the items of the selected slider', function () {
    $slider = Slider::create(['name' => 'Hero', 'key' => 'hero-test', 'status' => 'published']);
    $slider->items()->create(['title' => 'Slide vindo do plugin', 'description' => 'Descrição do slide', 'image' => 'sliders/a.jpg', 'url' => '/contato', 'order' => 0]);

    $html = app(UiBlocksRegistry::class)->renderViewBlock('consora/hero', ['slider' => 'hero-test']);

    expect($html)->toContain('Slide vindo do plugin')
        ->toContain(asset('storage/sliders/a.jpg'))
        ->not->toContain('Decisões melhores hoje');
});

test('the faq block lists published questions of published categories', function () {
    $category = FaqCategory::create(['name' => 'Geral', 'slug' => 'geral', 'order' => 0, 'status' => 'published']);
    FaqItem::create(['category_id' => $category->id, 'question' => 'Pergunta publicada?', 'answer' => '<p>Sim.</p>', 'order' => 0, 'status' => 'published']);
    FaqItem::create(['category_id' => $category->id, 'question' => 'Pergunta em rascunho?', 'answer' => '<p>Não.</p>', 'order' => 1, 'status' => 'draft']);

    $html = app(UiBlocksRegistry::class)->renderViewBlock('consora/faq', []);

    expect($html)->toContain('Pergunta publicada?')->not->toContain('Pergunta em rascunho?');
});

test('the contact blocks post to the contacts plugin with the fields it validates', function (string $type) {
    $html = app(UiBlocksRegistry::class)->renderViewBlock($type, []);

    expect($html)->toContain('action="'.route('contacts.public.submit').'"')
        ->toContain('name="name"')->toContain('name="email"')->toContain('name="subject"')->toContain('name="content"')
        ->toContain('name="_hp_contact_check"');
})->with(['consora/contact-form', 'consora/contact-info']);

test('the block preview renders inside the theme layout without header, loader or reveal animations', function () {
    Permission::firstOrCreate(['name' => 'pages.edit', 'guard_name' => 'web']);
    $editor = User::factory()->create();
    $editor->givePermissionTo('pages.edit');

    $response = $this->actingAs($editor)->postJson(route('pages.builder.block_preview'), [
        'type' => 'consora/cta',
        'props' => ['heading' => 'Chamada do preview'],
    ]);

    $response->assertOk();
    expect($response->json('html'))
        ->toContain('Chamada do preview')
        ->toContain('consora-preview')
        ->toContain('vendor/themes/consora/css/main.css')
        ->not->toContain('id="loading"')
        ->not->toContain('tp-header-area');
});

test('social links are limited to the networks the theme can draw', function () {
    $links = Consora::socialLinks(['social_links' => json_encode([
        ['name' => 'LinkedIn', 'icon' => 'linkedin', 'url' => 'https://linkedin.com'],
        ['name' => 'Desconhecida', 'icon' => 'myspace', 'url' => 'https://myspace.com'],
        ['name' => 'Ruim', 'icon' => 'x', 'url' => 'javascript:alert(1)'],
    ])]);

    expect($links)->toHaveCount(1)->and($links[0]['icon'])->toBe('linkedin');
});

describe('demo content', function () {
    beforeEach(function () {
        User::factory()->create();
        $this->seed(ConsoraDemoSeeder::class);
    });

    test('the seeder creates slider, blog, faq, builder pages, menus and settings', function () {
        expect(Slider::where('key', 'consora-hero')->first()->items)->toHaveCount(3)
            ->and(Post::published()->count())->toBe(9)
            ->and(FaqItem::count())->toBe(10)
            ->and(Page::whereNull('slug')->first()->builder_content['sections'][0]['rows'][0]['columns'][0]['blocks'][0]['type'])->toBe('consora/hero')
            ->and(Page::where('slug', 'time')->first()->use_builder)->toBeTrue()
            ->and(Setting::getValue('theme.site_title'))->toBe('Consora');
    });

    test('the seeder can run twice without duplicating records', function () {
        $this->seed(ConsoraDemoSeeder::class);

        expect(Post::count())->toBe(9)
            ->and(FaqItem::count())->toBe(10)
            ->and(Page::where('slug', 'contato')->count())->toBe(1)
            ->and(Slider::where('key', 'consora-hero')->first()->items)->toHaveCount(3);
    });

    test('every demo page renders publicly with the consora layout', function () {
        foreach (['/', '/sobre-nos', '/time', '/servicos', '/portfolio', '/blog', '/faq', '/contato', '/termos-de-uso'] as $path) {
            $this->get($path)->assertOk()->assertSee('theme-consulting', false)->assertSee('tp-footer-2-area', false);
        }

        $this->get('/')->assertSee('Orientação estratégica para')->assertSee('Planejamento estratégico que sai do papel');
        $this->get('/faq')->assertSee('Quais serviços de consultoria vocês oferecem?');
        $this->get('/planejamento-estrategico-que-sai-do-papel')->assertOk()->assertSee('Por que isso importa')->assertSee('tp-blog-details-wrapper', false);
    });
});
