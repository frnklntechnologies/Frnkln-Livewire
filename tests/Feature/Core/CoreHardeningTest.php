<?php

use Frnkln\Dashboard\Contracts\DashboardWidgetInterface;
use Frnkln\Dashboard\WidgetAbstract;
use Frnkln\Facades\DashboardWidget;
use Frnkln\Facades\PanelSection;
use Frnkln\Facades\Setting;
use Frnkln\Plugins\Facades\Hook;
use Frnkln\Support\PanelSections\PanelSectionItem;
use Frnkln\Support\Paths;
use Frnkln\Support\UploadSecurityGuard;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;

test('frnkln standard columns blueprint macro creates required schema attributes', function () {
    expect(Blueprint::hasMacro('frnklnStandardColumns'))->toBeTrue();

    Schema::dropIfExists('test_standard_columns');
    Schema::create('test_standard_columns', function (Blueprint $table) {
        $table->id();
        $table->frnklnStandardColumns();
    });

    expect(Schema::hasColumns('test_standard_columns', [
        'id', 'uuid', 'created_at', 'updated_at', 'deleted_at', 'created_by', 'updated_by',
    ]))->toBeTrue();

    Schema::dropIfExists('test_standard_columns');
});

test('paths assertInsideDirectory confines target path within allowed root', function () {
    $allowed = base_path('resources');
    $inside = base_path('resources/views');

    expect(Paths::assertInsideDirectory($inside, $allowed))->toBeString();

    expect(function () use ($allowed) {
        Paths::assertInsideDirectory(base_path('../../etc/passwd'), $allowed);
    })->toThrow(InvalidArgumentException::class);
});

test('upload security guard blocks forbidden extensions and permits valid files', function () {
    $phpFile = UploadedFile::fake()->create('malicious.php', 10);
    expect(function () use ($phpFile) {
        UploadSecurityGuard::validate($phpFile);
    })->toThrow(InvalidArgumentException::class);

    $safePng = UploadedFile::fake()->image('avatar.png');
    expect(UploadSecurityGuard::validate($safePng, ['image/png']))->toBeTrue();
});

test('hook manager provides error boundary isolation so failing listener does not crash execution', function () {
    Hook::addAction('test.resilient_action', function () {
        throw new RuntimeException('Intentional hook crash');
    });

    $executed = false;
    Hook::addAction('test.resilient_action', function () use (&$executed) {
        $executed = true;
    });

    // Should not throw
    Hook::action('test.resilient_action');
    expect($executed)->toBeTrue();

    Hook::removeAction('test.resilient_action');
});

test('panel section manager registers and serializes authorized sections and items', function () {
    PanelSection::section('ecommerce_test')
        ->setTitle('E-Commerce')
        ->setIcon('IconShoppingBag')
        ->setPriority(15)
        ->registerItem(
            PanelSectionItem::make('products')
                ->setTitle('Products')
                ->setIcon('IconBox')
                ->setUrl('/admin/ecommerce/products')
                ->setPriority(10)
        );

    $sections = PanelSection::getSections();
    $ecommerce = collect($sections)->firstWhere('id', 'ecommerce_test');

    expect($ecommerce)->not->toBeNull();
    expect($ecommerce['title'])->toBe('E-Commerce');
    expect($ecommerce['items'])->toHaveCount(1);
    expect($ecommerce['items'][0]['id'])->toBe('products');
});

test('dashboard widget manager registers and serializes authorized modular widgets', function () {
    $mockWidget = new class extends WidgetAbstract implements DashboardWidgetInterface
    {
        protected string $id = 'test_sales_widget';

        protected string $title = 'Sales Overview';

        protected string $component = 'SalesOverviewWidget';

        public function getData(): array
        {
            return ['revenue' => 15000];
        }
    };

    DashboardWidget::registerWidget($mockWidget);

    $widgets = DashboardWidget::getWidgets();
    $found = collect($widgets)->firstWhere('id', 'test_sales_widget');

    expect($found)->not->toBeNull();
    expect($found['component'])->toBe('SalesOverviewWidget');
    expect($found['data']['revenue'])->toBe(15000);
});

test('setting facade operates with memory caching and default values', function () {
    Setting::set('test.core_hardened_key', 'core_value_123');

    expect(Setting::get('test.core_hardened_key'))->toBe('core_value_123');
    expect(Setting::get('test.non_existent_key', 'fallback'))->toBe('fallback');

    Setting::forget('test.core_hardened_key');
});
