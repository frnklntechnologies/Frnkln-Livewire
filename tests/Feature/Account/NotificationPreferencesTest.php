<?php

use App\Mail\AppNotificationMail;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;
use Illuminate\Support\Facades\Mail;

test('guest cannot access notification preferences', function () {
    $this->get(route('account.notifications.edit'))
        ->assertRedirect(route('login'));

    $this->put(route('account.notifications.update'), [])
        ->assertRedirect(route('login'));
});

test('user can view notification preferences page with defaults and modules', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->get(route('account.notifications.edit'));

    $response->assertOk()
        ->assertViewIs('dashboard::pages.account.notifications')
        ->assertViewHas('preferences')
        ->assertViewHas('modules');

    $preferences = $response->viewData('preferences');
    expect($preferences['enabled'])->toBeTrue()
        ->and($preferences['channels']['sound'])->toBeTrue()
        ->and($preferences['modules']['security']['in_app'])->toBeTrue()
        ->and($preferences['modules']['security']['email'])->toBeTrue()
        ->and($preferences['modules']['media']['in_app'])->toBeTrue()
        ->and($preferences['modules']['media']['email'])->toBeFalse();
});

test('user can update notification preferences with granular module settings', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('account.notifications.update'), [
            'enabled' => true,
            'channels' => [
                'sound' => false,
            ],
            'modules' => [
                'media' => [
                    'in_app' => true,
                    'email' => false,
                ],
                'blog' => [
                    'in_app' => false,
                    'email' => true,
                ],
                'security' => [
                    'in_app' => true,
                    'email' => true,
                ],
            ],
        ])
        ->assertRedirect(route('account.notifications.edit'))
        ->assertSessionHas('success');

    $freshUser = $user->fresh();
    expect($freshUser->notification_preferences['channels']['sound'])->toBeFalse();
    expect($freshUser->notification_preferences['modules']['media']['in_app'])->toBeTrue();
    expect($freshUser->notification_preferences['modules']['media']['email'])->toBeFalse();
    expect($freshUser->notification_preferences['modules']['blog']['in_app'])->toBeFalse();
    expect($freshUser->notification_preferences['modules']['blog']['email'])->toBeTrue();

    expect($freshUser->wantsInAppNotification('media'))->toBeTrue();
    expect($freshUser->wantsEmailNotification('media'))->toBeFalse();
    expect($freshUser->wantsInAppNotification('blog'))->toBeFalse();
    expect($freshUser->wantsEmailNotification('blog'))->toBeTrue();
});

test('when user disables all notifications, notification center redirects to preferences', function () {
    $user = User::factory()->create([
        'notification_preferences' => [
            'enabled' => false,
            'channels' => ['in_app' => false, 'email' => false, 'sound' => false],
            'categories' => ['security' => false, 'system' => false, 'content' => false],
        ],
    ]);

    $adminDir = config('frnkln.admin_dir', 'dashboard');

    $this->actingAs($user)
        ->get("/{$adminDir}/notifications")
        ->assertRedirect(route('account.notifications.edit'))
        ->assertSessionHas('info');
});

test('when user disables all notifications, unread endpoint returns zero and empty list', function () {
    $user = User::factory()->create([
        'notification_preferences' => [
            'enabled' => false,
            'channels' => ['in_app' => false, 'email' => false, 'sound' => false],
            'categories' => ['security' => false, 'system' => false, 'content' => false],
        ],
    ]);

    // Create an unread notification in DB
    Notification::factory()->create([
        'user_id' => $user->id,
        'read_at' => null,
    ]);

    $adminDir = config('frnkln.admin_dir', 'dashboard');

    $this->actingAs($user)
        ->getJson("/{$adminDir}/notifications/unread")
        ->assertOk()
        ->assertJson([
            'unread_count' => 0,
            'recent' => [],
        ]);
});

test('notification service skips sending when user disabled notifications', function () {
    $user = User::factory()->create([
        'notification_preferences' => [
            'enabled' => false,
        ],
    ]);

    $service = app(NotificationService::class);

    $result = $service->send(
        NotificationData::make(
            userId: $user->id,
            type: 'system.security.login',
            title: 'Test Title',
            message: 'Test Message',
        )
    );

    expect($result)->toBeNull();
    expect(Notification::where('user_id', $user->id)->count())->toBe(0);
});

test('notification service skips sending when category is disabled', function () {
    $user = User::factory()->create([
        'notification_preferences' => [
            'enabled' => true,
            'categories' => [
                'security' => false,
                'system' => true,
                'content' => true,
            ],
        ],
    ]);

    $service = app(NotificationService::class);

    // Security notification should be skipped
    $resultSecurity = $service->send(
        NotificationData::make(
            userId: $user->id,
            type: 'system.security.login',
            title: 'Security Alert',
            message: 'Login detected',
        )
    );

    expect($resultSecurity)->toBeNull();
    expect(Notification::where('user_id', $user->id)->count())->toBe(0);

    // System notification should be sent
    $resultSystem = $service->send(
        NotificationData::make(
            userId: $user->id,
            type: 'system.general',
            title: 'System Update',
            message: 'New version available',
        )
    );

    expect($resultSystem)->not->toBeNull();
    expect(Notification::where('user_id', $user->id)->count())->toBe(1);
});

test('notification service respects granular module in_app setting', function () {
    $user = User::factory()->create([
        'notification_preferences' => [
            'enabled' => true,
            'modules' => [
                'media' => ['in_app' => false, 'email' => false],
                'blog' => ['in_app' => true, 'email' => false],
            ],
        ],
    ]);

    $service = app(NotificationService::class);

    // Media notification with in_app disabled should not be saved in DB
    $mediaResult = $service->send(
        NotificationData::make(
            userId: $user->id,
            type: 'content.media.uploaded',
            title: 'File Uploaded',
            message: 'Image test.png uploaded',
            plugin: 'media-manager',
        )
    );

    expect($mediaResult)->toBeNull();
    expect(Notification::where('user_id', $user->id)->count())->toBe(0);

    // Blog notification with in_app enabled should be saved in DB
    $blogResult = $service->send(
        NotificationData::make(
            userId: $user->id,
            type: 'content.blog.published',
            title: 'Article Published',
            message: 'New post published',
            plugin: 'blog',
        )
    );

    expect($blogResult)->not->toBeNull();
    expect(Notification::where('user_id', $user->id)->count())->toBe(1);
});

test('notification service respects granular module email setting', function () {
    Mail::fake();

    $user = User::factory()->create([
        'email' => 'author@example.com',
        'notification_preferences' => [
            'enabled' => true,
            'modules' => [
                'media' => ['in_app' => true, 'email' => false],
                'blog' => ['in_app' => true, 'email' => true],
            ],
        ],
    ]);

    $service = app(NotificationService::class);

    // Media notification: email is false, so no mail is sent
    $service->send(
        NotificationData::make(
            userId: $user->id,
            type: 'content.media.uploaded',
            title: 'Media Uploaded',
            message: 'Photo uploaded',
            plugin: 'media-manager',
        )
    );

    Mail::assertNothingSent();

    // Blog notification: email is true, so mail is sent
    $service->send(
        NotificationData::make(
            userId: $user->id,
            type: 'content.blog.published',
            title: 'Post Published',
            message: 'Your post is now live',
            plugin: 'blog',
        )
    );

    Mail::assertSent(AppNotificationMail::class, 1);
});

test('plugin notification modules are discovered and injected from plugin configs', function () {
    $modules = NotificationService::getNotificationModulesDefinition();
    $moduleIds = collect($modules)->pluck('id')->all();

    // Core modules
    expect($moduleIds)->toContain('security', 'system', 'pages');

    // Injected plugin modules
    expect($moduleIds)->toContain('media', 'blog', 'contacts', 'blueprints', 'slider', 'members');

    // Check plugin attributes & icons
    $blueprintsMod = collect($modules)->firstWhere('id', 'blueprints');
    expect($blueprintsMod['plugin'])->toBe('blueprints');
    expect($blueprintsMod['icon'])->toBe('CustomFieldIcon');

    $mediaMod = collect($modules)->firstWhere('id', 'media');
    expect($mediaMod['icon'])->toBe('CameraLensIcon');

    $blogMod = collect($modules)->firstWhere('id', 'blog');
    expect($blogMod['icon'])->toBe('NewsIcon');

    $contactsMod = collect($modules)->firstWhere('id', 'contacts');
    expect($contactsMod['icon'])->toBe('MailOpen01Icon');

    $sliderMod = collect($modules)->firstWhere('id', 'slider');
    expect($sliderMod['icon'])->toBe('GalleryThumbnailsIcon');

    $membersMod = collect($modules)->firstWhere('id', 'members');
    expect($membersMod['icon'])->toBe('UsersIcon');
});
