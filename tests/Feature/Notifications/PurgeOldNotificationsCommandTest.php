<?php

use App\Models\Notification;
use App\Models\User;

test('notifications:purge command deletes old read notifications', function () {
    $user = User::factory()->create();

    // 1. Read 35 days ago (should be purged)
    Notification::factory()->create([
        'user_id' => $user->id,
        'read_at' => now()->subDays(35),
    ]);

    // 2. Read 10 days ago (should NOT be purged)
    Notification::factory()->create([
        'user_id' => $user->id,
        'read_at' => now()->subDays(10),
    ]);

    // 3. Unread notification (should NOT be purged)
    Notification::factory()->create([
        'user_id' => $user->id,
        'read_at' => null,
    ]);

    $this->artisan('notifications:purge', ['--days' => 30])
        ->expectsOutputToContain('Successfully purged 1 old read notification(s).')
        ->assertSuccessful();

    expect(Notification::count())->toBe(2);
});
