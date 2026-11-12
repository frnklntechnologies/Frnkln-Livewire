<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Themes no longer have translations: drop the per-locale theme option values
     * (`theme_options.{theme}.{field}.{locale}`) and the translated site texts (`site_i18n.{locale}.{field}`).
     * The single (default-locale) values are kept.
     */
    public function up(): void
    {
        DB::table('settings')->where('key', 'like', 'site_i18n.%')->delete();

        $localeKeys = DB::table('settings')
            ->where('key', 'like', 'theme_options.%')
            ->pluck('key')
            ->filter(fn (string $key): bool => count(explode('.', $key)) === 4)
            ->all();

        if ($localeKeys !== []) {
            DB::table('settings')->whereIn('key', $localeKeys)->delete();
        }

        foreach (['settings.all_map.v2', 'theme_settings', 'theme_settings_map'] as $key) {
            Cache::forget($key);
        }
    }

    /**
     * The removed translations cannot be restored.
     */
    public function down(): void {}
};
