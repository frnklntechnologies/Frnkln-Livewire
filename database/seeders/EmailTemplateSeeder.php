<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use App\Services\EmailTemplateRegistry;
use Frnkln\Plugins\PluginManager;
use Illuminate\Database\Seeder;

class EmailTemplateSeeder extends Seeder
{
    public function run()
    {
        $coreTemplates = EmailTemplateRegistry::getCoreTemplates();

        foreach ($coreTemplates as $slug => $def) {
            EmailTemplate::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $def['name'],
                    'slug' => $slug,
                    'description' => $def['description'] ?? null,
                    'category' => $def['category'] ?? 'System',
                    'content' => $def['default_content'] ?? '',
                ]
            );
        }

        if (app()->bound(PluginManager::class)) {
            try {
                app(PluginManager::class)->syncEmailTemplates();
            } catch (\Throwable) {
                // Ignore if plugin tables or manifests are not ready
            }
        }
    }
}
