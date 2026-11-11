<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('settings')->truncate();

        $settings = [
            [
                'key' => 'theme.date_format',
                'value' => 'F j, Y',
            ],
            [
                'key' => 'plugins.enabled',
                'value' => '{"0":"media-manager", "1":"slider", "2":"blog", "3":"members"}',
            ],
            [
                'key' => 'theme.seo_index',
                'value' => '1',
            ],
            [
                'key' => 'blog.enable_schema',
                'value' => '1',
            ],
            [
                'key' => 'general.timezone',
                'value' => 'UTC',
            ],
            [
                'key' => 'general.default_locale',
                'value' => 'en_US',
            ],
            [
                'key' => 'theme.site_title',
                'value' => 'Luuma',
            ],
            [
                'key' => 'theme.copyright',
                'value' => '© %Y. Frnkln Technologies. All rights reserved.',
            ],
            [
                'key' => 'blog.posts_per_page',
                'value' => '10',
            ],
            [
                'key' => 'blog.blog_page',
                'value' => '2',
            ],
            [
                'key' => 'general.layout_style',
                'value' => 'header',
            ],
            [
                'key' => 'general.error_reporting',
                'value' => '0',
            ],
            [
                'key' => 'general.admin_title',
                'value' => 'Luuma',
            ],
            [
                'key' => 'general.enable_locale_selector',
                'value' => '0',
            ],
            [
                'key' => 'general.enable_idle_timeout',
                'value' => '0',
            ],
            [
                'key' => 'general.idle_timeout_minutes',
                'value' => '15',
            ],
            [
                'key' => 'general.auth_layout',
                'value' => 'card',
            ],
            [
                'key' => 'tables.pagination_type',
                'value' => 'numbers',
            ],
            [
                'key' => 'tables.show_column_visibility',
                'value' => '1',
            ],
            [
                'key' => 'tables.show_export_button',
                'value' => '0',
            ],
        ];

        foreach ($settings as $setting) {
            $setting['created_at'] = now();
            $setting['updated_at'] = now();

            DB::table('settings')->updateOrInsert(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
