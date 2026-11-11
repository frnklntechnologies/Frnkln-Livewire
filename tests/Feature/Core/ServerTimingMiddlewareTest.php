<?php

use App\Http\Middleware\ServerTimingMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

it('adds a Server-Timing header with duration, query count and memory', function () {
    $response = (new ServerTimingMiddleware)->handle(Request::create('/'), function () {
        DB::select('select 1');

        return response('ok');
    });

    $header = $response->headers->get('Server-Timing');

    expect($header)->toMatch('/total;dur=[\d.]+/')
        ->and($header)->toContain('desc="1 queries"')
        ->and($header)->toMatch('/mem;desc="[\d.]+ MB"/');
});

it('registers the middleware only for the local environment', function () {
    $bootstrap = file_get_contents(base_path('bootstrap/app.php'));

    expect($bootstrap)->toContain("env('APP_ENV') === 'local'")
        ->and($bootstrap)->toContain('ServerTimingMiddleware::class');
});
