<?php

use App\Models\Page;
use Frnkln\Forms\Fields\Field;
use Frnkln\Forms\FormAbstract;
use Frnkln\Forms\Sections\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Blueprints\Models\Blueprint;
use Plugins\Blueprints\Registries\EntityRegistry;
use Plugins\Blueprints\Registries\LocalBlueprintRegistry;
use Plugins\Blueprints\Services\BlueprintsManager;
use Plugins\Members\Models\Member;

uses(RefreshDatabase::class);

test('EntityRegistry auto-discovers member entity from members plugin manifesto', function () {
    $registry = app(EntityRegistry::class);
    $registry->discover();

    expect($registry->has('member'))->toBeTrue()
        ->and($registry->get('member')['model'])->toBe(Member::class);
});

test('LocalBlueprintRegistry registers and hydrates code-based blueprints', function () {
    $localRegistry = app(LocalBlueprintRegistry::class);

    $localRegistry->register([
        'slug' => 'test_code_blueprint',
        'title' => 'Code Blueprint',
        'placement' => 'sidebar_bottom',
        'rules' => [
            [
                ['subject' => 'model_name', 'operator' => '==', 'value' => 'member'],
            ],
        ],
        'fields' => [
            [
                'name' => 'member_badge',
                'label' => 'Badge Name',
                'type' => 'text',
                'is_required' => true,
            ],
            [
                'name' => 'is_vip',
                'label' => 'VIP Member',
                'type' => 'switch',
                'is_required' => false,
            ],
        ],
    ]);

    $all = $localRegistry->all();
    expect($all->has('test_code_blueprint'))->toBeTrue();

    $blueprint = $all->get('test_code_blueprint');
    expect($blueprint)->toBeInstanceOf(Blueprint::class)
        ->and($blueprint->title)->toBe('Code Blueprint')
        ->and($blueprint->rules)->toHaveCount(1)
        ->and($blueprint->fields)->toHaveCount(2);
});

test('BlueprintsManager resolves applicable local blueprints for entity', function () {
    $localRegistry = app(LocalBlueprintRegistry::class);
    $localRegistry->register([
        'slug' => 'member_extra_details',
        'title' => 'Member Extra Details',
        'placement' => 'main_bottom',
        'rules' => [
            [
                ['subject' => 'model_name', 'operator' => '==', 'value' => 'member'],
            ],
        ],
        'fields' => [
            [
                'name' => 'document_id',
                'label' => 'Document ID',
                'type' => 'text',
                'is_required' => true,
            ],
        ],
    ]);

    $manager = app(BlueprintsManager::class);
    $applicable = $manager->getApplicableBlueprints('member');

    expect($applicable->pluck('slug')->all())->toContain('member_extra_details');
});

test('BlueprintsManager compiles validation rules dynamically for request', function () {
    $localRegistry = app(LocalBlueprintRegistry::class);
    $localRegistry->register([
        'slug' => 'member_verification',
        'title' => 'Verification',
        'rules' => [
            [
                ['subject' => 'model_name', 'operator' => '==', 'value' => 'member'],
            ],
        ],
        'fields' => [
            [
                'name' => 'passport_number',
                'label' => 'Passport',
                'type' => 'text',
                'is_required' => true,
            ],
            [
                'name' => 'notes',
                'label' => 'Notes',
                'type' => 'textarea',
                'is_required' => false,
            ],
        ],
    ]);

    $manager = app(BlueprintsManager::class);
    $rules = $manager->getValidationRules('member');

    expect($rules)->toHaveKey('blueprints.passport_number')
        ->and($rules['blueprints.passport_number'])->toContain('required')
        ->and($rules)->toHaveKey('blueprints.notes')
        ->and($rules['blueprints.notes'])->toContain('nullable');
});

test('saveValues and getValuesForModel work seamlessly with code-based blueprint fields', function () {
    $localRegistry = app(LocalBlueprintRegistry::class);
    $localRegistry->register([
        'slug' => 'member_profile_code_bp',
        'title' => 'Member Profile Code BP',
        'rules' => [
            [
                ['subject' => 'model_name', 'operator' => '==', 'value' => 'member'],
            ],
        ],
        'fields' => [
            [
                'name' => 'favorite_color',
                'label' => 'Favorite Color',
                'type' => 'text',
                'is_required' => false,
            ],
        ],
    ]);

    $member = Member::create([
        'name' => 'John Doe',
        'email' => 'john.doe@example.com',
        'password' => bcrypt('password'),
    ]);

    $manager = app(BlueprintsManager::class);
    $manager->saveValues($member, [
        'favorite_color' => 'Navy Blue',
    ]);

    $retrieved = $manager->getValuesForModel($member);
    expect($retrieved)->toHaveKey('favorite_color')
        ->and($retrieved['favorite_color'])->toBe('Navy Blue');

    // Test fluent trait
    expect($member->getBlueprint('favorite_color'))->toBe('Navy Blue');
});

test('FormAbstract automatically injects applicable Blueprint sections', function () {
    $localRegistry = app(LocalBlueprintRegistry::class);
    $localRegistry->register([
        'slug' => 'page_extra_section',
        'title' => 'Extra SEO Meta',
        'placement' => 'sidebar_bottom',
        'rules' => [
            [
                ['subject' => 'model_name', 'operator' => '==', 'value' => 'page'],
            ],
        ],
        'fields' => [
            [
                'name' => 'meta_keywords',
                'label' => 'Meta Keywords',
                'type' => 'text',
                'is_required' => false,
            ],
        ],
    ]);

    $page = Page::create([
        'title' => 'Test Page',
        'slug' => 'test-page',
    ]);

    $testForm = new class extends FormAbstract
    {
        public function sections(): array
        {
            return [
                Section::make('main_section')->title('Main')->fields([
                    Field::make('title')->required(),
                ]),
            ];
        }
    };

    $testForm->forModel($page, 'page');
    $formArray = $testForm->toArray();

    $sectionTitles = array_column($formArray['schema']['sections'], 'title');
    expect($sectionTitles)->toContain('Extra SEO Meta');

    // Verify validation rules include the injected blueprint field
    expect($testForm->rules())->toHaveKey('meta_keywords');
});
