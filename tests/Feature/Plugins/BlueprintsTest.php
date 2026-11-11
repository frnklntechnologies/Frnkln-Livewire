<?php

use App\Models\Notification;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use Frnkln\Facades\PluginSlot;
use Frnkln\Forms\Fields\Field;
use Frnkln\Forms\FormAbstract;
use Frnkln\Forms\Sections\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Plugins\Blueprints\Models\Blueprint;
use Plugins\Blueprints\Registries\FieldTypeRegistry;
use Plugins\Blueprints\Services\BlueprintsManager;
use Plugins\Blueprints\Tables\BlueprintsTable;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();

    Permission::firstOrCreate(['name' => 'blueprints.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blueprints.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blueprints.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'blueprints.delete', 'guard_name' => 'web']);

    $this->user->givePermissionTo([
        'blueprints.view',
        'blueprints.create',
        'blueprints.edit',
        'blueprints.delete',
    ]);
});

test('unauthenticated users are redirected to login', function () {
    $this->get(route('blueprints.index'))->assertRedirect(route('login'));
    $this->get(route('blueprints.create'))->assertRedirect(route('login'));
    $this->post(route('blueprints.store'), [])->assertRedirect(route('login'));
});

test('unauthorized users without permissions receive 403 forbidden', function () {
    $guest = User::factory()->create();

    $this->actingAs($guest)->get(route('blueprints.index'))->assertForbidden();
    $this->actingAs($guest)->get(route('blueprints.create'))->assertForbidden();
    $this->actingAs($guest)->post(route('blueprints.store'), ['title' => 'Test'])->assertForbidden();
});

test('authorized users can view blueprints index with SmartTable payload', function () {
    $blueprint = Blueprint::create([
        'title' => 'Page Hero Settings',
        'slug' => 'page-hero-settings',
        'description' => 'Hero banner fields for pages',
        'status' => 'active',
        'placement' => 'main',
        'order' => 1,
    ]);

    expect($blueprint->uuid)->not->toBeEmpty();

    $response = $this->actingAs($this->user)->get(route('blueprints.index'));

    $response->assertOk();
    $response->assertViewIs('blueprints::index');
    $response->assertViewHas('table');
    expect($response->viewData('table')['rows'][0]['title'])->toBe('Page Hero Settings');
});

test('authorized users can view blueprints create page with location schema and field types', function () {
    $response = $this->actingAs($this->user)->get(route('blueprints.create'));

    $response->assertOk();
    $response->assertViewIs('blueprints::create');
    $response->assertViewHas('locationSchema');
    $response->assertViewHas('fieldTypes');
});

test('authorized users can create a new blueprint with rules, fields, and automatic UUID', function () {
    $payload = [
        'title' => 'Landing Page Addons',
        'slug' => 'landing-page-addons',
        'description' => 'Special fields for landing pages',
        'status' => 'active',
        'placement' => 'main',
        'order' => 5,
        'rules' => [
            [
                ['subject' => 'model_name', 'operator' => '==', 'value' => 'page'],
                ['subject' => 'page_template', 'operator' => '==', 'value' => 'landing'],
            ],
        ],
        'fields' => [
            [
                'name' => 'hero_headline',
                'label' => 'Hero Headline',
                'type' => 'text',
                'instructions' => 'Big bold statement',
                'is_required' => true,
                'order' => 0,
            ],
            [
                'name' => 'features_list',
                'label' => 'Features List',
                'type' => 'repeater',
                'order' => 1,
                'sub_fields' => [
                    [
                        'name' => 'feature_title',
                        'label' => 'Title',
                        'type' => 'text',
                        'order' => 0,
                    ],
                ],
            ],
        ],
    ];

    $response = $this->actingAs($this->user)->post(route('blueprints.store'), $payload);

    $adminDir = config('frnkln.admin_dir', 'dashboard');
    $response->assertRedirect("/{$adminDir}/blueprints");

    $this->assertDatabaseHas('blueprints', [
        'title' => 'Landing Page Addons',
        'slug' => 'landing-page-addons',
        'placement' => 'main',
    ]);

    $blueprint = Blueprint::where('slug', 'landing-page-addons')->first();
    expect($blueprint)->not->toBeNull();
    expect($blueprint->uuid)->not->toBeEmpty();
    expect($blueprint->rules)->toHaveCount(2);
    expect($blueprint->fields)->toHaveCount(2);

    $repeaterField = $blueprint->fields->firstWhere('type', 'repeater');
    expect($repeaterField->children)->toHaveCount(1);
    expect($repeaterField->children->first()->name)->toBe('feature_title');
});

test('authorized users can edit a blueprint and update its rules and fields', function () {
    $blueprint = Blueprint::create([
        'title' => 'Initial Title',
        'slug' => 'initial-title',
        'status' => 'draft',
        'placement' => 'sidebar',
        'order' => 1,
    ]);

    $response = $this->actingAs($this->user)->get(route('blueprints.edit', $blueprint));
    $response->assertOk();
    $response->assertViewIs('blueprints::edit');
    $response->assertViewHas('blueprint');
    $response->assertViewHas('locationSchema');
    $response->assertViewHas('fieldTypes');

    $updatePayload = [
        'title' => 'Updated Title',
        'slug' => 'updated-title',
        'status' => 'active',
        'placement' => 'main',
        'order' => 2,
        'rules' => [
            [
                ['subject' => 'model_name', 'operator' => '==', 'value' => 'user'],
            ],
        ],
        'fields' => [
            [
                'name' => 'bio_extra',
                'label' => 'Extra Bio',
                'type' => 'textarea',
                'order' => 0,
            ],
        ],
    ];

    $adminDir = config('frnkln.admin_dir', 'dashboard');
    $putResponse = $this->actingAs($this->user)->put(route('blueprints.update', $blueprint), $updatePayload);
    $putResponse->assertRedirect("/{$adminDir}/blueprints");

    $blueprint->refresh();
    expect($blueprint->title)->toBe('Updated Title');
    expect($blueprint->status)->toBe('active');
    expect($blueprint->placement)->toBe('main');
    expect($blueprint->rules)->toHaveCount(1);
    expect($blueprint->fields)->toHaveCount(1);
    expect($blueprint->fields->first()->name)->toBe('bio_extra');
});

test('authorized users can edit a blueprint with existing fields and preserve field identifiers', function () {
    $blueprint = Blueprint::create([
        'title' => 'Page Hero Settings',
        'slug' => 'page-hero-settings',
        'status' => 'active',
        'placement' => 'main',
        'order' => 1,
    ]);

    $field = $blueprint->fields()->create([
        'name' => 'hero_title',
        'label' => 'Hero Title',
        'type' => 'text',
        'order' => 0,
        'is_required' => true,
    ]);

    $response = $this->actingAs($this->user)->get(route('blueprints.edit', $blueprint));
    $response->assertOk();

    // Payload as emitted by frontend edit.tsx:
    $updatePayload = [
        'title' => 'Page Hero Settings Updated',
        'slug' => 'page-hero-settings',
        'status' => 'active',
        'placement' => 'main',
        'order' => 1,
        'rules' => [
            [
                ['subject' => 'model_name', 'operator' => '==', 'value' => 'page'],
            ],
        ],
        'fields' => [
            [
                'id' => $field->uuid,
                'uuid' => $field->uuid,
                'name' => 'hero_title',
                'label' => 'Hero Title Modified',
                'type' => 'text',
                'order' => 0,
                'is_required' => false,
            ],
            [
                'name' => 'hero_subtitle',
                'label' => 'Hero Subtitle',
                'type' => 'textarea',
                'order' => 1,
                'is_required' => false,
            ],
        ],
    ];

    $putResponse = $this->actingAs($this->user)->put(route('blueprints.update', $blueprint), $updatePayload);
    $adminDir = config('frnkln.admin_dir', 'dashboard');
    $putResponse->assertRedirect("/{$adminDir}/blueprints");

    $blueprint->refresh();
    expect($blueprint->title)->toBe('Page Hero Settings Updated')
        ->and($blueprint->fields)->toHaveCount(2);

    $updatedField = $blueprint->fields->firstWhere('name', 'hero_title');
    expect($updatedField)->not->toBeNull()
        ->and($updatedField->id)->toBe($field->id)
        ->and($updatedField->uuid)->toBe($field->uuid)
        ->and($updatedField->label)->toBe('Hero Title Modified')
        ->and($updatedField->is_required)->toBeFalse();
});

test('authorized users can toggle active status of a blueprint', function () {
    $blueprint = Blueprint::create([
        'title' => 'Toggle Me',
        'slug' => 'toggle-me',
        'status' => 'active',
        'placement' => 'main',
    ]);

    $response = $this->actingAs($this->user)->patch(route('blueprints.toggle', $blueprint));
    $response->assertStatus(302);

    $blueprint->refresh();
    expect($blueprint->status)->toBe('draft');

    $this->actingAs($this->user)->patch(route('blueprints.toggle', $blueprint));
    $blueprint->refresh();
    expect($blueprint->status)->toBe('active');
});

test('authorized users can delete a blueprint and associated rules and fields', function () {
    $blueprint = Blueprint::create([
        'title' => 'To Delete',
        'slug' => 'to-delete',
        'status' => 'active',
        'placement' => 'main',
    ]);

    $blueprint->rules()->create([
        'rule_group' => 0,
        'subject' => 'model_name',
        'operator' => '==',
        'value' => 'page',
    ]);

    $blueprint->fields()->create([
        'name' => 'temp_field',
        'label' => 'Temp Field',
        'type' => 'text',
    ]);

    $response = $this->actingAs($this->user)->delete(route('blueprints.destroy', $blueprint));

    $adminDir = config('frnkln.admin_dir', 'dashboard');
    $response->assertRedirect("/{$adminDir}/blueprints");

    $this->assertDatabaseMissing('blueprints', ['id' => $blueprint->id]);
    $this->assertDatabaseMissing('blueprint_rules', ['blueprint_id' => $blueprint->id]);
    $this->assertDatabaseMissing('blueprint_fields', ['blueprint_id' => $blueprint->id]);
});

test('creating a blueprint logs audit entry and sends notification', function () {
    $payload = [
        'title' => 'Audit & Notify Test',
        'slug' => 'audit-notify-test',
        'status' => 'active',
        'placement' => 'main',
        'fields' => [
            [
                'name' => 'extra_info',
                'label' => 'Extra Info',
                'type' => 'text',
            ],
        ],
    ];

    $this->actingAs($this->user)->post(route('blueprints.store'), $payload);

    $blueprint = Blueprint::where('slug', 'audit-notify-test')->first();
    expect($blueprint)->not->toBeNull();

    // Check Audit Log
    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $this->user->id,
        'event' => 'created',
        'auditable_type' => Blueprint::class,
        'auditable_id' => $blueprint->id,
    ]);

    // Check Notification
    $this->assertDatabaseHas('notifications', [
        'type' => 'content.blueprints.created',
        'plugin' => 'blueprints',
        'entity_type' => Blueprint::class,
        'entity_id' => $blueprint->id,
    ]);
});

test('updating a blueprint logs audit entry and sends notification', function () {
    $blueprint = Blueprint::create([
        'title' => 'Original Blueprint',
        'slug' => 'original-blueprint',
        'status' => 'draft',
        'placement' => 'main',
    ]);

    $updatePayload = [
        'title' => 'Renamed Blueprint',
        'slug' => 'original-blueprint',
        'status' => 'active',
        'placement' => 'main',
    ];

    $this->actingAs($this->user)->put(route('blueprints.update', $blueprint), $updatePayload);

    // Check Audit Log
    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $this->user->id,
        'event' => 'updated',
        'auditable_type' => Blueprint::class,
        'auditable_id' => $blueprint->id,
    ]);

    // Check Notification
    $this->assertDatabaseHas('notifications', [
        'type' => 'content.blueprints.updated',
        'plugin' => 'blueprints',
        'entity_type' => Blueprint::class,
        'entity_id' => $blueprint->id,
    ]);
});

test('deleting a blueprint logs audit entry and sends notification', function () {
    $blueprint = Blueprint::create([
        'title' => 'Blueprint To Delete',
        'slug' => 'blueprint-to-delete',
        'status' => 'active',
        'placement' => 'main',
    ]);

    $blueprintId = $blueprint->id;

    $this->actingAs($this->user)->delete(route('blueprints.destroy', $blueprint));

    // Check Audit Log
    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $this->user->id,
        'event' => 'deleted',
        'auditable_type' => Blueprint::class,
        'auditable_id' => $blueprintId,
    ]);

    // Check Notification
    $this->assertDatabaseHas('notifications', [
        'type' => 'content.blueprints.deleted',
        'plugin' => 'blueprints',
        'entity_type' => Blueprint::class,
        'entity_id' => $blueprintId,
    ]);
});

test('toggling a blueprint status logs audit entry and sends notification', function () {
    $blueprint = Blueprint::create([
        'title' => 'Blueprint To Toggle',
        'slug' => 'blueprint-to-toggle',
        'status' => 'active',
        'placement' => 'main',
    ]);

    $this->actingAs($this->user)->patch(route('blueprints.toggle', $blueprint));

    // Check Audit Log
    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $this->user->id,
        'event' => 'updated',
        'auditable_type' => Blueprint::class,
        'auditable_id' => $blueprint->id,
    ]);

    // Check Notification
    $this->assertDatabaseHas('notifications', [
        'type' => 'content.blueprints.status_updated',
        'plugin' => 'blueprints',
        'entity_type' => Blueprint::class,
        'entity_id' => $blueprint->id,
    ]);
});

test('authorized users can view blueprints settings page with settings and stats', function () {
    $response = $this->actingAs($this->user)->get(route('settings.blueprints'));

    $response->assertOk();
    $response->assertViewIs('blueprints::settings');
    $response->assertViewHas('settings');
    $response->assertViewHas('stats');
    expect($response->viewData('settings')['default_placement'])->toBe('main')
        ->and(array_key_exists('total_blueprints', $response->viewData('stats')))->toBeTrue()
        ->and(array_key_exists('cache_driver', $response->viewData('stats')))->toBeTrue();
});

test('authorized users can update blueprint settings', function () {
    $payload = [
        'enable_caching' => true,
        'cache_ttl' => 7200,
        'auto_clear_cache' => false,
        'hide_empty_blueprints' => false,
        'default_placement' => 'sidebar',
        'show_required_indicators' => true,
    ];

    $response = $this->actingAs($this->user)->put(route('settings.blueprints.update'), $payload);
    $response->assertRedirect();

    expect(filter_var(Setting::getValue('blueprints.enable_caching'), FILTER_VALIDATE_BOOLEAN))->toBeTrue();
    expect((int) Setting::getValue('blueprints.cache_ttl'))->toBe(7200);
    expect(filter_var(Setting::getValue('blueprints.auto_clear_cache'), FILTER_VALIDATE_BOOLEAN))->toBeFalse();
    expect(filter_var(Setting::getValue('blueprints.hide_empty_blueprints'), FILTER_VALIDATE_BOOLEAN))->toBeFalse();
    expect(Setting::getValue('blueprints.default_placement'))->toBe('sidebar');

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $this->user->id,
        'event' => 'blueprints_settings_updated',
    ]);
});

test('authorized users can manually clear blueprints cache', function () {
    Cache::put('blueprints.active_definitions', 'dummy_data', 3600);
    expect(Cache::has('blueprints.active_definitions'))->toBeTrue();

    $response = $this->actingAs($this->user)->post(route('settings.blueprints.clear_cache'));
    $response->assertRedirect();

    expect(Cache::has('blueprints.active_definitions'))->toBeFalse();

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $this->user->id,
        'event' => 'blueprints_cache_cleared',
    ]);
});

test('authorized users can create a blueprint with multiple sections in different placements and with section titles', function () {
    $payload = [
        'title' => 'Multi-Section Article Blueprint',
        'slug' => 'multi-section-article-blueprint',
        'status' => 'active',
        'placement' => 'main',
        'order' => 1,
        'rules' => [
            [
                ['subject' => 'model_name', 'operator' => '==', 'value' => 'post'],
            ],
        ],
        'sections' => [
            [
                'title' => 'Main Heading & Teasers',
                'placement' => 'main',
                'order' => 0,
                'fields' => [
                    [
                        'name' => 'main_heading',
                        'label' => 'Main Heading',
                        'type' => 'text',
                        'order' => 0,
                        'is_required' => true,
                    ],
                    [
                        'name' => 'teaser',
                        'label' => 'Teaser',
                        'type' => 'textarea',
                        'order' => 1,
                        'is_required' => false,
                    ],
                ],
            ],
            [
                'title' => 'Sidebar SEO & Social',
                'placement' => 'sidebar',
                'order' => 1,
                'fields' => [
                    [
                        'name' => 'show_lightning_bolts',
                        'label' => 'Show Lightning Bolts',
                        'type' => 'switch',
                        'order' => 0,
                        'is_required' => false,
                    ],
                    [
                        'name' => 'panels',
                        'label' => 'Panels',
                        'type' => 'select',
                        'order' => 1,
                        'is_required' => false,
                    ],
                ],
            ],
        ],
    ];

    $response = $this->actingAs($this->user)->post(route('blueprints.store'), $payload);
    $adminDir = config('frnkln.admin_dir', 'dashboard');
    $response->assertRedirect("/{$adminDir}/blueprints");

    $blueprint = Blueprint::where('slug', 'multi-section-article-blueprint')->first();
    expect($blueprint)->not->toBeNull()
        ->and($blueprint->sections)->toHaveCount(2);

    $mainSection = $blueprint->sections->firstWhere('title', 'Main Heading & Teasers');
    expect($mainSection)->not->toBeNull()
        ->and($mainSection->placement)->toBe('main')
        ->and($mainSection->fields)->toHaveCount(2);

    $sidebarSection = $blueprint->sections->firstWhere('title', 'Sidebar SEO & Social');
    expect($sidebarSection)->not->toBeNull()
        ->and($sidebarSection->placement)->toBe('sidebar')
        ->and($sidebarSection->fields)->toHaveCount(2);
});

test('FormAbstract injects multiple blueprint sections with their individual titles and placements', function () {
    $blueprint = Blueprint::create([
        'title' => 'Article Extra Configs',
        'slug' => 'article-extra-configs',
        'status' => 'active',
        'placement' => 'main',
        'order' => 1,
    ]);

    $blueprint->rules()->create([
        'rule_group' => 0,
        'subject' => 'model_name',
        'operator' => '==',
        'value' => 'page',
    ]);

    $sec1 = $blueprint->sections()->create([
        'title' => 'Header Highlights',
        'placement' => 'main',
        'order' => 0,
    ]);
    $sec1->fields()->create([
        'blueprint_id' => $blueprint->id,
        'name' => 'highlight_text',
        'label' => 'Highlight Text',
        'type' => 'text',
        'order' => 0,
    ]);

    $sec2 = $blueprint->sections()->create([
        'title' => 'Sidebar Badges',
        'placement' => 'sidebar',
        'order' => 1,
    ]);
    $sec2->fields()->create([
        'blueprint_id' => $blueprint->id,
        'name' => 'sidebar_badge',
        'label' => 'Sidebar Badge',
        'type' => 'text',
        'order' => 0,
    ]);

    $page = Page::create([
        'title' => 'Sample Page',
        'slug' => 'sample-page',
    ]);

    $testForm = new class extends FormAbstract
    {
        public function sections(): array
        {
            return [
                Section::make('main_base')->title('Base Content')->fields([
                    Field::make('title'),
                ]),
            ];
        }
    };

    $testForm->forModel($page, 'page');
    $formArray = $testForm->toArray();

    $sections = $formArray['schema']['sections'];
    $sectionTitles = array_column($sections, 'title');

    // Must use the section title instead of the blueprint title!
    expect($sectionTitles)->toContain('Header Highlights')
        ->and($sectionTitles)->toContain('Sidebar Badges')
        ->and($sectionTitles)->not->toContain('Article Extra Configs');

    $headerSection = collect($sections)->firstWhere('title', 'Header Highlights');
    expect($headerSection['placement'])->toBe('main');

    $sidebarSection = collect($sections)->firstWhere('title', 'Sidebar Badges');
    expect($sidebarSection['placement'])->toBe('sidebar');
});

test('prepareEntityFormProps outputs individual sections with proper placement and fields for views', function () {
    $blueprint = Blueprint::create([
        'title' => 'Member Custom Blueprint',
        'slug' => 'member-custom-blueprint',
        'status' => 'active',
        'placement' => 'main',
        'order' => 1,
    ]);

    $blueprint->rules()->create([
        'rule_group' => 0,
        'subject' => 'model_name',
        'operator' => '==',
        'value' => 'user',
    ]);

    $sec1 = $blueprint->sections()->create([
        'title' => 'Personal Bio',
        'placement' => 'main',
        'order' => 0,
    ]);
    $sec1->fields()->create([
        'blueprint_id' => $blueprint->id,
        'name' => 'bio_extra',
        'label' => 'Bio Extra',
        'type' => 'text',
        'order' => 0,
    ]);

    $sec2 = $blueprint->sections()->create([
        'title' => 'Account Status Options',
        'placement' => 'sidebar',
        'order' => 1,
    ]);
    $sec2->fields()->create([
        'blueprint_id' => $blueprint->id,
        'name' => 'account_level',
        'label' => 'Account Level',
        'type' => 'select',
        'order' => 0,
    ]);

    $manager = app(BlueprintsManager::class);
    $props = $manager->prepareEntityFormProps(null, 'user');

    expect($props)->toHaveKeys(['blueprints', 'blueprintValues']);
    $bps = $props['blueprints'];
    expect($bps)->toHaveCount(1);

    $bpData = $bps[0];
    expect($bpData)->toHaveKey('sections')
        ->and($bpData['sections'])->toHaveCount(2);

    $s1 = collect($bpData['sections'])->firstWhere('title', 'Personal Bio');
    expect($s1)->not->toBeNull()
        ->and($s1['placement'])->toBe('main')
        ->and($s1['fields'])->toHaveCount(1)
        ->and($s1['fields'][0]['name'])->toBe('bio_extra');

    $s2 = collect($bpData['sections'])->firstWhere('title', 'Account Status Options');
    expect($s2)->not->toBeNull()
        ->and($s2['placement'])->toBe('sidebar')
        ->and($s2['fields'])->toHaveCount(1)
        ->and($s2['fields'][0]['name'])->toBe('account_level');
});

test('blueprints table exposes bulk actions and selection checkboxes', function () {
    $this->actingAs($this->user);
    $table = (new BlueprintsTable(request()))->toArray();

    $actions = $table['schema']['actions'];
    $bulkActions = collect($actions)->where('context', 'bulk');

    expect($bulkActions)->not->toBeEmpty()
        ->and($bulkActions->pluck('name'))->toContain('bulk_destroy', 'bulk_status_active', 'bulk_status_draft');
});

test('user can bulk delete blueprints', function () {
    $bp1 = Blueprint::create([
        'title' => 'Bulk Delete 1',
        'slug' => 'bulk-delete-1',
        'status' => 'draft',
    ]);
    $bp2 = Blueprint::create([
        'title' => 'Bulk Delete 2',
        'slug' => 'bulk-delete-2',
        'status' => 'draft',
    ]);

    $response = $this->actingAs($this->user)->delete(route('blueprints.bulk_destroy'), [
        'ids' => [$bp1->uuid, $bp2->uuid],
    ]);

    $adminDir = config('frnkln.admin_dir', 'dashboard');
    $response->assertRedirect("/{$adminDir}/blueprints");
    expect(Blueprint::whereIn('id', [$bp1->id, $bp2->id])->exists())->toBeFalse();
});

test('user can bulk update blueprint statuses', function () {
    $bp1 = Blueprint::create([
        'title' => 'Bulk Status 1',
        'slug' => 'bulk-status-1',
        'status' => 'draft',
    ]);
    $bp2 = Blueprint::create([
        'title' => 'Bulk Status 2',
        'slug' => 'bulk-status-2',
        'status' => 'draft',
    ]);

    $response = $this->actingAs($this->user)->put(route('blueprints.bulk_status'), [
        'ids' => [$bp1->uuid, $bp2->uuid],
        'status' => 'active',
    ]);

    $adminDir = config('frnkln.admin_dir', 'dashboard');
    $response->assertRedirect("/{$adminDir}/blueprints");
    expect($bp1->fresh()->status)->toBe('active')
        ->and($bp2->fresh()->status)->toBe('active');
});

test('slotHandler separates main and sidebar sections into their respective placement slots', function () {
    $blueprint = Blueprint::create([
        'title' => 'Page Multi-Placement Blueprint',
        'slug' => 'page-multi-placement-blueprint',
        'status' => 'active',
        'placement' => 'main',
        'order' => 1,
    ]);

    $blueprint->rules()->create([
        'rule_group' => 0,
        'subject' => 'model_name',
        'operator' => '==',
        'value' => 'page',
    ]);

    $mainSec = $blueprint->sections()->create([
        'title' => 'Main Section Content',
        'placement' => 'main',
        'order' => 0,
    ]);
    $mainSec->fields()->create([
        'blueprint_id' => $blueprint->id,
        'name' => 'main_field_sample',
        'label' => 'Main Field Sample',
        'type' => 'text',
        'order' => 0,
    ]);

    $sideSec = $blueprint->sections()->create([
        'title' => 'Sidebar Section Settings',
        'placement' => 'sidebar',
        'order' => 1,
    ]);
    $sideSec->fields()->create([
        'blueprint_id' => $blueprint->id,
        'name' => 'sidebar_field_sample',
        'label' => 'Sidebar Field Sample',
        'type' => 'text',
        'order' => 0,
    ]);

    // Render main slot
    $mainHtml = PluginSlot::render('entity.form.main.bottom', [
        'entityType' => 'page',
    ]);

    expect($mainHtml)->toContain('Main Section Content')
        ->and($mainHtml)->toContain('Main Field Sample')
        ->and($mainHtml)->not->toContain('Sidebar Section Settings');

    // Render sidebar slot
    $sideHtml = PluginSlot::render('entity.form.sidebar.bottom', [
        'entityType' => 'page',
    ]);

    expect($sideHtml)->toContain('Sidebar Section Settings')
        ->and($sideHtml)->toContain('Sidebar Field Sample')
        ->and($sideHtml)->not->toContain('Main Section Content');
});

test('slotHandler renders template-dependent blueprints with reactive Alpine visibility directives', function () {
    $blueprint = Blueprint::create([
        'title' => 'Page Default Template Only',
        'slug' => 'page-default-template-only',
        'status' => 'active',
        'placement' => 'main',
        'order' => 1,
    ]);

    $blueprint->rules()->create([
        'rule_group' => 0,
        'subject' => 'page_template',
        'operator' => '==',
        'value' => 'default',
    ]);

    $sec = $blueprint->sections()->create([
        'title' => 'Default Template Section',
        'placement' => 'main',
        'order' => 0,
    ]);
    $sec->fields()->create([
        'blueprint_id' => $blueprint->id,
        'name' => 'default_only_field',
        'label' => 'Default Only Field',
        'type' => 'text',
        'order' => 0,
    ]);

    // Renders in page form with Alpine visibility
    $html = PluginSlot::render('entity.form.main.bottom', [
        'entityType' => 'page',
    ]);

    expect($html)->toContain('Default Template Section')
        ->and($html)->toContain('frnklnBlueprintVisibility')
        ->and($html)->toContain('x-show="isVisible"');

    // Does NOT leak to blog posts or users
    $blogHtml = PluginSlot::render('entity.form.main.bottom', [
        'entityType' => 'blog_post',
    ]);
    expect($blogHtml)->not->toContain('Default Template Section');

    $userHtml = PluginSlot::render('entity.form.main.bottom', [
        'entityType' => 'user',
    ]);
    expect($userHtml)->not->toContain('Default Template Section');
});

test('field types are grouped by purpose in a fixed order with portuguese labels', function () {
    app()->setLocale('pt_BR');
    $grouped = app(FieldTypeRegistry::class)->grouped();

    expect(array_keys($grouped))->toBe(['Texto', 'Números', 'Escolha', 'Data e hora', 'Mídia', 'Estruturas'])
        ->and(array_column($grouped['Texto'], 'value'))->toBe(['text', 'textarea', 'rich_text', 'email', 'url'])
        ->and(array_column($grouped['Escolha'], 'value'))->toBe(['select', 'radio', 'checkbox', 'switch', 'color'])
        ->and(array_column($grouped['Data e hora'], 'value'))->toBe(['date', 'datetime']);

    $labels = array_merge(...array_map(fn (array $types): array => array_column($types, 'label'), array_values($grouped)));
    expect(implode(' ', $labels))->not->toMatch('/Muse|Rich Editor|Select|Checkbox|Switch|Radio|Repeater/');
});
