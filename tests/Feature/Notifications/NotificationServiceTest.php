<?php

use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->service = app(NotificationService::class);
});

test('it creates a notification using NotificationData DTO', function () {
    $user = User::factory()->create();

    $dto = NotificationData::make(
        userId: $user->id,
        type: 'blog.post.published',
        title: 'Novo Post Publicado',
        message: 'O post #100 foi publicado.',
        icon: 'IconArticle',
        level: 'info',
        actionUrl: '/blog/posts/100',
        plugin: 'blog',
        data: ['post_id' => 100]
    );

    $notification = $this->service->send($dto);

    expect($notification)->toBeInstanceOf(Notification::class)
        ->and($notification->user_id)->toBe($user->id)
        ->and($notification->type)->toBe('blog.post.published')
        ->and($notification->title)->toBe('Novo Post Publicado')
        ->and($notification->message)->toBe('O post #100 foi publicado.')
        ->and($notification->icon)->toBe('IconArticle')
        ->and($notification->level)->toBe('info')
        ->and($notification->action_url)->toBe('/blog/posts/100')
        ->and($notification->plugin)->toBe('blog')
        ->and($notification->data)->toBe(['post_id' => 100])
        ->and($notification->read_at)->toBeNull();
});

test('it sends notifications to multiple users in bulk', function () {
    $users = User::factory()->count(3)->create();

    $template = NotificationData::make(
        userId: 0,
        type: 'finance.invoice.overdue',
        title: 'Fatura Vencida',
        message: 'Uma fatura está vencida.',
        level: 'warning'
    );

    $created = $this->service->sendToUsers($users, $template);

    expect($created)->toHaveCount(3)
        ->and(Notification::count())->toBe(3);

    foreach ($users as $user) {
        expect(Notification::where('user_id', $user->id)->exists())->toBeTrue();
    }
});

test('it sends notifications to all users with a specific role', function () {
    $role = Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web']);

    $manager1 = User::factory()->create();
    $manager1->assignRole($role);

    $manager2 = User::factory()->create();
    $manager2->assignRole($role);

    $regularUser = User::factory()->create();

    $template = NotificationData::make(
        userId: 0,
        type: 'system.maintenance',
        title: 'Manutenção Programada',
        message: 'O sistema entrará em manutenção às 22h.'
    );

    $notifications = $this->service->sendToRole('Manager', $template);

    expect($notifications)->toHaveCount(2);
    expect(Notification::where('user_id', $manager1->id)->exists())->toBeTrue();
    expect(Notification::where('user_id', $manager2->id)->exists())->toBeTrue();
    expect(Notification::where('user_id', $regularUser->id)->exists())->toBeFalse();
});

test('it sends notifications to system admins via sendToAdmins', function () {
    $adminRole = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);

    $adminUser1 = User::factory()->create();
    $adminUser1->assignRole($adminRole);
    $adminUser2 = User::factory()->create();
    $adminUser2->assignRole($adminRole);
    $regularUser = User::factory()->create();

    $template = NotificationData::make(
        userId: 0,
        type: 'system.alert',
        title: 'Alerta do Sistema',
        message: 'Mensagem de teste'
    );

    $notifications = $this->service->sendToAdmins($template);

    expect($notifications)->toHaveCount(2);
    expect(Notification::where('user_id', $adminUser1->id)->exists())->toBeTrue();
    expect(Notification::where('user_id', $adminUser2->id)->exists())->toBeTrue();
    expect(Notification::where('user_id', $regularUser->id)->exists())->toBeFalse();
});

test('it calculates unread count and marks all as read', function () {
    $user = User::factory()->create();

    Notification::factory()->count(4)->create([
        'user_id' => $user->id,
        'read_at' => null,
    ]);

    Notification::factory()->create([
        'user_id' => $user->id,
        'read_at' => now(),
    ]);

    expect($this->service->getUnreadCount($user))->toBe(4);

    $updated = $this->service->markAllAsRead($user);

    expect($updated)->toBe(4)
        ->and($this->service->getUnreadCount($user))->toBe(0);
});

test('it purges old read notifications older than given days', function () {
    $user = User::factory()->create();

    // 1. Read 40 days ago (should be purged)
    Notification::factory()->create([
        'user_id' => $user->id,
        'read_at' => now()->subDays(40),
    ]);

    // 2. Read 5 days ago (should NOT be purged)
    Notification::factory()->create([
        'user_id' => $user->id,
        'read_at' => now()->subDays(5),
    ]);

    // 3. Unread created 50 days ago (should NOT be purged)
    Notification::factory()->create([
        'user_id' => $user->id,
        'read_at' => null,
        'created_at' => now()->subDays(50),
    ]);

    $deleted = $this->service->purgeOldReadNotifications(30);

    expect($deleted)->toBe(1)
        ->and(Notification::count())->toBe(2);
});
