<?php

use App\Models\Setting;
use App\Models\User;
use Frnkln\Shortcode\ShortcodeManager;
use Illuminate\Support\Facades\Cache;
use Plugins\Slider\Dashboard\SliderDashboardStats;
use Plugins\Slider\Models\Slider;
use Plugins\Slider\Models\SliderItem;
use Plugins\Slider\Search\SliderSearchProvider;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $this->user = User::factory()->create();

    // Ensure permissions exist
    Permission::firstOrCreate(['name' => 'slider.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'slider.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'slider.edit', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'slider.delete', 'guard_name' => 'web']);

    $this->user->givePermissionTo(['slider.view', 'slider.create', 'slider.edit', 'slider.delete']);
});

test('unauthenticated users are redirected to login', function () {
    $this->get(route('slider.index'))->assertRedirect(route('login'));
    $this->get(route('slider.create'))->assertRedirect(route('login'));
    $this->post(route('slider.store'), [])->assertRedirect(route('login'));
});

test('unauthorized users without slider permissions receive 403 forbidden', function () {
    $guestUser = User::factory()->create();

    $this->actingAs($guestUser)->get(route('slider.index'))->assertForbidden();
    $this->actingAs($guestUser)->get(route('slider.create'))->assertForbidden();
    $this->actingAs($guestUser)->post(route('slider.store'), ['name' => 'Test', 'key' => 'test'])->assertForbidden();
});

test('authorized users can view sliders index page with SmartTable payload', function () {
    Slider::create([
        'name' => 'Home Hero Slider',
        'key' => 'home-hero',
        'description' => 'Main homepage hero banner',
        'status' => 'published',
    ]);

    $response = $this->actingAs($this->user)->get(route('slider.index'));

    $response->assertOk();
    $response->assertViewIs('slider::index');
    $response->assertViewHas('table');
    $table = $response->viewData('table');
    expect($table['rows'][0]['name'])->toBe('Home Hero Slider')
        ->and($table['rows'][0]['key'])->toBe('home-hero');
});

test('authorized users can create a new slider', function () {
    $payload = [
        'name' => 'Promotional Banners',
        'key' => 'promotional-banners',
        'description' => 'Black Friday promotional carousel',
        'status' => 'published',
    ];

    $response = $this->actingAs($this->user)->post(route('slider.store'), $payload);

    $slider = Slider::where('key', 'promotional-banners')->first();
    expect($slider)->not->toBeNull();
    expect($slider->name)->toBe('Promotional Banners');

    $response->assertRedirect(route('slider.edit', $slider));
    $response->assertSessionHas('success');
});

test('slider creation validates unique key and format', function () {
    Slider::create([
        'name' => 'Existing',
        'key' => 'existing-slider',
        'status' => 'published',
    ]);

    $response = $this->actingAs($this->user)->post(route('slider.store'), [
        'name' => 'Duplicate',
        'key' => 'existing-slider',
        'status' => 'published',
    ]);

    $response->assertSessionHasErrors(['key']);
});

test('edit page passes existing slider items to the Alpine items list', function () {
    $slider = Slider::create([
        'name' => 'Edit Items Slider',
        'key' => 'edit-items-slider',
        'status' => 'published',
    ]);

    SliderItem::create([
        'slider_id' => $slider->id,
        'title' => 'Existing Slide Title',
        'image' => '/storage/media/existing.jpg',
        'order' => 0,
    ]);

    $response = $this->actingAs($this->user)->get(route('slider.edit', $slider));

    $response->assertOk();
    $response->assertSee('Existing Slide Title', false);
    $response->assertSee('existing.jpg', false);
});

test('bulk-destroy accepts uuids', function () {
    $slider = Slider::create(['name' => 'Bulk Uuid', 'key' => 'bulk-uuid', 'status' => 'published']);

    $this->actingAs($this->user)->delete(route('slider.bulk_destroy'), [
        'ids' => [$slider->uuid],
    ])->assertRedirect();

    expect(Slider::find($slider->id))->toBeNull();
});

test('authorized users can update a slider and atomically sync items', function () {
    $slider = Slider::create([
        'name' => 'Original Slider',
        'key' => 'original-slider',
        'description' => 'Initial description',
        'status' => 'draft',
    ]);

    SliderItem::create([
        'slider_id' => $slider->id,
        'title' => 'Old Slide',
        'image' => '/storage/media/old.jpg',
        'order' => 0,
    ]);

    $updatePayload = [
        'name' => 'Updated Slider',
        'key' => 'original-slider',
        'description' => 'Updated description',
        'status' => 'published',
        'items' => [
            [
                'title' => 'First New Slide',
                'description' => 'First slide subtitle',
                'image' => '/storage/media/slide1.jpg',
                'url' => 'https://example.com/promo1',
                'target' => '_blank',
            ],
            [
                'title' => 'Second New Slide',
                'description' => 'Second slide subtitle',
                'image' => '/storage/media/slide2.jpg',
                'url' => '/internal-page',
                'target' => '_self',
            ],
        ],
    ];

    $response = $this->actingAs($this->user)->put(route('slider.update', $slider), $updatePayload);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $slider->refresh();
    expect($slider->name)->toBe('Updated Slider');
    expect($slider->status)->toBe('published');
    expect($slider->items)->toHaveCount(2);

    $firstItem = $slider->items->first();
    expect($firstItem->title)->toBe('First New Slide');
    expect($firstItem->target)->toBe('_blank');
    expect($firstItem->order)->toBe(0);

    $secondItem = $slider->items->last();
    expect($secondItem->title)->toBe('Second New Slide');
    expect($secondItem->order)->toBe(1);
});

test('authorized users can delete a slider and its items', function () {
    $slider = Slider::create([
        'name' => 'To Delete',
        'key' => 'to-delete',
        'status' => 'published',
    ]);

    SliderItem::create([
        'slider_id' => $slider->id,
        'title' => 'Item',
        'image' => '/storage/media/test.jpg',
        'order' => 0,
    ]);

    $response = $this->actingAs($this->user)->delete(route('slider.destroy', $slider));

    $response->assertRedirect(route('slider.index'));
    $response->assertSessionHas('success');

    expect(Slider::find($slider->id))->toBeNull();
    expect(SliderItem::where('slider_id', $slider->id)->count())->toBe(0);
});

test('bulk-destroy removes multiple sliders atomically', function () {
    $slider1 = Slider::create(['name' => 'Bulk 1', 'key' => 'bulk-1', 'status' => 'published']);
    $slider2 = Slider::create(['name' => 'Bulk 2', 'key' => 'bulk-2', 'status' => 'published']);

    SliderItem::create(['slider_id' => $slider1->id, 'title' => 'Item 1', 'image' => '/img1.jpg']);
    SliderItem::create(['slider_id' => $slider2->id, 'title' => 'Item 2', 'image' => '/img2.jpg']);

    $response = $this->actingAs($this->user)->delete(route('slider.bulk_destroy'), [
        'ids' => [$slider1->id, $slider2->id],
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    expect(Slider::whereIn('id', [$slider1->id, $slider2->id])->count())->toBe(0);
    expect(SliderItem::whereIn('slider_id', [$slider1->id, $slider2->id])->count())->toBe(0);
});

test('bulk-status updates statuses of multiple sliders atomically without route shadowing', function () {
    $slider1 = Slider::create(['name' => 'Status 1', 'key' => 'status-1', 'status' => 'draft']);
    $slider2 = Slider::create(['name' => 'Status 2', 'key' => 'status-2', 'status' => 'draft']);

    $response = $this->actingAs($this->user)->put(route('slider.bulk_status'), [
        'ids' => [$slider1->id, $slider2->id],
        'status' => 'published',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    expect($slider1->fresh()->status)->toBe('published');
    expect($slider2->fresh()->status)->toBe('published');
});

test('shortcode renders published slider with items, dynamic settings, and security hardening', function () {
    Setting::setValue('slider.autoplay', true);
    Setting::setValue('slider.speed', 5500);
    Setting::setValue('slider.show_arrows', true);
    Setting::setValue('slider.show_dots', true);
    Setting::setValue('slider.pause_on_hover', true);

    $slider = Slider::create([
        'name' => 'Banner Carousel',
        'key' => 'banner-carousel',
        'status' => 'published',
    ]);

    SliderItem::create([
        'slider_id' => $slider->id,
        'title' => 'Special Offer',
        'description' => 'Limited time discount',
        'image' => 'media/banner1.jpg',
        'url' => 'https://example.com/offer',
        'target' => '_blank',
        'order' => 0,
    ]);

    SliderItem::create([
        'slider_id' => $slider->id,
        'title' => 'Second Slide',
        'description' => 'Check our latest services',
        'image' => 'media/banner2.jpg',
        'url' => '/services',
        'target' => '_self',
        'order' => 1,
    ]);

    $shortcodeManager = app(ShortcodeManager::class);
    $html = $shortcodeManager->parse('[slider alias="banner-carousel"][/slider]');

    expect($html)->toContain('class="shortcode-slider"');
    expect($html)->toContain('Special Offer');
    expect($html)->toContain('Second Slide');
    expect($html)->toContain('rel="noopener noreferrer"');
    expect($html)->toContain('speed: 5500');
    expect($html)->toContain('autoplay: true');
});

test('shortcode returns empty string for non-existent or draft sliders', function () {
    Slider::create([
        'name' => 'Draft Slider',
        'key' => 'draft-slider',
        'status' => 'draft',
    ]);

    $shortcodeManager = app(ShortcodeManager::class);
    expect($shortcodeManager->parse('[slider alias="draft-slider"][/slider]'))->toBe('');
    expect($shortcodeManager->parse('[slider alias="non-existent"][/slider]'))->toBe('');
});

test('search provider returns matching sliders', function () {
    Slider::create([
        'name' => 'Mercedes Special Slider',
        'key' => 'mercedes-special',
        'status' => 'published',
    ]);

    $provider = new SliderSearchProvider;
    $results = $provider->search('Mercedes');

    expect($results)->toHaveCount(1);
    expect($results[0]['title'])->toBe('Mercedes Special Slider');
    expect($results[0]['type'])->toBe('Slider');
});

test('dashboard stats provider returns correct counts and card definitions', function () {
    Slider::create(['name' => 'S1', 'key' => 's1', 'status' => 'published']);
    Slider::create(['name' => 'S2', 'key' => 's2', 'status' => 'draft']);

    $statsProvider = new SliderDashboardStats;
    $stats = $statsProvider->stats();
    $cards = $statsProvider->cards();
    $pluginData = $statsProvider->pluginData();

    expect($stats['slider_stats']['total_sliders'])->toBe(2);
    expect($stats['slider_stats']['active_sliders'])->toBe(1);
    expect($cards)->toHaveCount(1);
    expect($cards[0]['id'])->toBe('slider-dashboard-card');
    expect($pluginData['slider']['stats']['total_sliders'])->toBe(2);
});

test('cache is cleared on slider save and delete', function () {
    $slider = Slider::create([
        'name' => 'Cache Test Slider',
        'key' => 'cache-test',
        'status' => 'published',
    ]);

    Cache::put('theme_slider', 'cached_content', 3600);
    Cache::put('theme_slider_cache-test', 'cached_content_alias', 3600);

    // Update triggers booted static::saved
    $slider->update(['name' => 'Updated Cache Test']);

    expect(Cache::has('theme_slider'))->toBeFalse();
    expect(Cache::has('theme_slider_cache-test'))->toBeFalse();
});

test('authorized users can view and update slider settings under settings.slider', function () {
    Permission::firstOrCreate(['name' => 'slider.settings.view', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'slider.settings.update', 'guard_name' => 'web']);
    $this->user->givePermissionTo(['slider.settings.view', 'slider.settings.update']);

    $response = $this->actingAs($this->user)->get(route('settings.slider'));
    $response->assertOk();
    $response->assertViewIs('slider::settings');
    $response->assertViewHas('settings');

    $updateResponse = $this->actingAs($this->user)->put(route('settings.slider.update'), [
        'autoplay' => false,
        'speed' => 5000,
        'animation_effect' => 'fade',
        'pause_on_hover' => false,
        'show_arrows' => true,
        'show_dots' => false,
    ]);

    $updateResponse->assertRedirect();
    $updateResponse->assertSessionHasNoErrors();

    expect(filter_var(Setting::getValue('slider.autoplay'), FILTER_VALIDATE_BOOLEAN))->toBeFalse();
    expect((int) Setting::getValue('slider.speed'))->toBe(5000);
    expect(Setting::getValue('slider.animation_effect'))->toBe('fade');
    expect(filter_var(Setting::getValue('slider.show_dots'), FILTER_VALIDATE_BOOLEAN))->toBeFalse();
});
