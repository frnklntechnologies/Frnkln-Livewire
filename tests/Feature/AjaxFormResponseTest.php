<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Route::middleware('web')->group(function () {
        Route::post('/_ajax-form-test/success', fn () => back()->with('success', 'Salvo com sucesso.'));
        Route::post('/_ajax-form-test/error', fn () => back()->with('error', 'Falhou.'));
        Route::post('/_ajax-form-test/errors', fn () => back()->withErrors(['email' => 'E-mail inválido.'])->withInput());
        Route::post('/_ajax-form-test/extra', fn () => back()->with('success', 'Chave criada.')->with('new_api_key', 'abc'));
        Route::post('/_ajax-form-test/elsewhere', fn () => redirect('/_ajax-form-test/destination')->with('success', 'Criado.'));
        Route::post('/_ajax-form-test/validate', function (Request $request) {
            $request->validate(['name' => 'required']);

            return back()->with('success', 'Ok.');
        });
        Route::post('/_ajax-form-test/json-branch', fn (Request $request) => $request->expectsJson()
            ? response()->json(['id' => 1])
            : redirect('/_ajax-form-test/created')->with('success', 'Criado.'));
    });

    // The same headers resources/dashboard/js/lib/ajax-form.js sends: a browser-like form post plus the marker.
    $this->ajax = ['X-Ajax-Form' => '1', 'Accept' => 'text/html,application/xhtml+xml', 'Referer' => url('/_ajax-form-test/page')];
});

test('validation errors from validate() become a 422 with the field errors', function () {
    $this->withHeaders($this->ajax)->post('/_ajax-form-test/validate', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name')
        ->assertSessionMissing('errors');
});

test('controllers keep their classic redirect branch instead of their json api branch', function () {
    $this->withHeaders($this->ajax)->post('/_ajax-form-test/json-branch')
        ->assertOk()
        ->assertJson(['message' => 'Criado.', 'redirect' => url('/_ajax-form-test/created')]);
});

test('the dashboard layout opts every form into background submission and keeps logout native', function () {
    $this->actingAs(User::factory()->create());

    $html = $this->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->toContain('<body data-ajax-scope')
        ->and($html)->toMatch('#<form method="POST" action="[^"]*/logout"[^>]*data-no-ajax#');
});

test('a flash redirect becomes json with the toast message and the flash is not kept for the next page', function () {
    $this->withHeaders($this->ajax)->post('/_ajax-form-test/success')
        ->assertOk()
        ->assertExactJson(['message' => 'Salvo com sucesso.', 'type' => 'success', 'redirect' => url('/_ajax-form-test/page')])
        ->assertSessionMissing('success');
});

test('error flashes become danger toasts', function () {
    $this->withHeaders($this->ajax)->post('/_ajax-form-test/error')
        ->assertOk()
        ->assertJson(['message' => 'Falhou.', 'type' => 'danger']);
});

test('errors put in the session become a 422 response with the field errors', function () {
    $this->withHeaders($this->ajax)->post('/_ajax-form-test/errors', ['email' => 'x'])
        ->assertUnprocessable()
        ->assertJson(['message' => 'E-mail inválido.', 'errors' => ['email' => ['E-mail inválido.']]])
        ->assertSessionMissing('errors');
});

test('extra flash data keeps the session and asks for a real page load', function () {
    $this->withHeaders($this->ajax)->post('/_ajax-form-test/extra')
        ->assertOk()
        ->assertExactJson(['redirect' => url('/_ajax-form-test/page'), 'reload' => true])
        ->assertSessionHas('new_api_key', 'abc')
        ->assertSessionHas('success', 'Chave criada.');
});

test('the redirect target is reported so the script can follow redirects to other pages', function () {
    $this->withHeaders($this->ajax)->post('/_ajax-form-test/elsewhere')
        ->assertOk()
        ->assertJson(['redirect' => url('/_ajax-form-test/destination')]);
});

test('regular form posts keep the classic redirect', function () {
    $this->withHeaders(['Referer' => url('/_ajax-form-test/page')])->post('/_ajax-form-test/success')
        ->assertRedirect(url('/_ajax-form-test/page'))
        ->assertSessionHas('success', 'Salvo com sucesso.');
});

describe('general settings', function () {
    beforeEach(function () {
        Permission::firstOrCreate(['name' => 'settings.general', 'guard_name' => 'web']);
        $this->admin = User::factory()->create();
        $this->admin->givePermissionTo('settings.general');
        Setting::setValue('general.default_locale', 'pt_BR');
        Setting::setValue('general.layout_style', 'sidebar');
        Setting::setValue('general.admin_title', 'Painel');
        Setting::clearRuntimeCache();

        $this->payload = [
            'admin_title' => 'Painel',
            'timezone' => 'America/Sao_Paulo',
            'default_locale' => 'pt_BR',
            'enable_locale_selector' => '1',
            'layout_style' => 'sidebar',
        ];
    });

    test('saving settings that do not affect the whole panel stays on the page', function () {
        $this->actingAs($this->admin)->withHeaders($this->ajax)
            ->put(route('settings.general.update'), $this->payload)
            ->assertOk()
            ->assertJsonMissingPath('reload')
            ->assertJson(['type' => 'success']);
    });

    test('changing the panel language asks for a full reload', function () {
        $this->actingAs($this->admin)->withHeaders($this->ajax)
            ->put(route('settings.general.update'), [...$this->payload, 'default_locale' => 'en'])
            ->assertOk()
            ->assertJson(['reload' => true]);
    });
});

test('settings pages opt their forms into background saving without inline flash alerts', function () {
    Permission::firstOrCreate(['name' => 'blog.manage', 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->givePermissionTo('blog.manage');

    $html = $this->actingAs($admin)->withSession(['success' => 'Configuracoes salvas agora'])
        ->get(route('settings.blog'))
        ->assertOk()
        ->assertSee('data-ajax-forms', false)
        ->getContent();

    // Only the layout's toast shows the flash message.
    expect(substr_count($html, 'Configuracoes salvas agora'))->toBe(1);
});

test('plugin settings pages render the flash message only as a toast', function (string $routeName, string $permission) {
    Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    $admin = User::factory()->create();
    $admin->givePermissionTo($permission);

    $html = $this->actingAs($admin)->withSession(['success' => 'Mensagem unica do flash'])
        ->get(route($routeName))
        ->assertOk()
        ->getContent();

    expect(substr_count($html, 'Mensagem unica do flash'))->toBe(1);
})->with([
    'blueprints' => ['settings.blueprints', 'blueprints.settings.view'],
    'slider' => ['settings.slider', 'slider.settings.view'],
]);
