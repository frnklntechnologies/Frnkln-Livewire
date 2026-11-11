<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ViewErrorBag;

beforeEach(function () {
    // Authenticate a user with mock permissions for testing
    $user = new User([
        'id' => 1,
        'name' => 'Admin Test',
        'email' => 'admin@test.com',
    ]);
    $this->actingAs($user);
    Gate::before(fn () => true);
    view()->share('errors', new ViewErrorBag);

    // Register routes tested if not already declared
    if (! Route::has('users.create')) {
        Route::get('/users/create', fn () => 'create')->name('users.create');
    }
    if (! Route::has('roles.create')) {
        Route::get('/roles/create', fn () => 'create')->name('roles.create');
    }
    if (! Route::has('pages.create')) {
        Route::get('/pages/create', fn () => 'create')->name('pages.create');
    }
    if (! Route::has('menus.create')) {
        Route::get('/menus/create', fn () => 'create')->name('menus.create');
    }
    if (! Route::has('settings.smart-tables.update')) {
        Route::put('/settings/smart-tables', fn () => 'updated')->name('settings.smart-tables.update');
    }
    if (! Route::has('settings.general.update')) {
        Route::put('/settings/general', fn () => 'updated')->name('settings.general.update');
    }
    if (! Route::has('users.index')) {
        Route::get('/users', fn () => 'index')->name('users.index');
    }
    if (! Route::has('users.store')) {
        Route::post('/users', fn () => 'store')->name('users.store');
    }
    if (! Route::has('users.update')) {
        Route::put('/users/{user}', fn () => 'update')->name('users.update');
    }
    if (! Route::has('roles.index')) {
        Route::get('/roles', fn () => 'index')->name('roles.index');
    }
    if (! Route::has('roles.store')) {
        Route::post('/roles', fn () => 'store')->name('roles.store');
    }
    if (! Route::has('roles.update')) {
        Route::put('/roles/{role}', fn () => 'update')->name('roles.update');
    }
    if (! Route::has('pages.index')) {
        Route::get('/pages', fn () => 'index')->name('pages.index');
    }
    if (! Route::has('pages.store')) {
        Route::post('/pages', fn () => 'store')->name('pages.store');
    }
    if (! Route::has('pages.update')) {
        Route::put('/pages/{page}', fn () => 'update')->name('pages.update');
    }
});

test('dashboard view renders header, customize button and empty or cards state', function () {
    $html = Blade::render('@include("dashboard::pages.dashboard", ["canCustomize" => true, "pluginCards" => []])');

    expect($html)
        ->toContain('Painel')
        ->toContain('Personalizar Painel')
        ->toContain('Nenhum card disponível.');
});

test('platform users index view renders header, create action and smart table', function () {
    $table = [
        'id' => 'users-table',
        'schema' => [
            'columns' => [
                ['name' => 'name', 'label' => 'Nome', 'type' => 'text', 'sortable' => true, 'searchable' => true, 'hidden' => false],
            ],
            'filters' => [],
            'actions' => [],
            'defaultSort' => '-id',
            'perPageOptions' => [10, 25],
        ],
        'rows' => [
            ['id' => 1, 'name' => 'John Doe'],
        ],
        'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 10, 'total' => 1, 'from' => 1, 'to' => 1],
        'state' => ['search' => '', 'filter' => [], 'sort' => '-id', 'page' => 1, 'per_page' => 10],
    ];

    $html = Blade::render('@include("dashboard::pages.platform.users.index", ["table" => $table])', ['table' => $table]);

    expect($html)
        ->toContain('Usuários')
        ->toContain('John Doe')
        ->toContain('data-table-id="users-table"');
});

test('platform roles and audit-logs views render correctly', function () {
    $emptyTable = [
        'id' => 'test-table',
        'schema' => ['columns' => [], 'filters' => [], 'actions' => [], 'defaultSort' => '-id', 'perPageOptions' => [10]],
        'rows' => [],
        'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 10, 'total' => 0, 'from' => null, 'to' => null],
        'state' => ['search' => '', 'filter' => [], 'sort' => '-id', 'page' => 1, 'per_page' => 10],
    ];

    $rolesHtml = Blade::render('@include("dashboard::pages.platform.roles.index", ["table" => $emptyTable])', ['emptyTable' => $emptyTable]);
    $auditHtml = Blade::render('@include("dashboard::pages.platform.audit-logs.index", ["table" => $emptyTable])', ['emptyTable' => $emptyTable]);

    expect($rolesHtml)
        ->toContain('Funções')
        ->toContain('data-table-id="test-table"');

    expect($auditHtml)
        ->toContain('Logs de Auditoria')
        ->toContain('data-table-id="test-table"');
});

test('pages and menus views render correctly', function () {
    $emptyTable = [
        'id' => 'pages-table',
        'schema' => ['columns' => [], 'filters' => [], 'actions' => [], 'defaultSort' => '-id', 'perPageOptions' => [10]],
        'rows' => [],
        'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 10, 'total' => 0, 'from' => null, 'to' => null],
        'state' => ['search' => '', 'filter' => [], 'sort' => '-id', 'page' => 1, 'per_page' => 10],
    ];

    $pagesHtml = Blade::render('@include("dashboard::pages.pages.index", ["table" => $emptyTable])', ['emptyTable' => $emptyTable]);
    $menusHtml = Blade::render('@include("dashboard::pages.menus.index", ["table" => $emptyTable])', ['emptyTable' => $emptyTable]);

    expect($pagesHtml)
        ->toContain('Páginas')
        ->toContain('data-table-id="pages-table"');

    expect($menusHtml)
        ->toContain('Menus')
        ->toContain('data-table-id="pages-table"');
});

test('notifications index view renders notifications list and counter', function () {
    $notifications = [
        'data' => [
            [
                'id' => 'notif-1',
                'title' => 'Novo Pedido Recebido',
                'body' => 'O pedido #104 foi pago com sucesso.',
                'created_at' => now()->toIso8601String(),
                'read_at' => null,
            ],
        ],
        'total' => 1,
        'current_page' => 1,
        'last_page' => 1,
    ];

    $html = Blade::render('@include("dashboard::pages.notifications.index", [
        "notifications" => $notifications,
        "unreadCount" => 1,
    ])', ['notifications' => $notifications]);

    expect($html)
        ->toContain('Central de Notificações')
        ->toContain('Novo Pedido Recebido')
        ->toContain('O pedido #104 foi pago com sucesso.');
});

test('smart-tables settings view renders Form B components with radio pagination and switches', function () {
    $settings = [
        'pagination_type' => 'numbers',
        'show_column_visibility' => true,
        'show_export_button' => true,
        'enable_edit_lock' => true,
    ];

    $html = Blade::render('@include("dashboard::pages.settings.smart-tables", ["settings" => $settings])', ['settings' => $settings]);

    expect($html)
        ->toContain('SmartTables')
        ->toContain('Tipo de Paginação')
        ->toContain('Visibilidade de Colunas')
        ->toContain('Botão de Exportação')
        ->toContain('Bloqueio de Edição Concorrente')
        ->toContain('Salvar Alterações');
});

test('smart-table respects column visibility and export button feature toggles', function () {
    $tableData = [
        'id' => 'test-table',
        'schema' => [
            'columns' => [
                ['name' => 'id', 'label' => 'ID'],
                ['name' => 'title', 'label' => 'Title'],
            ],
            'filters' => [],
            'actions' => [],
            'defaultSort' => '-id',
            'perPageOptions' => [10, 25],
        ],
        'rows' => [],
        'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => 0, 'from' => null, 'to' => null],
        'state' => ['search' => '', 'filter' => [], 'sort' => '-id', 'page' => 1, 'per_page' => 15],
    ];

    // Case 1: Disabled
    Setting::setValue('tables.show_column_visibility', false);
    Setting::setValue('tables.show_export_button', false);
    Setting::clearRuntimeCache();

    $htmlDisabled = Blade::render('<x-smart-table :payload="$table" />', ['table' => $tableData]);
    expect($htmlDisabled)
        ->not->toContain('title="Exibir/Ocultar Colunas"')
        ->not->toContain('Exportar');

    // Case 2: Enabled
    Setting::setValue('tables.show_column_visibility', true);
    Setting::setValue('tables.show_export_button', true);
    Setting::clearRuntimeCache();

    $htmlEnabled = Blade::render('<x-smart-table :payload="$table" />', ['table' => $tableData]);
    expect($htmlEnabled)
        ->toContain('Exibir/Ocultar Colunas')
        ->toContain('Exportar');
});

test('platform users create and edit views render with publish card and form inputs', function () {
    $roles = [
        ['id' => 1, 'name' => 'Super Admin'],
        ['id' => 2, 'name' => 'Editor'],
    ];

    $createHtml = Blade::render('@include("dashboard::pages.platform.users.create", ["roles" => $roles])', ['roles' => $roles]);
    expect($createHtml)
        ->toContain('name="name"')
        ->toContain('name="email"')
        ->toContain('name="phone"')
        ->toContain('name="password"')
        ->toContain('name="password_confirmation"')
        ->toContain('Super Admin');

    $user = [
        'id' => 2,
        'name' => 'Jane Smith',
        'email' => 'jane@example.com',
        'phone' => '11999999999',
        'is_active' => true,
    ];

    $editHtml = Blade::render('@include("dashboard::pages.platform.users.edit", ["user" => $user, "roles" => $roles, "currentRole" => "Editor"])', [
        'user' => $user,
        'roles' => $roles,
    ]);
    expect($editHtml)
        ->toContain('Jane Smith')
        ->toContain('jane@example.com')
        ->toContain('name="is_active"');
});

test('platform roles create and edit views render with permission cards matrix', function () {
    $availablePermissions = [
        [
            'id' => 'cms',
            'label' => 'CMS & Conteúdo',
            'permissions' => [
                [
                    'id' => 'pages',
                    'label' => 'Páginas',
                    'items' => ['pages.index', 'pages.create', 'pages.edit', 'pages.delete'],
                ],
            ],
        ],
    ];

    $createHtml = Blade::render('@include("dashboard::pages.platform.roles.create", ["availablePermissions" => $availablePermissions])', [
        'availablePermissions' => $availablePermissions,
    ]);
    expect($createHtml)
        ->toContain('CMS')
        ->toContain('Páginas')
        ->toContain('pages.index')
        ->toContain('name="is_default"');

    $role = [
        'id' => 3,
        'name' => 'Editor de Notícias',
        'description' => 'Responsável por postagens',
        'is_default' => false,
        'permissions' => ['pages.index', 'pages.create'],
    ];

    $editHtml = Blade::render('@include("dashboard::pages.platform.roles.edit", ["role" => $role, "availablePermissions" => $availablePermissions])', [
        'role' => $role,
        'availablePermissions' => $availablePermissions,
    ]);
    expect($editHtml)
        ->toContain('Editor de Notícias')
        ->toContain('Responsável por postagens')
        ->toContain('CMS');
});

test('pages create and edit views render with slug input, faq schema and publishing card', function () {
    $createHtml = Blade::render('@include("dashboard::pages.pages.create")');
    expect($createHtml)
        ->toContain('name="title"')
        ->toContain('name="slug"')
        ->toContain('name="description"')
        ->toContain('name="content"')
        ->toContain('name="status"')
        ->toContain('name="template"');

    $page = [
        'id' => 10,
        'title' => 'Quem Somos',
        'slug' => 'quem-somos',
        'description' => 'Sobre nossa empresa',
        'content' => '<p>Conteúdo da página</p>',
        'status' => 'published',
        'template' => 'default',
        'faq_schema' => [
            ['question' => 'Onde estamos?', 'answer' => 'São Paulo'],
        ],
    ];

    $editHtml = Blade::render('@include("dashboard::pages.pages.edit", ["page" => $page])', ['page' => $page]);
    expect($editHtml)
        ->toContain('Quem Somos')
        ->toContain('quem-somos')
        ->toContain('Sobre nossa empresa');
});

test('settings general view renders Form B tabs, layout options and switches', function () {
    $settings = [
        'admin_title' => 'Meu Portal Admin',
        'admin_email' => ['admin@portal.com'],
        'timezone' => 'America/Sao_Paulo',
        'default_locale' => 'pt_BR',
        'enable_locale_selector' => true,
        'enable_visual_builder' => true,
        'default_visual_builder' => false,
        'layout_style' => 'sidebar',
        'auth_layout' => 'split',
        'error_reporting' => false,
        'enable_idle_timeout' => true,
        'idle_timeout_minutes' => 30,
    ];
    $timezones = ['America/Sao_Paulo', 'UTC', 'Europe/London'];
    $locales = [
        ['code' => 'pt_BR', 'label' => 'Português (Brasil)'],
        ['code' => 'en', 'label' => 'English'],
    ];

    $html = Blade::render('@include("dashboard::pages.settings.general", [
        "settings" => $settings,
        "timezones" => $timezones,
        "locales" => $locales,
    ])', [
        'settings' => $settings,
        'timezones' => $timezones,
        'locales' => $locales,
    ]);

    expect($html)
        ->toContain('Configurações Gerais')
        ->toContain('Aparência do Admin')
        ->toContain('admin@portal.com')
        ->toContain('America/Sao_Paulo')
        ->toContain('Português (Brasil)')
        ->toContain('Barra Lateral')
        ->toMatch('/(Dividido|Split)/')
        ->toContain('Salvar Alterações');
});

test('toast group renders the own stacked component with default bottom right position and allows custom positioning', function () {
    // 1. Default position: 'bottom right'
    $defaultHtml = Blade::render('<x-ui.toast-group />');
    expect($defaultHtml)
        ->toContain('x-data="toastGroup(')
        ->toContain('x-on:toast-show.document="add($event.detail)"')
        ->toContain('bottom right')
        ->not->toContain('<ui-toast')
        ->not->toContain('flux');

    // 2. Custom position in component
    $customHtml = Blade::render('<x-ui.toast-group position="top right" />');
    expect($customHtml)->toContain('top right');

    // 3. Custom position via config
    config(['frnkln.toast.position' => 'top center']);
    expect(Blade::render('<x-ui.toast-group />'))->toContain('top center');

    // Reset config
    config(['frnkln.toast.position' => 'bottom right']);
});

test('edit lock banner renders alert with semantic structure and takeover button for admins', function () {
    $lockData = [
        'user_id' => 999,
        'user_name' => 'Andre Franklin',
    ];

    $html = Blade::render('<x-edit-lock-banner :type="$type" :id="$id" :lock="$lock" />', [
        'type' => 'pages',
        'id' => 1,
        'lock' => $lockData,
    ]);

    expect($html)
        ->toContain('Bloqueio de Concorrência')
        ->toContain('Andre Franklin')
        ->toContain('data-slot="alert-title"')
        ->toContain('data-slot="alert-description"')
        ->toContain('col-start-2')
        ->toContain('Forçar Desbloqueio');
});

test('api settings blade page renders successfully with cards, drawer and alert dialog', function () {
    $html = view('dashboard::pages.settings.api', [
        'enabled' => true,
        'defaultRateLimit' => 60,
        'apiKeys' => [
            [
                'id' => 1,
                'name' => 'Mobile App',
                'key_prefix' => 'frk_live_abc123',
                'scopes' => ['*'],
                'allowed_ips' => [],
                'rate_limit' => 60,
                'is_active' => true,
                'is_expired' => false,
                'last_used_at' => null,
                'last_used_ip' => null,
                'expires_at' => null,
                'created_at' => now()->toIso8601String(),
                'created_by' => 'Admin User',
            ],
        ],
        'availableScopes' => [
            ['id' => '*', 'name' => 'Acesso Total', 'description' => 'Acesso total.'],
            ['id' => 'pages:read', 'name' => 'Páginas (Leitura)', 'description' => 'Leitura de páginas.'],
        ],
        'appUrl' => 'http://localhost:8000',
    ])->render();

    expect($html)
        ->toContain('Configurações de API')
        ->toContain('Ativar Acesso à API')
        ->toContain('Chaves de API')
        ->toContain('Mobile App')
        ->toContain('frk_live_abc123')
        ->toContain('REST API v1');
});
