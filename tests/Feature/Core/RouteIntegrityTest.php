<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

/**
 * @return array<string, string> Absolute path => contents of every dashboard/plugin Blade view.
 */
function routeAuditBladeViews(): array
{
    $views = [];

    foreach (['resources/dashboard', 'resources/plugins'] as $root) {
        foreach (File::allFiles(base_path($root)) as $file) {
            $path = str_replace('\\', '/', $file->getPathname());

            if (str_ends_with($path, '.blade.php')) {
                $views[$path] = $file->getContents();
            }
        }
    }

    return $views;
}

it('points every route at an existing controller method', function () {
    $broken = [];

    foreach (Route::getRoutes() as $route) {
        $action = $route->getActionName();

        if ($action === 'Closure' || ! str_contains($action, '@')) {
            continue;
        }

        [$class, $method] = explode('@', $action);

        if (! class_exists($class) || ! method_exists($class, $method)) {
            $broken[] = $route->methods()[0].' '.$route->uri().' -> '.$action;
        }
    }

    expect($broken)->toBe([]);
});

it('does not pass numeric ids to uuid-bound update routes in edit views', function () {
    $offenders = [];

    foreach (routeAuditBladeViews() as $path => $contents) {
        if (preg_match('/route\(\s*\'[^\']+\.(update|edit)\'\s*,\s*\$\w*Id\b/', $contents)) {
            $offenders[] = basename(dirname($path)).'/'.basename($path);
        }
    }

    expect($offenders)->toBe([]);
});

it('does not use raw submit buttons in admin views so the standard loading state applies', function () {
    // Link-style and menu-item submit buttons (logout, locale, resend) are not action buttons.
    $allowed = [
        'components/builder/renderer.blade.php', 'pages/plugins/index.blade.php', 'components/ui/', '/members/',
        'contact-form.blade.php', 'language-switcher.blade.php', 'user-menu-content.blade.php',
        'account/profile.blade.php', 'auth/lock-screen.blade.php', 'auth/verify-email.blade.php',
    ];
    $offenders = [];

    foreach (routeAuditBladeViews() as $path => $contents) {
        if (collect($allowed)->contains(fn (string $part) => str_contains($path, $part))) {
            continue;
        }

        if (preg_match('/<button\b[^>]*type="submit"/', $contents)) {
            $offenders[] = basename($path);
        }
    }

    expect($offenders)->toBe([]);
});
