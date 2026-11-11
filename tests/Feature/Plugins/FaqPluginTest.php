<?php

namespace Tests\Feature\Plugins;

use App\Models\User;
use Frnkln\Facades\PanelSection;
use Frnkln\Plugins\PluginManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Plugins\Faq\Models\FaqCategory;
use Plugins\Faq\Models\FaqItem;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FaqPluginTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected PluginManager $pluginManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pluginManager = app(PluginManager::class);

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);

        $permissions = [
            'faq.categories.view',
            'faq.categories.create',
            'faq.categories.edit',
            'faq.categories.delete',
            'faq.items.view',
            'faq.items.create',
            'faq.items.edit',
            'faq.items.delete',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $this->admin = User::factory()->create([
            'email' => 'admin_faq@frnkln.test',
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole($role);
        $this->admin->givePermissionTo($permissions);
    }

    public function test_faq_plugin_is_enabled_and_boots_cleanly(): void
    {
        $this->assertTrue($this->pluginManager->isEnabled('faq'));
        $plugin = $this->pluginManager->get('faq');
        $this->assertNotNull($plugin);
        $this->assertEquals('FAQs', $plugin['manifest']['name']);
    }

    public function test_unauthenticated_users_are_redirected_from_faq_routes(): void
    {
        $adminDir = config('frnkln.admin_dir', 'dashboard');
        $this->get("/{$adminDir}/faq/categories")->assertRedirect(route('login'));
        $this->get("/{$adminDir}/faq/items")->assertRedirect(route('login'));
    }

    public function test_admin_can_view_faq_categories_table(): void
    {
        $adminDir = config('frnkln.admin_dir', 'dashboard');

        FaqCategory::create([
            'name' => 'Shipping & Delivery',
            'slug' => 'shipping-delivery',
            'status' => 'published',
        ]);

        $res = $this->actingAs($this->admin, 'web')->get("/{$adminDir}/faq/categories");
        $res->assertOk();
        $res->assertViewIs('faq::faq-categories.index');
        $res->assertViewHas('table');
    }

    public function test_admin_can_create_update_and_delete_faq_category(): void
    {
        $adminDir = config('frnkln.admin_dir', 'dashboard');

        // Create
        $createRes = $this->actingAs($this->admin, 'web')->post("/{$adminDir}/faq/categories", [
            'name' => 'Payments & Invoicing',
            'slug' => 'payments-invoicing',
            'description' => 'Billing questions and payment methods',
            'status' => 'published',
            'order' => 1,
        ]);
        $createRes->assertRedirect(route('faq.categories.index'));

        $cat = FaqCategory::where('slug', 'payments-invoicing')->first();
        $this->assertNotNull($cat);
        $this->assertEquals('Payments & Invoicing', $cat->name);

        // Update
        $updateRes = $this->actingAs($this->admin, 'web')->put("/{$adminDir}/faq/categories/{$cat->uuid}", [
            'name' => 'Payments, Invoicing & Refunds',
            'slug' => 'payments-invoicing-refunds',
            'description' => 'Updated description',
            'status' => 'published',
            'order' => 2,
        ]);
        $updateRes->assertRedirect(route('faq.categories.index'));
        $cat->refresh();
        $this->assertEquals('Payments, Invoicing & Refunds', $cat->name);

        // Delete
        $delRes = $this->actingAs($this->admin, 'web')->delete("/{$adminDir}/faq/categories/{$cat->uuid}");
        $delRes->assertRedirect();
        $this->assertNull(FaqCategory::find($cat->id));
        $this->assertNotNull(FaqCategory::withTrashed()->find($cat->id));
    }

    public function test_admin_can_manage_faq_items(): void
    {
        $adminDir = config('frnkln.admin_dir', 'dashboard');

        $category = FaqCategory::create([
            'name' => 'General',
            'slug' => 'general',
            'status' => 'published',
        ]);

        // Create item
        $createRes = $this->actingAs($this->admin, 'web')->post("/{$adminDir}/faq/items", [
            'category_id' => $category->id,
            'question' => 'How do I track my order?',
            'answer' => 'You can track your order using the tracking number sent by email.',
            'status' => 'published',
            'order' => 1,
        ]);
        $createRes->assertRedirect(route('faq.items.index'));

        $item = FaqItem::where('question', 'How do I track my order?')->first();
        $this->assertNotNull($item);
        $this->assertEquals($category->id, $item->category_id);

        // Update item
        $updateRes = $this->actingAs($this->admin, 'web')->put("/{$adminDir}/faq/items/{$item->uuid}", [
            'category_id' => $category->id,
            'question' => 'How do I track my shipment?',
            'answer' => 'Track your shipment via the carrier website.',
            'status' => 'published',
            'order' => 5,
        ]);
        $updateRes->assertRedirect(route('faq.items.index'));
        $item->refresh();
        $this->assertEquals('How do I track my shipment?', $item->question);
        $this->assertEquals(5, $item->order);

        // Delete item
        $delRes = $this->actingAs($this->admin, 'web')->delete("/{$adminDir}/faq/items/{$item->uuid}");
        $delRes->assertRedirect();
        $this->assertNull(FaqItem::find($item->id));
        $this->assertNotNull(FaqItem::withTrashed()->find($item->id));
    }

    public function test_public_api_returns_published_faqs_grouped_by_category(): void
    {
        $category = FaqCategory::create([
            'name' => 'Warranty',
            'slug' => 'warranty',
            'status' => 'published',
            'order' => 1,
        ]);

        FaqItem::create([
            'category_id' => $category->id,
            'question' => 'What does warranty cover?',
            'answer' => 'All manufacturing defects for 12 months.',
            'status' => 'published',
            'order' => 1,
        ]);

        $res = $this->get('/api/faq');
        $res->assertOk();
        $data = $res->json();

        $this->assertIsArray($data);
        $firstCat = collect($data)->firstWhere('slug', 'warranty');
        $this->assertNotNull($firstCat);
        $this->assertCount(1, $firstCat['faqs']);
        $this->assertEquals('What does warranty cover?', $firstCat['faqs'][0]['question']);
    }

    public function test_faq_settings_are_registered_in_panel_section(): void
    {
        $this->actingAs($this->admin, 'web');

        $sections = PanelSection::getSections();
        $systemSection = collect($sections)->firstWhere('id', 'system');

        $this->assertNotNull($systemSection);
        $items = collect($systemSection['items']);
        $this->assertNotNull($items->firstWhere('id', 'faq_settings'));
    }
}
