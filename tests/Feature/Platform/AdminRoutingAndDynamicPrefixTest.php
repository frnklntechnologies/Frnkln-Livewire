<?php

use Frnkln\Support\Helpers;
use Illuminate\Support\Facades\Config;

test('default admin prefix is admin when CMS_ADMIN_DIR is not configured', function () {
    Config::set('frnkln.admin_dir', null);

    expect(Helpers::adminPrefix())->toBe('admin');
    expect(Helpers::adminDir('contacts'))->toBe('admin/contacts');
    expect(Helpers::adminUrl('contacts'))->toContain('/admin/contacts');
});

test('helpers dynamically resolve custom admin prefix and reserved slugs', function () {
    Config::set('frnkln.admin_dir', 'app');

    expect(Helpers::adminPrefix())->toBe('app');
    expect(Helpers::adminDir('contacts'))->toBe('app/contacts');

    $reserved = Helpers::reservedSlugs();
    expect($reserved)->toContain('app', 'login', 'register', 'api');

    $pattern = Helpers::reservedSlugsPattern();
    expect(preg_match('/'.$pattern.'/', 'app'))->toBe(0);
    expect(preg_match('/'.$pattern.'/', 'login'))->toBe(0);
    expect(preg_match('/'.$pattern.'/', 'pagina-sobre-nos'))->toBe(1);
});
