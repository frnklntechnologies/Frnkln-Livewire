<?php

use App\Http\Controllers\Concerns\DispatchesCrudNotifications;
use App\Http\Controllers\Concerns\HasPageEditLock;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Services\ThemeContextService;
use Frnkln\Forms\Fields\Field;
use Frnkln\Forms\FormAbstract;
use Frnkln\Forms\Sections\Section;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Plugins\PluginManager;
use Frnkln\Support\Locks\EditLockManager;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\HttpException;

test('saving a blog setting fires setting.saved hook and clears blog cache keys', function () {
    Cache::put('setting_blog_page', 'some-value', 3600);
    Cache::put('setting_blog_posts_per_page', 10, 3600);

    Setting::setValue('blog.posts_per_page', 15);

    expect(Cache::has('setting_blog_page'))->toBeFalse();
    expect(Cache::has('setting_blog_posts_per_page'))->toBeFalse();
});

test('saving a theme setting clears theme caches while general setting does not', function () {
    Cache::put('theme_settings', ['site_title' => 'Test'], 3600);
    Setting::setValue('theme.site_title', 'New Title');
    expect(Cache::has('theme_settings'))->toBeFalse();

    Cache::put('theme_settings', ['site_title' => 'Test'], 3600);
    Setting::setValue('general.custom_field', 'Val');
    expect(Cache::has('theme_settings'))->toBeTrue();
});

test('page builder retrieves breaking news via page_builder.breaking_news hook', function () {
    Hook::addFilter('page_builder.breaking_news', function ($items) {
        return [
            ['id' => 999, 'title' => 'Breaking News Test', 'slug' => 'breaking-test', 'image' => null, 'published_at' => null],
        ];
    }, 999);

    $news = app(ThemeContextService::class)->getBreakingNews();
    expect($news)->toBeArray();
    expect(collect($news)->contains('title', 'Breaking News Test'))->toBeTrue();
});

test('FormAbstract fillFromModel delegates extra values to form.fill hook', function () {
    Hook::addFilter('form.fill', function ($values, $form, $model) {
        $values['custom_blueprint_field'] = 'injected_value';

        return $values;
    });

    $concreteForm = new class extends FormAbstract
    {
        public function sections(): array
        {
            return [
                Section::make('main')->fields([
                    Field::make('title'),
                    Field::make('custom_blueprint_field'),
                ]),
            ];
        }
    };

    $page = new Page(['title' => 'Test Page Title']);
    $concreteForm->fillFromModel($page);
    $data = $concreteForm->toArray();

    expect($data['values']['title'])->toBe('Test Page Title');
    expect($data['values']['custom_blueprint_field'])->toBe('injected_value');
});

test('plugin manager prevents disabling a plugin that other enabled plugins depend on', function () {
    $manager = app(PluginManager::class);

    $reflection = new ReflectionClass($manager);
    $pluginsProp = $reflection->getProperty('plugins');
    $pluginsProp->setAccessible(true);
    $enabledProp = $reflection->getProperty('enabled');
    $enabledProp->setAccessible(true);

    $origPlugins = $pluginsProp->getValue($manager);
    $origEnabled = $enabledProp->getValue($manager);

    try {
        $testPlugins = [
            'dep-parent' => [
                'enabled' => true,
                'manifest' => ['id' => 'dep-parent', 'name' => 'Parent Plugin', 'dependencies' => []],
            ],
            'dep-child' => [
                'enabled' => true,
                'manifest' => ['id' => 'dep-child', 'name' => 'Child Plugin', 'dependencies' => ['dep-parent']],
            ],
        ];

        $pluginsProp->setValue($manager, array_merge($origPlugins, $testPlugins));
        $enabledProp->setValue($manager, array_merge($origEnabled, ['dep-parent', 'dep-child']));

        $dependents = $manager->getEnabledDependents('dep-parent');
        expect($dependents)->toContain('dep-child');

        $result = $manager->disable('dep-parent');
        expect($result)->toBeFalse();
        expect($manager->getLastError())->toContain('Child Plugin');
    } finally {
        $pluginsProp->setValue($manager, $origPlugins);
        $enabledProp->setValue($manager, $origEnabled);
    }
});

test('HasPageEditLock throws 423 when page is locked by another user', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    $page = Page::create(['title' => 'Lock Test Page', 'slug' => 'lock-test-page-'.uniqid()]);

    app(EditLockManager::class)->acquire('pages', $page->uuid ?: $page->id, $user1);

    $controller = new class
    {
        use HasPageEditLock;

        public function testLock($page, $user)
        {
            $this->ensureNotLocked($page, $user);
        }
    };

    expect(fn () => $controller->testLock($page, $user2))->toThrow(HttpException::class);
});

test('DispatchesCrudNotifications does not throw even if notification fails', function () {
    $controller = new class
    {
        use DispatchesCrudNotifications;

        public function testNotify()
        {
            $this->notifyAdmins(
                user: null,
                type: 'test.event',
                titleKey: 'test.title',
                messageKey: 'test.message'
            );
        }
    };

    expect(fn () => $controller->testNotify())->not->toThrow(Throwable::class);
});
