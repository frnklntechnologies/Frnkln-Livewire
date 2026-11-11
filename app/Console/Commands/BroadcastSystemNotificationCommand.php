<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\NotificationService;
use App\Support\Notifications\NotificationData;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('system:broadcast {title : The title of the notification} {message : The message body} {--level=info : Notification level (info, warning, success, destructive)} {--role= : Limit delivery to a specific role} {--action-url= : Optional URL for the notification action}')]
#[Description('Broadcast a system notification or announcement to all active users')]
class BroadcastSystemNotificationCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(NotificationService $notificationService): int
    {
        $title = (string) $this->argument('title');
        $message = (string) $this->argument('message');
        $level = (string) $this->option('level');
        $role = $this->option('role');
        $actionUrl = $this->option('action-url');

        $template = NotificationData::make(
            userId: 0,
            type: 'system.broadcast',
            title: $title,
            message: $message,
            icon: 'IconBell',
            level: $level,
            actionUrl: $actionUrl ?: null,
            plugin: 'core',
        );

        if ($role) {
            $this->info("Broadcasting system notification to users with role: {$role}...");
            $sent = $notificationService->sendToRole((string) $role, $template);
        } else {
            $this->info('Broadcasting system notification to all active users...');
            $users = User::where('is_active', true)->get();
            $sent = $notificationService->sendToUsers($users, $template);
        }

        $this->info("Successfully sent notification to {$sent->count()} user(s).");

        return self::SUCCESS;
    }
}
