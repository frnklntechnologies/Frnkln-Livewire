<?php

use App\Models\Notification;
use App\Models\User;
use App\Services\IconService;

test('guest cannot access notifications index', function () {
    $adminDir = config('frnkln.admin_dir', 'dashboard');
    $this->get("/{$adminDir}/notifications")
        ->assertRedirect(route('login'));
});

test('user can view notifications index page', function () {
    $user = User::factory()->create();
    $adminDir = config('frnkln.admin_dir', 'dashboard');

    Notification::factory()->count(3)->create([
        'user_id' => $user->id,
        'title' => 'Teste de Notificação',
    ]);

    // Another user's notification (must NOT appear)
    $otherUser = User::factory()->create();
    Notification::factory()->create([
        'user_id' => $otherUser->id,
        'title' => 'Notificação de Outro Usuário',
    ]);

    $this->actingAs($user)
        ->get("/{$adminDir}/notifications")
        ->assertOk()
        ->assertViewIs('dashboard::pages.notifications.index')
        ->assertViewHas('notifications', fn ($notifications) => $notifications->total() === 3)
        ->assertViewHas('unreadCount', 3);
});

test('user can fetch unread count and latest notifications via json endpoint', function () {
    $user = User::factory()->create();
    $adminDir = config('frnkln.admin_dir', 'dashboard');

    Notification::factory()->count(2)->create([
        'user_id' => $user->id,
        'read_at' => null,
    ]);

    $this->actingAs($user)
        ->getJson("/{$adminDir}/notifications/unread")
        ->assertOk()
        ->assertJsonStructure([
            'unread_count',
            'recent' => [
                '*' => ['id', 'user_id', 'type', 'title', 'message', 'level'],
            ],
        ])
        ->assertJson([
            'unread_count' => 2,
        ]);
});

test('user can mark individual notification as read', function () {
    $user = User::factory()->create();
    $adminDir = config('frnkln.admin_dir', 'dashboard');

    $notification = Notification::factory()->create([
        'user_id' => $user->id,
        'read_at' => null,
    ]);

    $this->actingAs($user)
        ->patchJson("/{$adminDir}/notifications/{$notification->id}/read")
        ->assertOk()
        ->assertJson([
            'success' => true,
            'unread_count' => 0,
        ]);

    expect($notification->fresh()->isRead())->toBeTrue();
});

test('user cannot mark another users notification as read (IDOR prevention)', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $adminDir = config('frnkln.admin_dir', 'dashboard');

    $notificationB = Notification::factory()->create([
        'user_id' => $userB->id,
        'read_at' => null,
    ]);

    $this->actingAs($userA)
        ->patchJson("/{$adminDir}/notifications/{$notificationB->id}/read")
        ->assertForbidden();

    expect($notificationB->fresh()->isRead())->toBeFalse();
});

test('user can mark all their notifications as read', function () {
    $user = User::factory()->create();
    $adminDir = config('frnkln.admin_dir', 'dashboard');

    Notification::factory()->count(4)->create([
        'user_id' => $user->id,
        'read_at' => null,
    ]);

    $this->actingAs($user)
        ->postJson("/{$adminDir}/notifications/mark-all-read")
        ->assertOk()
        ->assertJson([
            'success' => true,
            'updated_count' => 4,
            'unread_count' => 0,
        ]);

    expect(Notification::where('user_id', $user->id)->unread()->count())->toBe(0);
});

test('user can delete their own notification', function () {
    $user = User::factory()->create();
    $adminDir = config('frnkln.admin_dir', 'dashboard');

    $notification = Notification::factory()->create([
        'user_id' => $user->id,
    ]);

    $this->actingAs($user)
        ->deleteJson("/{$adminDir}/notifications/{$notification->id}")
        ->assertOk()
        ->assertJson(['success' => true]);

    expect(Notification::find($notification->id))->toBeNull();
});

test('user cannot delete another users notification', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $adminDir = config('frnkln.admin_dir', 'dashboard');

    $notificationB = Notification::factory()->create([
        'user_id' => $userB->id,
    ]);

    $this->actingAs($userA)
        ->deleteJson("/{$adminDir}/notifications/{$notificationB->id}")
        ->assertForbidden();

    expect(Notification::find($notificationB->id))->not->toBeNull();
});

test('user can clear all their read notifications', function () {
    $user = User::factory()->create();
    $adminDir = config('frnkln.admin_dir', 'dashboard');

    Notification::factory()->count(3)->create([
        'user_id' => $user->id,
        'read_at' => now(),
    ]);

    Notification::factory()->create([
        'user_id' => $user->id,
        'read_at' => null,
    ]);

    $this->actingAs($user)
        ->deleteJson("/{$adminDir}/notifications/clear-read")
        ->assertOk()
        ->assertJson(['success' => true, 'deleted_count' => 3]);

    expect(Notification::where('user_id', $user->id)->count())->toBe(1);
});

test('notification icons resolve to specific related hugeicons', function () {
    expect(IconService::resolveNotificationIcon('system.security.login', 'IconShieldCheck'))->toBe('login-01')
        ->and(IconService::resolveNotificationIcon('system.security.password_changed', 'IconKey'))->toBe('lock-password')
        ->and(IconService::resolveNotificationIcon('system.security.password_reset', 'IconKey'))->toBe('key-01')
        ->and(IconService::resolveNotificationIcon('system.security.2fa_enabled', 'IconShieldLock'))->toBe('finger-access')
        ->and(IconService::resolveNotificationIcon('system.security.2fa_disabled', 'IconShieldOff'))->toBe('shield-ban')
        ->and(IconService::resolveNotificationIcon('content.page.created', 'IconFileText'))->toBe('file-add')
        ->and(IconService::resolveNotificationIcon('content.page.updated', 'IconFileText'))->toBe('file-edit')
        ->and(IconService::resolveNotificationIcon('content.blueprints.deleted', 'IconTrash'))->toBe('delete-02')
        ->and(IconService::resolveNotificationIcon('system.menu.updated', 'IconMenu2'))->toBe('menu-01')
        ->and(IconService::resolveNotificationIcon('content.media.deleted', 'IconTrashX'))->toBe('image-delete-01')
        ->and(IconService::resolveNotificationIcon('content.media.uploaded', 'IconPhoto'))->toBe('image-upload')
        ->and(IconService::resolveNotificationIcon('content.contact.created', 'IconMail'))->toBe('mail-receive-01');
});

test('notification icons resolve to specific related hugeicons (second copy)', function () {
    expect(IconService::resolveNotificationIcon('system.security.login', 'IconShieldCheck'))->toBe('login-01')
        ->and(IconService::resolveNotificationIcon('system.security.password_changed', 'IconKey'))->toBe('lock-password')
        ->and(IconService::resolveNotificationIcon('system.security.password_reset', 'IconKey'))->toBe('key-01')
        ->and(IconService::resolveNotificationIcon('system.security.2fa_enabled', 'IconShieldLock'))->toBe('finger-access')
        ->and(IconService::resolveNotificationIcon('system.security.2fa_disabled', 'IconShieldOff'))->toBe('shield-ban')
        ->and(IconService::resolveNotificationIcon('content.page.created', 'IconFileText'))->toBe('file-add')
        ->and(IconService::resolveNotificationIcon('content.page.updated', 'IconFileText'))->toBe('file-edit')
        ->and(IconService::resolveNotificationIcon('content.blueprints.deleted', 'IconTrash'))->toBe('delete-02')
        ->and(IconService::resolveNotificationIcon('system.menu.updated', 'IconMenu2'))->toBe('menu-01')
        ->and(IconService::resolveNotificationIcon('content.media.deleted', 'IconTrashX'))->toBe('image-delete-01')
        ->and(IconService::resolveNotificationIcon('content.media.uploaded', 'IconPhoto'))->toBe('image-upload')
        ->and(IconService::resolveNotificationIcon('content.contact.created', 'IconMail'))->toBe('mail-receive-01');
});

test('notifications filters follow the smart table toolbar pattern', function () {
    $user = User::factory()->create();
    Notification::factory()->create(['user_id' => $user->id, 'plugin' => 'blog']);

    $html = $this->actingAs($user)->get(route('notifications.index'))->assertOk()->getContent();

    expect($html)
        ->toContain(' pl-9 h-9')
        ->toContain('border-dashed')
        ->toContain(__('common.clear_filter'))
        ->not->toContain('x-cloak style="display: none;"')
        ->not->toContain('class="absolute left-0 mt-2 w-40 rounded-md');
});

test('notifications pagination is rendered outside the list card like smart tables', function () {
    $user = User::factory()->create();
    Notification::factory()->count(20)->create(['user_id' => $user->id]);

    $html = $this->actingAs($user)->get(route('notifications.index', ['status' => 'all']))->assertOk()->getContent();

    $cardEnd = strrpos($html, 'data-slot="card-content"');
    $paginationText = __('common.showing_entries', ['from' => 1, 'until' => 15, 'total' => 20]);

    expect($html)->toContain($paginationText)
        ->and(strpos($html, $paginationText))->toBeGreaterThan($cardEnd)
        ->and($html)->toContain('page=2')
        ->and($html)->toContain('status=all');
});
