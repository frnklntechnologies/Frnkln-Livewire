<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The public-site admin bar switch moved from Settings → Theme (`theme.show_admin_bar`) to
     * Settings → General (`general.show_admin_bar`): keep the value already chosen.
     */
    public function up(): void
    {
        $this->move('theme.show_admin_bar', 'general.show_admin_bar');
    }

    public function down(): void
    {
        $this->move('general.show_admin_bar', 'theme.show_admin_bar');
    }

    private function move(string $from, string $to): void
    {
        $old = DB::table('settings')->where('key', $from)->first();

        if ($old && ! DB::table('settings')->where('key', $to)->exists()) {
            DB::table('settings')->insert(['key' => $to, 'value' => $old->value, 'created_at' => now(), 'updated_at' => now()]);
        }

        DB::table('settings')->where('key', $from)->delete();

        foreach (['settings.all_map.v2', 'theme_settings', 'theme_settings_map'] as $key) {
            Cache::forget($key);
        }
    }
};
