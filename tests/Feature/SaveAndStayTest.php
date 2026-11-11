<?php

use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
    foreach (['pages.view', 'pages.create', 'pages.edit'] as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }

    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');
    $this->admin->givePermissionTo(['pages.view', 'pages.create', 'pages.edit']);
});

test('save button submits the after-save choice and offers both options', function () {
    $html = Blade::render('<form><x-save-button label="Criar Página" /></form>');

    expect($html)
        ->toContain('name="_after_save"')
        ->toContain("choose('stay')")
        ->toContain("choose('exit')")
        ->toContain('Criar Página')
        ->toContain(__('common.save_and_exit'))
        ->toContain(__('common.continue_editing'))
        ->toContain(__('common.back_to_listing'));
});

test('publish card renders the split save button', function () {
    $html = Blade::render('<form><x-publish-card submit-label="Salvar Post" cancel-href="/back" /></form>');

    expect($html)->toContain('name="_after_save"')->toContain('Salvar Post');
});

test('creating with stay opens the new record edit page', function () {
    $this->actingAs($this->admin)->post(route('pages.store'), [
        'title' => 'Ficar na Página', 'slug' => 'ficar', 'template' => 'default', 'status' => 'published',
        '_after_save' => 'stay',
    ])->assertRedirect(route('pages.edit', Page::where('slug', 'ficar')->firstOrFail()));
});

test('creating with exit returns to the listing', function () {
    $this->actingAs($this->admin)->post(route('pages.store'), [
        'title' => 'Sair da Página', 'slug' => 'sair', 'template' => 'default', 'status' => 'published',
        '_after_save' => 'exit',
    ])->assertRedirect(route('pages.index'));
});

test('updating honors the after-save choice', function (string $choice, string $routeName) {
    $page = Page::create(['title' => 'Original', 'slug' => 'original', 'template' => 'default', 'status' => 'published']);

    $response = $this->actingAs($this->admin)->put(route('pages.update', $page), [
        'title' => 'Atualizada', 'slug' => 'original', 'template' => 'default', 'status' => 'published',
        '_after_save' => $choice,
    ]);

    $response->assertRedirect($routeName === 'pages.edit' ? route('pages.edit', $page) : route('pages.index'))
        ->assertSessionHas('success');
})->with([
    'stay' => ['stay', 'pages.edit'],
    'exit' => ['exit', 'pages.index'],
]);

test('every CRUD form uses the split save button', function (string $view) {
    expect(file_get_contents(base_path($view)))->toMatch('/<x-(save-button|publish-card)\b/');
})->with([
    'resources/dashboard/views/pages/pages/create.blade.php',
    'resources/dashboard/views/pages/pages/edit.blade.php',
    'resources/dashboard/views/pages/menus/form.blade.php',
    'resources/dashboard/views/pages/platform/roles/create.blade.php',
    'resources/dashboard/views/pages/platform/roles/edit.blade.php',
    'resources/dashboard/views/pages/platform/users/create.blade.php',
    'resources/dashboard/views/pages/platform/users/edit.blade.php',
    'resources/plugins/blog/resources/views/posts/create.blade.php',
    'resources/plugins/blog/resources/views/posts/edit.blade.php',
    'resources/plugins/blog/resources/views/categories/create.blade.php',
    'resources/plugins/blog/resources/views/categories/edit.blade.php',
    'resources/plugins/blueprints/resources/views/partials/form.blade.php',
    'resources/plugins/faq/resources/views/faq-categories/form.blade.php',
    'resources/plugins/faq/resources/views/faq-items/form.blade.php',
    'resources/plugins/members/resources/views/admin/create.blade.php',
    'resources/plugins/members/resources/views/admin/edit.blade.php',
    'resources/plugins/slider/resources/views/create.blade.php',
    'resources/plugins/slider/resources/views/edit.blade.php',
]);
