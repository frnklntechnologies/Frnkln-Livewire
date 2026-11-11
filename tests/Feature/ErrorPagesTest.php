<?php

use App\Models\User;

test('404 not found page renders error view for web requests', function () {
    $response = $this->get('/non-existent-page-url-12345');

    $response->assertStatus(404);
});

test('403 forbidden renders error page or redirects', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/app/platform/users');

    expect($response->status())->toBeIn([302, 403]);
});

test('404 for api routes returns json', function () {
    $response = $this->getJson('/api/non-existent-endpoint');

    $response->assertStatus(404);
});

test('error translation keys are defined in pt_BR and en', function () {
    $statusCodes = [400, 401, 403, 404, 419, 429, 500, 503];

    app()->setLocale('pt_BR');
    foreach ($statusCodes as $code) {
        expect(__('errors.'.$code.'.title'))->not->toBe('errors.'.$code.'.title')
            ->and(__('errors.'.$code.'.description'))->not->toBe('errors.'.$code.'.description');
    }
    expect(__('errors.back_to_home'))->toBe('Voltar para o Início')
        ->and(__('errors.go_back'))->toBe('Voltar à página anterior');

    app()->setLocale('en');
    foreach ($statusCodes as $code) {
        expect(__('errors.'.$code.'.title'))->not->toBe('errors.'.$code.'.title')
            ->and(__('errors.'.$code.'.description'))->not->toBe('errors.'.$code.'.description');
    }
    expect(__('errors.back_to_home'))->toBe('Back to Home')
        ->and(__('errors.go_back'))->toBe('Go back to previous page');
});

test('blade error views compile without errors', function () {
    $views = ['400', '401', '403', '404', '419', '429', '500', '503'];

    foreach ($views as $view) {
        $rendered = view('errors.'.$view)->render();
        expect($rendered)->toContain($view)
            ->and($rendered)->toContain('<!DOCTYPE html>');
    }
});
