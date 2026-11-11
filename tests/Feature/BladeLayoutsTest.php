<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Blade;

test('app logo and icon render correctly in blade', function () {
    $iconHtml = Blade::render('<x-app-logo-icon class="size-6 text-primary" />');
    $logoHtml = Blade::render('<x-app-logo />');

    expect($iconHtml)
        ->toContain('viewBox="0 0 321 294"')
        ->toContain('app-logo-fx');

    expect($logoHtml)
        ->toContain('app-logo-fx')
        ->toContain('font-semibold');
});

test('dashboard favicon uses the favicon uploaded in theme settings and falls back to the default icons', function () {
    expect(Blade::render('<x-favicon />'))->toContain('href="/favicon.ico"');

    Setting::setValue('theme.favicon', '/storage/media/meu-favicon.png');
    Setting::clearRuntimeCache();

    expect(Blade::render('<x-favicon />'))
        ->toContain('<link rel="icon" href="'.url('/storage/media/meu-favicon.png').'"')
        ->not->toContain('/favicon.ico');
});

test('header breadcrumb renders hierarchy correctly', function () {
    $breadcrumbs = [
        ['title' => 'Blog', 'href' => '/dashboard/blog'],
        ['title' => 'Artigos', 'href' => '/dashboard/blog/posts'],
        ['title' => 'Editar Artigo', 'href' => null],
    ];

    $html = Blade::render('<x-app-header-breadcrumb :breadcrumbs="$breadcrumbs" />', [
        'breadcrumbs' => $breadcrumbs,
    ]);

    expect($html)
        ->toContain('Blog')
        ->toContain('/dashboard/blog')
        ->toContain('Artigos')
        ->toContain('Editar Artigo')
        ->toContain('aria-current="page"');
});

test('theme toggle and language switcher render properly', function () {
    $themeHtml = Blade::render('<x-theme-toggle />');
    $langHtml = Blade::render('<x-language-switcher :show-label="false" />');

    expect($themeHtml)
        ->toContain('Alternar Tema')
        ->toContain('$store.appearance.set(\'dark\')');

    expect($langHtml)
        ->toContain('Selecionar Idioma')
        ->toContain(route('locale.update'));
});

test('nav search renders with keyboard shortcuts and modal', function () {
    $searchSidebarHtml = Blade::render('<x-nav-search variant="sidebar" />');
    $searchHeaderHtml = Blade::render('<x-nav-search variant="header" />');

    expect($searchSidebarHtml)
        ->toContain('Buscar no sistema...')
        ->toContain('⌘')
        ->toContain('x-teleport="body"');

    expect($searchHeaderHtml)
        ->toContain('data-tooltip="Buscar no sistema (Ctrl+K)"')
        ->not->toContain('<span>⌘</span>K');
});

test('admin title setting is dynamically reflected in logo and layouts', function () {
    Setting::setValue('general.admin_title', 'Meu Portal Customizado');

    $logoHtml = Blade::render('<x-app-logo />');
    expect($logoHtml)->toContain('Meu Portal Customizado');

    $authHtml = Blade::render('<x-layouts.auth title="Login" />');
    expect($authHtml)->toContain('Login — Meu Portal Customizado');

    $user = User::factory()->make(['name' => 'Tester', 'email' => 't@t.com']);
    $this->actingAs($user);
    $appHtml = Blade::render('<x-layouts.app title="Dashboard" />');
    expect($appHtml)->toContain('Dashboard — Meu Portal Customizado');
});

test('auth layout renders in card and split modes', function () {
    $cardHtml = Blade::render(
        '<x-layouts.auth layout="card" title="Entrar no Sistema" description="Digite suas credenciais">'.
            '<form><input type="email" /></form>'.
        '</x-layouts.auth>'
    );

    $splitHtml = Blade::render(
        '<x-layouts.auth layout="split" title="Criar Conta">'.
            '<form><input type="text" /></form>'.
        '</x-layouts.auth>'
    );

    expect($cardHtml)
        ->toContain('Entrar no Sistema')
        ->toContain('Digite suas credenciais')
        ->toContain('max-w-md');

    expect($splitHtml)
        ->toContain('Criar Conta')
        ->toContain('lg:grid-cols-2');
});

test('app layout renders main shell and components', function () {
    $user = User::factory()->make([
        'name' => 'Franklin Developer',
        'email' => 'admin@frnkln.test',
    ]);
    $this->actingAs($user);

    $html = Blade::render(
        '<x-layouts.app title="Painel">'.
            '<div class="container py-6 px-4 mx-auto">Conteúdo da Página</div>'.
        '</x-layouts.app>'
    );

    expect($html)
        ->toContain('Painel —')
        ->toContain('Franklin Developer')
        ->toContain('Conteúdo da Página')
        ->toContain('container py-6 px-4 mx-auto');
});

test('app layout derives page title from last breadcrumb when title is missing', function () {
    $this->actingAs(User::factory()->make(['name' => 'Tester', 'email' => 't@t.com']));

    $html = Blade::render('<x-layouts.app :breadcrumbs="$breadcrumbs" />', [
        'breadcrumbs' => [
            ['title' => 'Blog', 'href' => '#'],
            ['title' => 'Categorias Teste', 'href' => '/admin/blog/categories'],
        ],
    ]);

    expect($html)->toMatch('/<title>Categorias Teste\s.+<\/title>/u');
});
