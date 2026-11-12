<?php

use Frnkln\Themes\Settings\ThemeSettingsSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    /**
     * Theme options used to be stored as `theme.{field}`, shared by every theme. They are now scoped per theme
     * (`theme_options.{theme}.{field}`): the values stored so far belong to the theme active at migration time.
     * Site-wide settings of the core tabs (site title, logo, social links…) stay under `theme.*`.
     */
    public function up(): void
    {
        $themeId = $this->activeThemeId();
        if ($themeId === null) {
            return;
        }

        foreach ($this->fieldNames($themeId) as $field) {
            $old = DB::table('settings')->where('key', "theme.{$field}")->first();
            if (! $old) {
                continue;
            }

            $newKey = "theme_options.{$themeId}.{$field}";
            if (! DB::table('settings')->where('key', $newKey)->exists()) {
                DB::table('settings')->insert(['key' => $newKey, 'value' => $old->value, 'created_at' => now(), 'updated_at' => now()]);
            }

            DB::table('settings')->where('key', "theme.{$field}")->delete();
        }

        $this->clearCaches();
    }

    public function down(): void
    {
        $themeId = $this->activeThemeId();
        if ($themeId === null) {
            return;
        }

        foreach ($this->fieldNames($themeId) as $field) {
            $scoped = DB::table('settings')->where('key', "theme_options.{$themeId}.{$field}")->first();
            if ($scoped && ! DB::table('settings')->where('key', "theme.{$field}")->exists()) {
                DB::table('settings')->insert(['key' => "theme.{$field}", 'value' => $scoped->value, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        DB::table('settings')->where('key', 'like', 'theme_options.%')->delete();
        $this->clearCaches();
    }

    private function activeThemeId(): ?string
    {
        $value = DB::table('settings')->where('key', 'theme.active')->value('value');
        $decoded = is_string($value) ? json_decode($value, true) : null;
        $themeId = is_string($decoded) ? $decoded : ($value ?: config('frnkln.themes.default'));

        return is_string($themeId) && preg_match('/^[a-z0-9][a-z0-9\-]*$/', $themeId) ? $themeId : null;
    }

    /**
     * @return array<int, string>
     */
    private function fieldNames(string $themeId): array
    {
        $path = config('frnkln.themes.path', resource_path('themes')).'/'.$themeId;
        if (! File::isDirectory($path)) {
            return [];
        }

        $names = [];
        foreach ((array) (ThemeSettingsSchema::load($path)['sections'] ?? []) as $section) {
            foreach ((array) ($section['fields'] ?? []) as $field) {
                $name = is_array($field) ? ($field['name'] ?? null) : null;
                if (is_string($name) && ! in_array($name, ThemeSettingsSchema::RESERVED_FIELDS, true)) {
                    $names[] = $name;
                }
            }
        }

        return $names;
    }

    private function clearCaches(): void
    {
        foreach (['settings.all_map.v2', 'theme_settings', 'theme_settings_map'] as $key) {
            Cache::forget($key);
        }
    }
};
