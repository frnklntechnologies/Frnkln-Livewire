<?php

use App\Services\EmailTemplateRegistry;

test('all core email templates load their default content from external views', function () {
    $templates = EmailTemplateRegistry::getCoreTemplates();

    expect($templates)->not->toBeEmpty();

    foreach ($templates as $slug => $def) {
        expect($def)->toHaveKeys(['name', 'slug', 'description', 'category', 'default_content', 'variables']);
        expect($def['default_content'])->not->toBeEmpty();
        expect($def['slug'])->toBe($slug);
    }
});

test('email template registry find returns matching template by slug or name', function () {
    $bySlug = EmailTemplateRegistry::find('global-header');
    expect($bySlug)->not->toBeNull();
    expect($bySlug['name'])->toBe('Global Header');

    $byName = EmailTemplateRegistry::find('Forgot Password');
    expect($byName)->not->toBeNull();
    expect($byName['slug'])->toBe('forgot-password');
});

test('email template registry loadDefaultContent caches content in memory', function () {
    $headerContent1 = EmailTemplateRegistry::loadDefaultContent('global-header');
    $headerContent2 = EmailTemplateRegistry::loadDefaultContent('global-header');

    expect($headerContent1)->toBe($headerContent2);
    expect($headerContent1)->toContain('{{ site_name }}');
});
