<?php

namespace App\Services;

use App\Mail\AppNotificationMail;
use App\Models\Notification;
use App\Models\User;
use App\Support\Notifications\NotificationData;
use Frnkln\Plugins\PluginManager;
use Frnkln\Support\Helpers;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;

class NotificationService
{
    public function __construct(
        protected ?EmailService $emailService = null,
        protected ?SettingsService $settings = null,
        protected ?PluginManager $pluginManager = null,
    ) {
        $this->emailService ??= app(EmailService::class);
        $this->settings ??= app(SettingsService::class);
        $this->pluginManager ??= app()->bound(PluginManager::class) ? app(PluginManager::class) : null;
    }

    /**
     * Send a single notification.
     *
     * @param  NotificationData|array<string, mixed>  $data
     */
    public function send(NotificationData|array $data): ?Notification
    {
        $dto = is_array($data) ? $this->arrayToDto($data) : $data;

        $user = User::find($dto->userId);
        if ($user) {
            if (! $user->wantsNotifications()) {
                return null;
            }

            $category = $this->resolveCategory($dto->type);
            if ($category && ! $user->wantsNotificationCategory($category)) {
                return null;
            }

            $module = $this->resolveModule($dto);
            $wantsInApp = $user->wantsInAppNotification($module);
            $wantsEmail = $user->wantsEmailNotification($module);

            if (! $wantsInApp && ! $wantsEmail) {
                return null;
            }
        } else {
            $wantsInApp = true;
            $wantsEmail = false;
        }

        $notification = null;
        if ($wantsInApp) {
            $notification = Notification::create($dto->toArray());
        }

        if ($user && $wantsEmail) {
            $this->sendEmailNotification($user, $dto);
        }

        return $notification;
    }

    /**
     * Send a notification to multiple users.
     *
     * @param  iterable<User|int>  $users
     * @param  NotificationData|array<string, mixed>  $dataTemplate
     * @return Collection<int, Notification>
     */
    public function sendToUsers(iterable $users, NotificationData|array $dataTemplate, ?int $exceptUserId = null): Collection
    {
        $template = is_array($dataTemplate) ? $this->arrayToDto($dataTemplate) : $dataTemplate;
        $created = collect();

        DB::transaction(function () use ($users, $template, $exceptUserId, &$created) {
            $category = $this->resolveCategory($template->type);
            $module = $this->resolveModule($template);

            foreach ($users as $user) {
                $userModel = $user instanceof User ? $user : User::find($user);
                if (! $userModel) {
                    continue;
                }

                if ($exceptUserId && (int) $userModel->id === (int) $exceptUserId) {
                    continue;
                }

                if (! $userModel->wantsNotifications()) {
                    continue;
                }

                if ($category && ! $userModel->wantsNotificationCategory($category)) {
                    continue;
                }

                $wantsInApp = $userModel->wantsInAppNotification($module);
                $wantsEmail = $userModel->wantsEmailNotification($module);

                if (! $wantsInApp && ! $wantsEmail) {
                    continue;
                }

                $data = new NotificationData(
                    userId: $userModel->id,
                    type: $template->type,
                    title: $template->title,
                    message: $template->message,
                    icon: $template->icon,
                    level: $template->level,
                    actionUrl: $template->actionUrl,
                    plugin: $template->plugin,
                    entityType: $template->entityType,
                    entityId: $template->entityId,
                    data: $template->data,
                );

                if ($wantsInApp) {
                    $created->push(Notification::create($data->toArray()));
                }

                if ($wantsEmail) {
                    $this->sendEmailNotification($userModel, $data);
                }
            }
        });

        return $created;
    }

    /**
     * Send a notification to all users with specific role(s).
     *
     * @param  string|array<int, string>  $role
     * @param  NotificationData|array<string, mixed>  $dataTemplate
     * @return Collection<int, Notification>
     */
    public function sendToRole(string|array $role, NotificationData|array $dataTemplate, ?int $exceptUserId = null): Collection
    {
        $roleNames = (array) $role;
        $existingRoles = Role::whereIn('name', $roleNames)->pluck('name')->all();

        if (empty($existingRoles)) {
            return collect();
        }

        $query = User::where('is_active', true);
        if ($exceptUserId) {
            $query->where('id', '!=', $exceptUserId);
        }

        $users = $query->role($existingRoles)->get();

        return $this->sendToUsers($users, $dataTemplate, $exceptUserId);
    }

    /**
     * Send a notification to all users with a specific permission.
     *
     * @param  NotificationData|array<string, mixed>  $dataTemplate
     * @return Collection<int, Notification>
     */
    public function sendToPermission(string $permission, NotificationData|array $dataTemplate, ?int $exceptUserId = null): Collection
    {
        $query = User::permission($permission)->where('is_active', true);
        if ($exceptUserId) {
            $query->where('id', '!=', $exceptUserId);
        }

        $users = $query->get();

        return $this->sendToUsers($users, $dataTemplate, $exceptUserId);
    }

    /**
     * Send a notification to system Administrators.
     *
     * @param  NotificationData|array<string, mixed>  $dataTemplate
     * @return Collection<int, Notification>
     */
    public function sendToAdmins(NotificationData|array $dataTemplate, ?int $exceptUserId = null): Collection
    {
        return $this->sendToRole(['Super Admin', 'Admin'], $dataTemplate, $exceptUserId);
    }

    /**
     * Send notification to administrators and also to the actor if they are not an administrator.
     *
     * @param  NotificationData|array<string, mixed>  $dataTemplate
     * @return Collection<int, Notification>
     */
    public function notifyAdminsAndActor(?User $actor, NotificationData|array $dataTemplate): Collection
    {
        $dto = is_array($dataTemplate) ? $this->arrayToDto($dataTemplate) : $dataTemplate;
        $sent = $this->sendToAdmins($dto);

        if ($actor && ! $actor->hasAnyRole(['Super Admin', 'Admin'])) {
            $actorDto = NotificationData::make(
                userId: $actor->id,
                type: $dto->type,
                title: $dto->title,
                message: $dto->message,
                icon: $dto->icon,
                level: $dto->level,
                actionUrl: $dto->actionUrl,
                plugin: $dto->plugin,
                entityType: $dto->entityType,
                entityId: $dto->entityId,
                data: $dto->data,
            );
            $actorNotif = $this->send($actorDto);
            if ($actorNotif) {
                $sent->push($actorNotif);
            }
        }

        return $sent;
    }

    /**
     * Get the count of unread notifications for a user.
     */
    public function getUnreadCount(User|int $user): int
    {
        $userId = $user instanceof User ? $user->id : (int) $user;

        return Notification::unreadCountFor($userId);
    }

    /**
     * Get latest notifications for a user.
     *
     * @return Collection<int, Notification>
     */
    public function getLatest(User|int $user, int $limit = 5): Collection
    {
        $userId = $user instanceof User ? $user->id : (int) $user;

        return Notification::where('user_id', $userId)
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Mark all unread notifications for a user as read.
     */
    public function markAllAsRead(User|int $user): int
    {
        $userId = $user instanceof User ? $user->id : (int) $user;

        $updated = Notification::where('user_id', $userId)
            ->unread()
            ->update(['read_at' => now()]);

        Notification::flushUnreadCounts();

        return $updated;
    }

    /**
     * Delete read notifications older than given days.
     */
    public function purgeOldReadNotifications(int $days = 30): int
    {
        $cutoffDate = now()->subDays($days);

        return Notification::read()
            ->where('read_at', '<', $cutoffDate)
            ->delete();
    }

    /**
     * Helper to transform array to DTO.
     *
     * @param  array<string, mixed>  $data
     */
    protected function arrayToDto(array $data): NotificationData
    {
        return new NotificationData(
            userId: $data['user_id'] ?? $data['userId'] ?? 0,
            type: $data['type'] ?? 'system.general',
            title: $data['title'] ?? '',
            message: $data['message'] ?? '',
            icon: $data['icon'] ?? 'IconBell',
            level: $data['level'] ?? 'info',
            actionUrl: $data['action_url'] ?? $data['actionUrl'] ?? null,
            plugin: $data['plugin'] ?? null,
            entityType: $data['entity_type'] ?? $data['entityType'] ?? null,
            entityId: $data['entity_id'] ?? $data['entityId'] ?? null,
            data: $data['data'] ?? [],
        );
    }

    /**
     * Resolve notification category from type string.
     */
    protected function resolveCategory(string $type): ?string
    {
        if (str_contains($type, 'security')) {
            return 'security';
        }

        if (str_contains($type, 'system')) {
            return 'system';
        }

        if (str_contains($type, 'content')) {
            return 'content';
        }

        return null;
    }

    /**
     * Resolve module key from notification data.
     */
    public function resolveModule(NotificationData $dto): string
    {
        $plugin = $dto->plugin ? strtolower(trim($dto->plugin)) : null;
        $type = strtolower(trim($dto->type));

        if ($plugin && $plugin !== 'core') {
            $activePluginModules = $this->pluginManager
                ? $this->pluginManager->getNotificationModules()
                : (app()->bound(PluginManager::class) ? app(PluginManager::class)->getNotificationModules() : []);

            if (isset($activePluginModules[$plugin])) {
                return $plugin;
            }

            // Normalization for common aliases (e.g. media-manager -> media)
            $alias = match ($plugin) {
                'media-manager' => 'media',
                default => $plugin,
            };

            if (isset($activePluginModules[$alias])) {
                return $alias;
            }

            return $alias;
        }

        // Core or unscoped events
        return match (true) {
            str_contains($type, 'security') => 'security',
            str_contains($type, 'page') || str_contains($type, 'builder') => 'pages',
            str_contains($type, 'media') => 'media',
            str_contains($type, 'blog') => 'blog',
            str_contains($type, 'contact') => 'contacts',
            str_contains($type, 'blueprint') => 'blueprints',
            str_contains($type, 'slider') => 'slider',
            str_contains($type, 'member') => 'members',
            default => 'system',
        };
    }

    /**
     * Get core system notification modules.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCoreModules(): array
    {
        return [
            [
                'id' => 'security',
                'name' => __('profile.notifications_module_security_title'),
                'description' => __('profile.notifications_module_security_desc'),
                'icon' => 'Shield01Icon',
                'default_in_app' => true,
                'default_email' => true,
            ],
            [
                'id' => 'system',
                'name' => __('profile.notifications_module_system_title'),
                'description' => __('profile.notifications_module_system_desc'),
                'icon' => 'Server01Icon',
                'default_in_app' => true,
                'default_email' => true,
            ],
            [
                'id' => 'pages',
                'name' => __('profile.notifications_module_pages_title'),
                'description' => __('profile.notifications_module_pages_desc'),
                'icon' => 'TableIcon',
                'default_in_app' => true,
                'default_email' => false,
            ],
        ];
    }

    /**
     * Get list of configurable notification modules with metadata,
     * merging core modules with modules injected by active plugins.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getNotificationModulesDefinition(): array
    {
        $service = app(self::class);
        $core = $service->getCoreModules();

        $pluginModules = [];
        if ($service->pluginManager) {
            $pluginModules = array_values($service->pluginManager->getNotificationModules());
        } elseif (app()->bound(PluginManager::class)) {
            $pluginModules = array_values(app(PluginManager::class)->getNotificationModules());
        }

        return array_merge($core, $pluginModules);
    }

    /**
     * Send email notification if user enabled the email channel.
     */
    protected function sendEmailNotification(User $user, NotificationData $dto): void
    {
        if (empty($user->email)) {
            return;
        }

        $module = $this->resolveModule($dto);
        if (! $user->wantsEmailNotification($module)) {
            return;
        }

        try {
            $templateSlug = $this->resolveEmailTemplateSlug($dto->type);

            $adminDir = Helpers::adminPrefix();
            $actionUrl = $dto->actionUrl;
            if ($actionUrl && ! str_starts_with($actionUrl, 'http://') && ! str_starts_with($actionUrl, 'https://')) {
                $actionUrl = url($actionUrl);
            } elseif (! $actionUrl) {
                $actionUrl = url("/{$adminDir}/notifications");
            }

            $emailData = array_merge([
                'name' => $user->name,
                'title' => $dto->title,
                'message' => $dto->message,
                'action_url' => $actionUrl,
                'time' => now()->format('d/m/Y H:i'),
                'ip' => request()->ip() ?? '127.0.0.1',
            ], $dto->data ?? []);

            $html = $this->emailService->render($templateSlug, $emailData);

            $senderEmail = $this->settings->get('mail.sender_email') ?: config('mail.from.address');
            $senderName = $this->settings->get('mail.sender_name') ?: config('mail.from.name', config('app.name', 'System'));

            Mail::to($user->email)->send(
                new AppNotificationMail(
                    htmlContent: $html,
                    emailSubject: $dto->title ?: config('app.name', 'Notificação'),
                    senderEmail: $senderEmail,
                    senderName: $senderName,
                )
            );
        } catch (\Throwable $e) {
            Log::error('Failed sending notification email: '.$e->getMessage(), [
                'user_id' => $user->id,
                'type' => $dto->type,
            ]);
        }
    }

    /**
     * Resolve email template slug from notification type.
     */
    protected function resolveEmailTemplateSlug(string $type): string
    {
        return match ($type) {
            'system.security.login' => 'notification-security-login',
            'system.security.password_changed' => 'notification-security-password-changed',
            'system.security.password_reset' => 'notification-security-password-reset',
            'system.security.2fa_enabled' => 'notification-security-2fa-enabled',
            'system.security.2fa_disabled' => 'notification-security-2fa-disabled',
            default => 'notification-general',
        };
    }
}
