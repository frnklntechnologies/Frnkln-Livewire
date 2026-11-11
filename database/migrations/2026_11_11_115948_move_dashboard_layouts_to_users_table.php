<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-user dashboard layouts used to live in the global `settings` table as
 * `dashboard.layout.user_{id}`, so every request loaded every user's layout and
 * rows were orphaned when users were deleted. They now live on the user row.
 */
return new class extends Migration
{
    private const PREFIX = 'dashboard.layout.user_';

    public function up(): void
    {
        if (! Schema::hasColumn('users', 'dashboard_layout')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('dashboard_layout')->nullable();
            });
        }

        DB::table('settings')
            ->where('key', 'like', self::PREFIX.'%')
            ->orderBy('id')
            ->each(function (object $row): void {
                $userId = (int) substr($row->key, strlen(self::PREFIX));
                $layout = json_decode((string) $row->value, true);

                if ($userId > 0 && is_array($layout)) {
                    DB::table('users')->where('id', $userId)->update(['dashboard_layout' => json_encode($layout)]);
                }
            });

        DB::table('settings')->where('key', 'like', self::PREFIX.'%')->delete();
        Cache::forget('settings.all_map.v2');
    }

    public function down(): void
    {
        DB::table('users')->whereNotNull('dashboard_layout')->orderBy('id')->each(function (object $user): void {
            DB::table('settings')->updateOrInsert(
                ['key' => self::PREFIX.$user->id],
                ['value' => $user->dashboard_layout, 'created_at' => now(), 'updated_at' => now()],
            );
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('dashboard_layout');
        });

        Cache::forget('settings.all_map.v2');
    }
};
