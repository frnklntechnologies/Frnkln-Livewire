<?php

namespace App\Http\Controllers\Concerns;

use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;
use Frnkln\Support\Helpers;

trait DispatchesCrudNotifications
{
    /**
     * Dispatch a CRUD notification to admins and the actor.
     * Wrapped in a try/catch so it never breaks the primary request.
     */
    protected function notifyAdmins(
        mixed $user,
        string $type,
        string $titleKey,
        string $messageKey,
        array $messageParams = [],
        string $icon = 'IconInfo',
        string $level = 'info',
        string $actionUrl = '',
        string $plugin = 'core',
        ?string $entityType = null,
        ?int $entityId = null,
        array $data = [],
    ): void {
        try {
            $adminDir = Helpers::adminPrefix();

            app(NotificationService::class)->notifyAdminsAndActor(
                $user,
                NotificationData::make(
                    userId: 0,
                    type: $type,
                    title: __($titleKey),
                    message: __($messageKey, $messageParams),
                    icon: $icon,
                    level: $level,
                    actionUrl: str_starts_with($actionUrl, '/')
                        ? $actionUrl
                        : "/{$adminDir}/{$actionUrl}",
                    plugin: $plugin,
                    entityType: $entityType,
                    entityId: $entityId,
                    data: $data,
                )
            );
        } catch (\Throwable) {
            // Notification failure must never break the primary request flow.
        }
    }
}
