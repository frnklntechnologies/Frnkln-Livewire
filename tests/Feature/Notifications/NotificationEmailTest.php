<?php

use App\Mail\AppNotificationMail;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
});

test('notification service sends email when email channel is enabled', function () {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'notification_preferences' => [
            'enabled' => true,
            'channels' => ['in_app' => true, 'email' => true, 'sound' => true],
            'categories' => ['security' => true, 'system' => true, 'content' => true],
        ],
    ]);

    $service = app(NotificationService::class);

    $service->send(
        NotificationData::make(
            userId: $user->id,
            type: 'system.security.login',
            title: 'Novo Acesso à Conta',
            message: 'Login realizado em 10/09/2026 19:30.',
            data: ['ip' => '192.168.1.50', 'time' => '10/09/2026 19:30']
        )
    );

    Mail::assertSent(AppNotificationMail::class, function (AppNotificationMail $mail) use ($user) {
        return $mail->hasTo($user->email) &&
            $mail->emailSubject === 'Novo Acesso à Conta' &&
            str_contains($mail->htmlContent, '192.168.1.50');
    });

    expect(Notification::where('user_id', $user->id)->count())->toBe(1);
});

test('notification service does not send email when email channel is disabled', function () {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'notification_preferences' => [
            'enabled' => true,
            'channels' => ['in_app' => true, 'email' => false, 'sound' => true],
            'categories' => ['security' => true, 'system' => true, 'content' => true],
        ],
    ]);

    $service = app(NotificationService::class);

    $service->send(
        NotificationData::make(
            userId: $user->id,
            type: 'system.security.login',
            title: 'Novo Acesso à Conta',
            message: 'Login realizado em 10/09/2026 19:30.',
        )
    );

    Mail::assertNothingSent();
    // in-app notification should still be saved
    expect(Notification::where('user_id', $user->id)->count())->toBe(1);
});

test('notification service skips in-app database record when in_app channel is disabled but sends email', function () {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'notification_preferences' => [
            'enabled' => true,
            'channels' => ['in_app' => false, 'email' => true, 'sound' => true],
            'categories' => ['security' => true, 'system' => true, 'content' => true],
        ],
    ]);

    $service = app(NotificationService::class);

    $service->send(
        NotificationData::make(
            userId: $user->id,
            type: 'system.security.password_changed',
            title: 'Senha Alterada',
            message: 'A senha da sua conta foi alterada.',
        )
    );

    // Email should be sent
    Mail::assertSent(AppNotificationMail::class, function (AppNotificationMail $mail) use ($user) {
        return $mail->hasTo($user->email) &&
            str_contains($mail->htmlContent, 'Senha Alterada');
    });

    // In-app notification record should NOT be created
    expect(Notification::where('user_id', $user->id)->count())->toBe(0);
});

test('notification service does not send email when master switch is disabled', function () {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'notification_preferences' => [
            'enabled' => false,
            'channels' => ['in_app' => true, 'email' => true, 'sound' => true],
            'categories' => ['security' => true, 'system' => true, 'content' => true],
        ],
    ]);

    $service = app(NotificationService::class);

    $service->send(
        NotificationData::make(
            userId: $user->id,
            type: 'system.security.login',
            title: 'Novo Acesso',
            message: 'Login detectado.',
        )
    );

    Mail::assertNothingSent();
    expect(Notification::where('user_id', $user->id)->count())->toBe(0);
});

test('notification service does not send email when category is disabled', function () {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'notification_preferences' => [
            'enabled' => true,
            'channels' => ['in_app' => true, 'email' => true, 'sound' => true],
            'categories' => ['security' => false, 'system' => true, 'content' => true],
        ],
    ]);

    $service = app(NotificationService::class);

    $service->send(
        NotificationData::make(
            userId: $user->id,
            type: 'system.security.login',
            title: 'Novo Acesso',
            message: 'Login detectado.',
        )
    );

    Mail::assertNothingSent();
    expect(Notification::where('user_id', $user->id)->count())->toBe(0);
});

test('general notifications use general template', function () {
    $user = User::factory()->create([
        'email' => 'user@example.com',
        'notification_preferences' => [
            'enabled' => true,
            'channels' => ['in_app' => true, 'email' => true, 'sound' => true],
            'categories' => ['security' => true, 'system' => true, 'content' => true],
        ],
    ]);

    $service = app(NotificationService::class);

    $service->send(
        NotificationData::make(
            userId: $user->id,
            type: 'system.general',
            title: 'Atualização do Sistema',
            message: 'Nova versão 2.0 instalada com sucesso.',
        )
    );

    Mail::assertSent(AppNotificationMail::class, function (AppNotificationMail $mail) use ($user) {
        return $mail->hasTo($user->email) &&
            str_contains($mail->htmlContent, 'Atualização do Sistema') &&
            str_contains($mail->htmlContent, 'Nova versão 2.0 instalada com sucesso.');
    });
});
