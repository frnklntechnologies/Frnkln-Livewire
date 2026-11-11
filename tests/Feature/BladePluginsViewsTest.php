<?php

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ViewErrorBag;

beforeEach(function () {
    $user = new User([
        'id' => 1,
        'name' => 'Admin Test',
        'email' => 'admin@test.com',
    ]);
    $this->actingAs($user);
    Gate::before(fn () => true);
    view()->share('errors', new ViewErrorBag);

    // Blog routes
    if (! Route::has('blog.posts.index')) {
        Route::get('/blog/posts', fn () => 'index')->name('blog.posts.index');
    }
    if (! Route::has('blog.posts.create')) {
        Route::get('/blog/posts/create', fn () => 'create')->name('blog.posts.create');
    }
    if (! Route::has('blog.posts.store')) {
        Route::post('/blog/posts', fn () => 'store')->name('blog.posts.store');
    }
    if (! Route::has('blog.posts.update')) {
        Route::put('/blog/posts/{post}', fn () => 'update')->name('blog.posts.update');
    }
    if (! Route::has('blog.categories.index')) {
        Route::get('/blog/categories', fn () => 'index')->name('blog.categories.index');
    }
    if (! Route::has('blog.categories.create')) {
        Route::get('/blog/categories/create', fn () => 'create')->name('blog.categories.create');
    }
    if (! Route::has('blog.categories.store')) {
        Route::post('/blog/categories', fn () => 'store')->name('blog.categories.store');
    }
    if (! Route::has('blog.categories.update')) {
        Route::put('/blog/categories/{category}', fn () => 'update')->name('blog.categories.update');
    }
    if (! Route::has('settings.blog.update')) {
        Route::put('/settings/blog', fn () => 'update')->name('settings.blog.update');
    }

    // Announcements routes
    if (! Route::has('announcements.index')) {
        Route::get('/announcements', fn () => 'index')->name('announcements.index');
    }
    if (! Route::has('announcements.create')) {
        Route::get('/announcements/create', fn () => 'create')->name('announcements.create');
    }
    if (! Route::has('announcements.store')) {
        Route::post('/announcements', fn () => 'store')->name('announcements.store');
    }
    if (! Route::has('announcements.update')) {
        Route::put('/announcements/{announcement}', fn () => 'update')->name('announcements.update');
    }

    // Contacts routes
    if (! Route::has('contacts.index')) {
        Route::get('/contacts', fn () => 'index')->name('contacts.index');
    }
    if (! Route::has('contacts.reply')) {
        Route::post('/contacts/{contact}/reply', fn () => 'reply')->name('contacts.reply');
    }
    if (! Route::has('contacts.status')) {
        Route::patch('/contacts/{contact}/status', fn () => 'status')->name('contacts.status');
    }

    // FAQ routes
    if (! Route::has('faq.items.index')) {
        Route::get('/faq/items', fn () => 'index')->name('faq.items.index');
    }
    if (! Route::has('faq.items.create')) {
        Route::get('/faq/items/create', fn () => 'create')->name('faq.items.create');
    }
    if (! Route::has('faq.items.store')) {
        Route::post('/faq/items', fn () => 'store')->name('faq.items.store');
    }
    if (! Route::has('faq.items.update')) {
        Route::put('/faq/items/{item}', fn () => 'update')->name('faq.items.update');
    }
    if (! Route::has('faq.categories.index')) {
        Route::get('/faq/categories', fn () => 'index')->name('faq.categories.index');
    }
    if (! Route::has('faq.categories.create')) {
        Route::get('/faq/categories/create', fn () => 'create')->name('faq.categories.create');
    }
    if (! Route::has('faq.categories.store')) {
        Route::post('/faq/categories', fn () => 'store')->name('faq.categories.store');
    }
    if (! Route::has('faq.categories.update')) {
        Route::put('/faq/categories/{cat}', fn () => 'update')->name('faq.categories.update');
    }

    // Testimonials routes
    if (! Route::has('testimonials.index')) {
        Route::get('/testimonials', fn () => 'index')->name('testimonials.index');
    }
    if (! Route::has('testimonials.create')) {
        Route::get('/testimonials/create', fn () => 'create')->name('testimonials.create');
    }
    if (! Route::has('testimonials.store')) {
        Route::post('/testimonials', fn () => 'store')->name('testimonials.store');
    }
    if (! Route::has('testimonials.update')) {
        Route::put('/testimonials/{item}', fn () => 'update')->name('testimonials.update');
    }

    // Slider routes
    if (! Route::has('slider.index')) {
        Route::get('/slider', fn () => 'index')->name('slider.index');
    }
    if (! Route::has('slider.create')) {
        Route::get('/slider/create', fn () => 'create')->name('slider.create');
    }
    if (! Route::has('slider.store')) {
        Route::post('/slider', fn () => 'store')->name('slider.store');
    }
    if (! Route::has('slider.update')) {
        Route::put('/slider/{slider}', fn () => 'update')->name('slider.update');
    }

    // Newsletter routes
    if (! Route::has('newsletter.subscribers.index')) {
        Route::get('/newsletter/subscribers', fn () => 'index')->name('newsletter.subscribers.index');
    }
    if (! Route::has('newsletter.subscribers.create')) {
        Route::get('/newsletter/subscribers/create', fn () => 'create')->name('newsletter.subscribers.create');
    }
    if (! Route::has('newsletter.subscribers.store')) {
        Route::post('/newsletter/subscribers', fn () => 'store')->name('newsletter.subscribers.store');
    }
    if (! Route::has('newsletter.subscribers.update')) {
        Route::put('/newsletter/subscribers/{item}', fn () => 'update')->name('newsletter.subscribers.update');
    }

    // Reviews routes
    if (! Route::has('reviews.index')) {
        Route::get('/reviews', fn () => 'index')->name('reviews.index');
    }
    if (! Route::has('reviews.update')) {
        Route::put('/reviews/{review}', fn () => 'update')->name('reviews.update');
    }

    // Size Guides routes
    if (! Route::has('size_guides.index')) {
        Route::get('/size-guides', fn () => 'index')->name('size_guides.index');
    }
    if (! Route::has('size_guides.create')) {
        Route::get('/size-guides/create', fn () => 'create')->name('size_guides.create');
    }
    if (! Route::has('size_guides.store')) {
        Route::post('/size-guides', fn () => 'store')->name('size_guides.store');
    }
    if (! Route::has('size_guides.update')) {
        Route::put('/size-guides/{guide}', fn () => 'update')->name('size_guides.update');
    }

    // Locations routes
    if (! Route::has('locations.countries.index')) {
        Route::get('/locations/countries', fn () => 'index')->name('locations.countries.index');
    }
    if (! Route::has('locations.countries.create')) {
        Route::get('/locations/countries/create', fn () => 'create')->name('locations.countries.create');
    }
    if (! Route::has('locations.countries.store')) {
        Route::post('/locations/countries', fn () => 'store')->name('locations.countries.store');
    }
    if (! Route::has('locations.countries.update')) {
        Route::put('/locations/countries/{c}', fn () => 'update')->name('locations.countries.update');
    }
    if (! Route::has('locations.states.index')) {
        Route::get('/locations/states', fn () => 'index')->name('locations.states.index');
    }
    if (! Route::has('locations.states.create')) {
        Route::get('/locations/states/create', fn () => 'create')->name('locations.states.create');
    }
    if (! Route::has('locations.states.store')) {
        Route::post('/locations/states', fn () => 'store')->name('locations.states.store');
    }
    if (! Route::has('locations.states.update')) {
        Route::put('/locations/states/{s}', fn () => 'update')->name('locations.states.update');
    }
    if (! Route::has('locations.cities.index')) {
        Route::get('/locations/cities', fn () => 'index')->name('locations.cities.index');
    }
    if (! Route::has('locations.cities.create')) {
        Route::get('/locations/cities/create', fn () => 'create')->name('locations.cities.create');
    }
    if (! Route::has('locations.cities.store')) {
        Route::post('/locations/cities', fn () => 'store')->name('locations.cities.store');
    }
    if (! Route::has('locations.cities.update')) {
        Route::put('/locations/cities/{city}', fn () => 'update')->name('locations.cities.update');
    }

    // Payments routes
    if (! Route::has('payments.index')) {
        Route::get('/payments', fn () => 'index')->name('payments.index');
    }
    if (! Route::has('payments.settings')) {
        Route::get('/payments/settings', fn () => 'settings')->name('payments.settings');
    }
    if (! Route::has('payments.update_status')) {
        Route::post('/payments/{payment}/status', fn () => 'status')->name('payments.update_status');
    }

    // Marketplace routes
    if (! Route::has('marketplace.stores.index')) {
        Route::get('/marketplace/stores', fn () => 'index')->name('marketplace.stores.index');
    }
    if (! Route::has('marketplace.stores.create')) {
        Route::get('/marketplace/stores/create', fn () => 'create')->name('marketplace.stores.create');
    }
    if (! Route::has('marketplace.stores.store')) {
        Route::post('/marketplace/stores', fn () => 'store')->name('marketplace.stores.store');
    }
    if (! Route::has('marketplace.stores.update')) {
        Route::put('/marketplace/stores/{store}', fn () => 'update')->name('marketplace.stores.update');
    }
    if (! Route::has('marketplace.withdrawals.index')) {
        Route::get('/marketplace/withdrawals', fn () => 'index')->name('marketplace.withdrawals.index');
    }
    if (! Route::has('marketplace.withdrawals.update')) {
        Route::put('/marketplace/withdrawals/{w}', fn () => 'update')->name('marketplace.withdrawals.update');
    }

    // Ecommerce routes
    if (! Route::has('ecommerce.products.index')) {
        Route::get('/ecommerce/products', fn () => 'index')->name('ecommerce.products.index');
    }
    if (! Route::has('ecommerce.products.create')) {
        Route::get('/ecommerce/products/create', fn () => 'create')->name('ecommerce.products.create');
    }
    if (! Route::has('ecommerce.products.store')) {
        Route::post('/ecommerce/products', fn () => 'store')->name('ecommerce.products.store');
    }
    if (! Route::has('ecommerce.products.update')) {
        Route::put('/ecommerce/products/{product}', fn () => 'update')->name('ecommerce.products.update');
    }
    if (! Route::has('ecommerce.categories.index')) {
        Route::get('/ecommerce/categories', fn () => 'index')->name('ecommerce.categories.index');
    }
    if (! Route::has('ecommerce.categories.create')) {
        Route::get('/ecommerce/categories/create', fn () => 'create')->name('ecommerce.categories.create');
    }
    if (! Route::has('ecommerce.categories.store')) {
        Route::post('/ecommerce/categories', fn () => 'store')->name('ecommerce.categories.store');
    }
    if (! Route::has('ecommerce.categories.update')) {
        Route::put('/ecommerce/categories/{cat}', fn () => 'update')->name('ecommerce.categories.update');
    }
    if (! Route::has('ecommerce.brands.index')) {
        Route::get('/ecommerce/brands', fn () => 'index')->name('ecommerce.brands.index');
    }
    if (! Route::has('ecommerce.brands.create')) {
        Route::get('/ecommerce/brands/create', fn () => 'create')->name('ecommerce.brands.create');
    }
    if (! Route::has('ecommerce.brands.store')) {
        Route::post('/ecommerce/brands', fn () => 'store')->name('ecommerce.brands.store');
    }
    if (! Route::has('ecommerce.brands.update')) {
        Route::put('/ecommerce/brands/{b}', fn () => 'update')->name('ecommerce.brands.update');
    }
    if (! Route::has('ecommerce.discounts.index')) {
        Route::get('/ecommerce/discounts', fn () => 'index')->name('ecommerce.discounts.index');
    }
    if (! Route::has('ecommerce.discounts.create')) {
        Route::get('/ecommerce/discounts/create', fn () => 'create')->name('ecommerce.discounts.create');
    }
    if (! Route::has('ecommerce.discounts.store')) {
        Route::post('/ecommerce/discounts', fn () => 'store')->name('ecommerce.discounts.store');
    }
    if (! Route::has('ecommerce.discounts.update')) {
        Route::put('/ecommerce/discounts/{d}', fn () => 'update')->name('ecommerce.discounts.update');
    }
    if (! Route::has('ecommerce.orders.index')) {
        Route::get('/ecommerce/orders', fn () => 'index')->name('ecommerce.orders.index');
    }
    if (! Route::has('ecommerce.orders.show')) {
        Route::get('/ecommerce/orders/{order}', fn () => 'show')->name('ecommerce.orders.show');
    }
    if (! Route::has('ecommerce.orders.update_status')) {
        Route::post('/ecommerce/orders/{order}/status', fn () => 'status')->name('ecommerce.orders.update_status');
    }
    if (! Route::has('ecommerce.orders.update_payment_status')) {
        Route::post('/ecommerce/orders/{order}/payment-status', fn () => 'status')->name('ecommerce.orders.update_payment_status');
    }

    // Media routes
    if (! Route::has('media.index')) {
        Route::get('/media', fn () => 'index')->name('media.index');
    }

    // Members routes
    if (! Route::has('members.index')) {
        Route::get('/members', fn () => 'index')->name('members.index');
    }
    if (! Route::has('members.create')) {
        Route::get('/members/create', fn () => 'create')->name('members.create');
    }
    if (! Route::has('members.store')) {
        Route::post('/members', fn () => 'store')->name('members.store');
    }
    if (! Route::has('members.update')) {
        Route::put('/members/{member}', fn () => 'update')->name('members.update');
    }
});

test('blog plugin views render correctly', function () {
    $table = [
        'id' => 'blog-posts-table',
        'schema' => ['columns' => [], 'filters' => [], 'actions' => [], 'defaultSort' => '-id', 'perPageOptions' => [10]],
        'rows' => [],
        'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 10, 'total' => 0, 'from' => null, 'to' => null],
        'state' => ['search' => '', 'filter' => [], 'sort' => '-id', 'page' => 1, 'per_page' => 10],
    ];

    $indexHtml = Blade::render('@include("blog::posts.index", ["table" => $table])', ['table' => $table]);
    expect($indexHtml)
        ->toContain('Criar Post')
        ->toContain('data-table-id="blog-posts-table"');

    $createHtml = Blade::render('@include("blog::posts.create", ["categories" => []])');
    expect($createHtml)
        ->toContain('name="title"')
        ->toContain('name="slug"')
        ->toContain('name="seo_title"');

    $post = [
        'id' => 5,
        'title' => 'Meu Artigo de Tecnologia',
        'slug' => 'meu-artigo-tech',
        'description' => 'Resumo do artigo',
        'content' => '<p>Conteúdo</p>',
        'status' => 'published',
        'is_featured' => true,
    ];

    $editHtml = Blade::render('@include("blog::posts.edit", ["post" => $post, "categories" => []])', ['post' => $post]);
    expect($editHtml)
        ->toContain('Meu Artigo de Tecnologia')
        ->toContain('meu-artigo-tech');

    $settingsHtml = Blade::render('@include("blog::settings", ["settings" => [], "pages" => []])');
    expect($settingsHtml)
        ->toContain('Configurações do Blog')
        ->toContain('name="blog_page"');
});

test('contacts plugin views render correctly', function () {
    $table = [
        'id' => 'contacts-table',
        'schema' => ['columns' => [], 'filters' => [], 'actions' => [], 'defaultSort' => '-id', 'perPageOptions' => [10]],
        'rows' => [],
        'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 10, 'total' => 0, 'from' => null, 'to' => null],
        'state' => ['search' => '', 'filter' => [], 'sort' => '-id', 'page' => 1, 'per_page' => 10],
    ];

    $indexHtml = Blade::render('@include("contacts::index", ["table" => $table, "stats" => ["total" => 10, "unread" => 2]])', [
        'table' => $table,
        'stats' => ['total' => 10, 'unread' => 2],
    ]);
    expect($indexHtml)
        ->toContain('Contatos')
        ->toContain('data-table-id="contacts-table"');

    $contact = [
        'id' => 12,
        'name' => 'Carlos Pereira',
        'email' => 'carlos@empresa.com',
        'phone' => '11988887777',
        'subject' => 'Dúvida sobre orçamento corporativo',
        'content' => 'Gostaria de saber os valores para um plano anual de 50 licenças.',
        'status' => 'new',
        'created_at' => now()->toIso8601String(),
    ];

    $showHtml = Blade::render('@include("contacts::show", ["contact" => $contact, "messages" => []])', ['contact' => $contact]);
    expect($showHtml)
        ->toContain('Carlos Pereira')
        ->toContain('carlos@empresa.com')
        ->toContain('Dúvida sobre orçamento corporativo')
        ->toContain('Responder ao Remetente');
});

test('faq plugin views render correctly', function () {
    $table = [
        'id' => 'faq-items-table',
        'schema' => ['columns' => [], 'filters' => [], 'actions' => [], 'defaultSort' => '-id', 'perPageOptions' => [10]],
        'rows' => [],
        'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 10, 'total' => 0, 'from' => null, 'to' => null],
        'state' => ['search' => '', 'filter' => [], 'sort' => '-id', 'page' => 1, 'per_page' => 10],
    ];

    $indexHtml = Blade::render('@include("faq::faq-items.index", ["table" => $table])', ['table' => $table]);
    expect($indexHtml)
        ->toContain('Perguntas Frequentes')
        ->toContain('data-table-id="faq-items-table"');

    $createHtml = Blade::render('@include("faq::faq-items.form", ["categories" => []])');
    expect($createHtml)
        ->toContain('name="question"')
        ->toContain('name="answer"');
});

test('slider plugin views render correctly', function () {
    $slider = [
        'id' => 1,
        'name' => 'Slider Home',
        'key' => 'home-slider',
        'description' => 'Banner principal da página inicial',
        'status' => 'published',
        'items' => [
            ['title' => 'Promoção de Verão', 'link' => 'https://example.com/summer', 'image' => '/storage/banner1.jpg'],
        ],
    ];

    $sliderEditHtml = Blade::render('@include("slider::edit", ["slider" => $slider])', ['slider' => $slider]);
    expect($sliderEditHtml)
        ->toContain('Slider Home')
        ->toContain('home-slider')
        ->toContain('Promoção de Verão');
});

test('members plugin views render correctly', function () {
    $table = [
        'id' => 'members-table',
        'schema' => ['columns' => [], 'filters' => [], 'actions' => [], 'defaultSort' => '-id', 'perPageOptions' => [10]],
        'rows' => [],
        'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 10, 'total' => 0, 'from' => null, 'to' => null],
        'state' => ['search' => '', 'filter' => [], 'sort' => '-id', 'page' => 1, 'per_page' => 10],
    ];

    $membersIndex = Blade::render('@include("members::admin.index", ["table" => $table])', ['table' => $table]);
    expect($membersIndex)->toContain(trans_fb('members.create_member', 'Novo Membro'));

    $member = [
        'id' => 10,
        'name' => 'João Vendedor',
        'email' => 'joao@loja.com',
        'phone' => '11977776666',
        'is_active' => true,
    ];

    $memberEdit = Blade::render('@include("members::admin.edit", ["member" => $member])', ['member' => $member]);
    expect($memberEdit)
        ->toContain('João Vendedor')
        ->toContain('joao@loja.com');
});
