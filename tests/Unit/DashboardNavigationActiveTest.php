<?php

use App\Services\DashboardNavigationService;
use Illuminate\Http\Request;

function navActiveService(string $path): DashboardNavigationService
{
    app()->instance('request', Request::create('/'.$path));

    return app(DashboardNavigationService::class);
}

it('marks only the dashboard item active on the root route', function () {
    $service = navActiveService('admin');

    expect($service->isActive('/admin', 'admin'))->toBeTrue()
        ->and($service->isActive('#', 'admin'))->toBeFalse()
        ->and($service->isActive('', 'admin'))->toBeFalse()
        ->and($service->isActive('/admin/analytics', 'admin'))->toBeFalse()
        ->and($service->isActive('/admin/blog/posts', 'admin'))->toBeFalse();
});

it('matches nested paths on segment boundaries', function () {
    $service = navActiveService('admin/blog/posts/create');

    expect($service->isActive('/admin/blog/posts', 'admin'))->toBeTrue()
        ->and($service->isActive('/admin', 'admin'))->toBeFalse()
        ->and($service->isActive('/admin/blog/po', 'admin'))->toBeFalse();
});

it('marks only the most specific sibling active (Widgets, not Themes, on the widgets page)', function () {
    $siblings = ['/admin/themes', '/admin/themes/widgets', '/admin/menus'];

    $service = navActiveService('admin/themes/widgets');
    expect($service->isActiveAmong('/admin/themes/widgets', $siblings, 'admin'))->toBeTrue()
        ->and($service->isActiveAmong('/admin/themes', $siblings, 'admin'))->toBeFalse()
        ->and($service->isActiveAmong('/admin/menus', $siblings, 'admin'))->toBeFalse();

    // Other pages under /themes (e.g. the screenshot route) still light Themes.
    $service = navActiveService('admin/themes');
    expect($service->isActiveAmong('/admin/themes', $siblings, 'admin'))->toBeTrue()
        ->and($service->isActiveAmong('/admin/themes/widgets', $siblings, 'admin'))->toBeFalse();
});

test('formatTitle keeps already-translated labels that contain dots', function () {
    $service = app(DashboardNavigationService::class);

    expect($service->formatTitle('Robots.txt'))->toBe('Robots.txt')
        ->and($service->formatTitle('Editor Robots.txt'))->toBe('Editor Robots.txt')
        ->and($service->formatTitle('unknown.plugin.title'))->toBe('Plugin')
        ->and($service->formatTitle('unknown.plugin.label'))->toBe('Label');
});
