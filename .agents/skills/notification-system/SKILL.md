---
name: notification-system
description: 'Use this skill whenever creating, sending, customizing, or listening to notifications across the application and plugins (Blog, Media, Slider, etc.). Covers: App\Services\NotificationService, App\Support\Notifications\NotificationData, Events & Queued Listeners, target audiences, notification levels (info, success, warning, danger), Blade Hugeicons, action URLs, mandatory translations (pt_BR & en), Notification Center Blade views, and toasts (<x-ui.toast-group>).'
license: MIT
metadata:
  author: frnkln
---

# Centralized Notification System

The application has a **centralized notification system** designed so that the core and any plugin (Blog, Media Manager, Slider, etc.) can send notifications displayed on the global Notification Center (`/dashboard/notifications` and the topbar `NotificationBell` popover) without creating independent notification tables or interfaces per plugin.

---

## Architecture Overview

1. **Database Table**: `notifications` (PostgreSQL with UUID primary key, indexed by `user_id`, `read_at`, `plugin`, `level`, `created_at`).
2. **DTO**: `App\Support\Notifications\NotificationData` (Encapsulates and validates notification attributes).
3. **Core Service**: `App\Services\NotificationService` (Singleton providing `send()`, `sendToUser()`, `sendToMany()`, `sendToRole()`, `sendToCompany()`, `sendToAdmins()`, `unreadCount()`, `markAsRead()`, `markAllAsRead()`, `purgeOldNotifications()`).
4. **Decoupled Delivery via Events & Queued Listeners**: Plugins dispatch domain events (e.g. `ServiceOrderCompleted`, `Login`, `TwoFactorAuthenticationConfirmed`) and async listeners/subscribers dispatch notifications via `NotificationService`.
5. **Frontend**: Global `NotificationBell` in `AppSidebarHeader` and `AppHeader`, plus dedicated full page `/dashboard/notifications`.
6. **Mandatory Bilingual Translations**: **NO HARDCODED STRINGS**. Every notification title and message MUST use translation keys defined in both `pt_BR` and `en`.

---

## 1. Mandatory Translations & Localization Standard

### Rule: Never Hardcode Notification Strings
All notification titles and messages **must** use Laravel's translation helper `__('key', [...])` on the backend and `useTrans()` on the frontend. Every new key must be defined in both **Portuguese (`pt_BR`)** and **English (`en`)**.

### Translation File Structure

#### A. Core & Security Notifications
- Path: `resources/lang/pt_BR/notifications.php` & `resources/lang/en/notifications.php`
- Group under the `'events'` key:

```php
// resources/lang/pt_BR/notifications.php
return [
    'events' => [
        'login' => [
            'title' => 'Novo Acesso à Conta',
            'message' => 'Um novo login foi realizado na sua conta em :time (IP: :ip).',
        ],
        'password_changed' => [
            'title' => 'Senha Alterada',
            'message' => 'A senha da sua conta foi alterada com sucesso.',
        ],
        '2fa_enabled' => [
            'title' => 'Autenticação 2FA Ativada',
            'message' => 'A autenticação em dois fatores (2FA) foi ativada com sucesso para a sua conta.',
        ],
    ],
];
```

```php
// resources/lang/en/notifications.php
return [
    'events' => [
        'login' => [
            'title' => 'New Account Login',
            'message' => 'A new login to your account was detected at :time (IP: :ip).',
        ],
        'password_changed' => [
            'title' => 'Password Changed',
            'message' => 'Your account password has been changed successfully.',
        ],
        '2fa_enabled' => [
            'title' => '2FA Authentication Enabled',
            'message' => 'Two-factor authentication (2FA) has been enabled for your account.',
        ],
    ],
];
```

#### B. Plugin Notifications (Blog, Media Manager, Slider, etc.)
- Path: `resources/plugins/{plugin}/resources/lang/pt_BR/notifications.php` & `resources/plugins/{plugin}/resources/lang/en/notifications.php`
- Loaded via `loadTranslationsFrom(..., '{plugin}')`.
- Accessed in PHP as `__('{plugin}::notifications.<key>.title')` and `__('{plugin}::notifications.<key>.message', [...])`.

```php
// resources/plugins/blog/resources/lang/pt_BR/notifications.php
return [
    'post_published' => [
        'title' => 'Novo Artigo Publicado',
        'message' => 'O artigo ":title" foi publicado por :author.',
    ],
    'comment_received' => [
        'title' => 'Novo Comentário Recebido',
        'message' => ':author comentou no artigo ":title".',
    ],
];
```

---

## 2. How to Send Notifications in PHP

### Option A: Sending to a User or Target Audience (Recommended for Plugins)

```php
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;

app(NotificationService::class)->sendToUser(
    $author,
    NotificationData::make(
        userId: $author->id,
        type: 'blog.post.published',
        title: __('blog::notifications.post_published.title'),
        message: __('blog::notifications.post_published.message', [
            'title' => $post->title,
            'author' => $user->name,
        ]),
        icon: 'IconArticle',
        level: 'info', // 'info' | 'success' | 'warning' | 'error'
        actionUrl: route('blog.posts.edit', $post->id, false),
        plugin: 'blog',
        entityType: get_class($post),
        entityId: $post->id,
        data: ['post_id' => $post->id, 'title' => $post->title]
    )
);
```

### Option B: Sending to a Specific User (Security & Account Alerts)

```php
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;

app(NotificationService::class)->send(
    NotificationData::make(
        userId: $user->id,
        type: 'system.security.login',
        title: __('notifications.events.login.title'),
        message: __('notifications.events.login.message', [
            'time' => now()->format('d/m/Y H:i'),
            'ip' => request()->ip() ?? '127.0.0.1',
        ]),
        icon: 'IconShieldCheck',
        level: 'info',
        actionUrl: '/dashboard/account/profile',
        plugin: 'core',
        companyId: $user->company_id,
        data: ['ip' => request()->ip()]
    )
);
```

---

## 3. Decoupling via Events & Listeners

Whenever possible, decouple notification triggers using Laravel Events and Subscribers / Listeners:

### Example: Security Event Subscriber

```php
namespace App\Listeners;

use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

class SendSecurityNotificationListener
{
    public function __construct(
        protected NotificationService $notificationService,
    ) {}

    public function handleLogin(Login $event): void
    {
        $user = $event->user;
        if (! $user) return;

        $this->notificationService->send(
            NotificationData::make(
                userId: $user->id,
                type: 'system.security.login',
                title: __('notifications.events.login.title'),
                message: __('notifications.events.login.message', [
                    'time' => now()->format('d/m/Y H:i'),
                    'ip' => request()->ip() ?? '127.0.0.1',
                ]),
                icon: 'IconShieldCheck',
                level: 'info',
                actionUrl: '/dashboard/account/profile',
                plugin: 'core',
                companyId: $user->company_id,
                data: ['ip' => request()->ip()]
            )
        );
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'handleLogin',
            PasswordReset::class => 'handlePasswordReset',
            TwoFactorAuthenticationConfirmed::class => 'handle2FAConfirmed',
            TwoFactorAuthenticationDisabled::class => 'handle2FADisabled',
        ];
    }
}
```

---

## 4. Notification Levels & Icons

| Level | Badge / Status Color | Appropriate Use Cases |
| :--- | :--- | :--- |
| `info` | Blue (`text-blue-500 bg-blue-500/10`) | General events, logins, new appointments, OS opened, 2FA updates |
| `success` | Emerald (`text-emerald-500 bg-emerald-500/10`) | OS completed, quote approved by client, subscription paid, NFS-e authorized |
| `warning` | Amber (`text-amber-500 bg-amber-500/10`) | Quote rejected, low stock alert, password changed, certificate expiring soon |
| `error` | Rose (`text-rose-500 bg-rose-500/10`) | NFS-e rejected by SEFAZ, critical payment failure, critical system errors |

### Recommended Blade Hugeicons:
- General & Tools: `<x-hugeicons-wrench-01>`, `<x-hugeicons-clock-01>`, `<x-hugeicons-calendar-01>`
- Documents & Records: `<x-hugeicons-file-check-02>`, `<x-hugeicons-file-02>`, `<x-hugeicons-invoice-01>`
- Security & Auth: `<x-hugeicons-shield-check>`, `<x-hugeicons-shield-security>`, `<x-hugeicons-key-01>`
- Financial & Billing: `<x-hugeicons-credit-card>`, `<x-hugeicons-coins-01>`, `<x-hugeicons-alert-02>`

---

## 5. Frontend UI, Blade & Toasts

### 5.1 Real-Time Flash & Toast Feedback
Toasts are rendered by `<x-ui.toast-group>` (stacked, expands on hover). From a controller, flash a session message; from Alpine/JS, call `window.$toast`:
```php
session()->flash('success', __('...'));   // shown by <x-ui.toast-group> on the next page
```
```js
window.$toast.success('...');            // Alpine / JS: success | error | warning | info
```

### 5.2 Notification Center Blade Component
Notifications are rendered in the global Notification Center (`resources/dashboard/views/pages/notifications/index.blade.php`) and the topbar `<x-notifications.notification-bell />`:

```blade
<div class="flex items-start gap-3 p-4 rounded-xl border bg-card transition-colors hover:bg-muted/40">
    <div class="mt-0.5 shrink-0">
        @if($notification->level === 'success')
            <x-hugeicons-checkmark-circle-02 class="size-5 text-emerald-500" />
        @elseif($notification->level === 'warning')
            <x-hugeicons-alert-02 class="size-5 text-amber-500" />
        @elseif($notification->level === 'danger' || $notification->level === 'error')
            <x-hugeicons-cancel-circle class="size-5 text-rose-500" />
        @else
            <x-hugeicons-information-circle class="size-5 text-blue-500" />
        @endif
    </div>
    
    <div class="flex-1 min-w-0">
        <h4 class="font-medium text-sm text-foreground">{{ $notification->title }}</h4>
        <p class="text-xs text-muted-foreground mt-0.5 leading-relaxed">{{ $notification->message }}</p>
        <span class="text-[11px] text-muted-foreground/70 mt-1 block">
            {{ $notification->created_at->diffForHumans() }}
        </span>
    </div>

    @if($notification->action_url)
        <a href="{{ $notification->action_url }}" class="shrink-0 text-xs text-primary font-medium hover:underline self-center">
            {{ __('common.view') }}
        </a>
    @endif
</div>
```
