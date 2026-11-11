<?php

namespace App\Console\Commands;

use App\Services\NotificationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('notifications:purge {--days=30 : The number of days after which read notifications are purged}')]
#[Description('Purge old read notifications from the database')]
class PurgeOldNotificationsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(NotificationService $notificationService): int
    {
        $days = (int) $this->option('days');

        if ($days < 1) {
            $this->error('The --days option must be at least 1.');

            return self::FAILURE;
        }

        $this->info("Purging read notifications older than {$days} days...");

        $deletedCount = $notificationService->purgeOldReadNotifications($days);

        $this->info("Successfully purged {$deletedCount} old read notification(s).");

        return self::SUCCESS;
    }
}
