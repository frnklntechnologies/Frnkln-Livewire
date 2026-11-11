<?php

use Frnkln\Plugins\Facades\Hook;
use Frnkln\Plugins\Hooks\HookManager;
use Illuminate\Support\HtmlString;

test('HookManager can register and trigger action hooks', function () {
    $manager = new HookManager;
    $called = false;
    $receivedData = null;

    $manager->addAction('custom.action', function ($data) use (&$called, &$receivedData) {
        $called = true;
        $receivedData = $data;
    });

    $manager->action('custom.action', 'test-value');

    expect($called)->toBeTrue();
    expect($receivedData)->toBe('test-value');
});

test('HookManager respects priority for filters', function () {
    $manager = new HookManager;

    // High priority number runs later
    $manager->addFilter('modify.string', function ($str) {
        return $str.' [Priority 30]';
    }, 30);

    // Low priority number runs earlier
    $manager->addFilter('modify.string', function ($str) {
        return $str.' [Priority 10]';
    }, 10);

    $result = $manager->filter('modify.string', 'Base');

    expect($result)->toBe('Base [Priority 10] [Priority 30]');
});

test('Hook Facade works properly in application context', function () {
    Hook::addFilter('test.facade.filter', function ($val) {
        return $val * 2;
    });

    $res = Hook::filter('test.facade.filter', 21);

    expect($res)->toBe(42);
});

test('HookManager can remove action and filter listeners', function () {
    $manager = new HookManager;
    $count = 0;

    $cb1 = function () use (&$count) {
        $count++;
    };
    $cb2 = function () use (&$count) {
        $count += 2;
    };

    $manager->addAction('test.remove.action', $cb1);
    $manager->addAction('test.remove.action', $cb2);

    expect($manager->hasAction('test.remove.action'))->toBeTrue();

    // Remove specific callback
    $manager->removeAction('test.remove.action', $cb1);
    $manager->action('test.remove.action');
    expect($count)->toBe(2);

    // Remove all callbacks for hook
    $manager->removeAction('test.remove.action');
    expect($manager->hasAction('test.remove.action'))->toBeFalse();

    // Filter removal
    $manager->addFilter('test.remove.filter', fn ($v) => $v + 1);
    expect($manager->hasFilter('test.remove.filter'))->toBeTrue();
    $manager->removeFilter('test.remove.filter');
    expect($manager->hasFilter('test.remove.filter'))->toBeFalse();
    expect($manager->filter('test.remove.filter', 10))->toBe(10);
});

test('HookManager preserves Blade component stack when a slot throws during nested view rendering', function () {
    $manager = new HookManager;

    $manager->register('test.corrupting.slot', function () {
        // Calling view()->flushState() simulates what Illuminate\View\View::render()
        // does in its catch block when a nested view throws an exception.
        view()->flushState();
        throw new RuntimeException('Simulated nested view failure');
    });

    view()->startComponent(new HtmlString('<div>ok</div>'), []);
    $output = $manager->render('test.corrupting.slot');
    $renderedComponent = view()->renderComponent();

    expect($output)->toBe('');
    expect($renderedComponent)->toBe('<div>ok</div>');
});
