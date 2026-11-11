<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('AuditLog model uses HasUuid, SoftDeletes, and HasFactory', function () {
    $user = User::factory()->create();

    $log = AuditLog::factory()->create([
        'user_id' => $user->id,
        'event' => 'custom_audit_event',
    ]);

    expect($log->uuid)->not->toBeNull();
    expect(strlen($log->uuid))->toBe(36);
    expect($log->event)->toBe('custom_audit_event');

    // Test soft delete
    $log->delete();

    expect(AuditLog::find($log->id))->toBeNull();
    expect(AuditLog::withTrashed()->find($log->id))->not->toBeNull();
    expect(AuditLog::withTrashed()->find($log->id)->deleted_at)->not->toBeNull();
});
