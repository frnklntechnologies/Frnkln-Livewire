<?php

namespace Frnkln\Plugins\Services;

use App\Forms\PluginSettingsForm;
use App\Models\EmailTemplate;
use Frnkln\Plugins\Contracts\SearchProviderInterface;
use Frnkln\Plugins\Facades\Hook;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

class PluginExtensionRegistry
{
    public ?array $cachedEmailTemplates = null;

    public ?array $cachedNotificationModules = null;

    public function clearCache(): void
    {
        $this->cachedEmailTemplates = null;
        $this->cachedNotificationModules = null;
    }

    /**
     * Synchronize plugin-provided email templates into the database.
     *
     * @param  array<string, array<string, mixed>>  $plugins
     */
    public function syncEmailTemplates(?string $pluginId, array $plugins): void
    {
        foreach ($plugins as $plugin) {
            if (! $plugin) {
                continue;
            }

            $configPath = $plugin['path'].'/config/email_templates.php';
            if (! File::exists($configPath)) {
                $configPath = $plugin['path'].'/config/email-templates.php';
            }

            if (File::exists($configPath)) {
                $templates = require $configPath;

                if (is_array($templates)) {
                    foreach ($templates as $key => $tpl) {
                        $slug = $tpl['slug'] ?? (is_string($key) ? $key : null);
                        if (! $slug) {
                            continue;
                        }

                        $name = $tpl['name'] ?? ucfirst(str_replace(['-', '_'], ' ', $slug));
                        $description = $tpl['description'] ?? null;
                        $category = $tpl['category'] ?? ($plugin['manifest']['name'] ?? ucfirst($plugin['manifest']['id']));
                        $content = $tpl['default_content'] ?? ($tpl['content'] ?? '');

                        $existing = EmailTemplate::where('slug', $slug)->first();
                        if ($existing) {
                            $existing->update([
                                'name' => $existing->name ?: $name,
                                'description' => $existing->description ?: $description,
                                'category' => $existing->category ?: $category,
                            ]);
                        } else {
                            EmailTemplate::create([
                                'name' => $name,
                                'slug' => $slug,
                                'description' => $description,
                                'category' => $category,
                                'content' => $content,
                            ]);
                        }
                    }
                }
            }
        }
    }

    /**
     * Collect email templates provided by active plugins.
     *
     * @param  array<string, array<string, mixed>>  $enabledPlugins
     * @return array<string, array<string, mixed>>
     */
    public function getEmailTemplates(array $enabledPlugins): array
    {
        if ($this->cachedEmailTemplates !== null) {
            return $this->cachedEmailTemplates;
        }

        $templates = [];

        foreach ($enabledPlugins as $plugin) {
            $configPath = $plugin['path'].'/config/email_templates.php';
            if (! File::exists($configPath)) {
                $configPath = $plugin['path'].'/config/email-templates.php';
            }

            if (File::exists($configPath)) {
                $pluginTemplates = require $configPath;

                if (is_array($pluginTemplates)) {
                    foreach ($pluginTemplates as $key => $template) {
                        $slug = $template['slug'] ?? (is_string($key) ? $key : null);
                        if (! $slug) {
                            continue;
                        }
                        $template['slug'] = $slug;
                        $template['category'] = $template['category'] ?? ($plugin['manifest']['name'] ?? ucfirst($plugin['manifest']['id']));
                        if (! isset($template['default_content']) && isset($template['content'])) {
                            $template['default_content'] = $template['content'];
                        }
                        $templates[$slug] = $template;
                    }
                }
            }
        }

        $templates = Hook::filter('plugins.email_templates', $templates);

        return $this->cachedEmailTemplates = (is_array($templates) ? $templates : []);
    }

    /**
     * Discover search provider classes registered by enabled plugins.
     *
     * @param  array<string, array<string, mixed>>  $enabledPlugins
     * @return array<int, class-string<SearchProviderInterface>>
     */
    public function getSearchProviders(array $enabledPlugins): array
    {
        $providers = [];

        foreach ($enabledPlugins as $plugin) {
            $configPath = $plugin['path'].'/config/search.php';

            if (File::exists($configPath)) {
                $pluginProviders = require $configPath;

                if (is_array($pluginProviders)) {
                    foreach ($pluginProviders as $providerClass) {
                        if (class_exists($providerClass) && is_subclass_of($providerClass, SearchProviderInterface::class)) {
                            $providers[] = $providerClass;
                        }
                    }
                }
            }
        }

        return $providers;
    }

    /**
     * Collect notification modules declared by active plugins.
     *
     * @param  array<string, array<string, mixed>>  $enabledPlugins
     * @return array<string, array<string, mixed>>
     */
    public function getNotificationModules(array $enabledPlugins): array
    {
        if ($this->cachedNotificationModules !== null) {
            return $this->cachedNotificationModules;
        }

        $modules = [];

        foreach ($enabledPlugins as $id => $plugin) {
            $configPath = $plugin['path'].'/config/notifications.php';

            if (File::exists($configPath)) {
                $pluginModules = require $configPath;

                if (is_array($pluginModules)) {
                    if (isset($pluginModules['id'])) {
                        $pluginModules = [$pluginModules];
                    }

                    foreach ($pluginModules as $module) {
                        if (! is_array($module) || empty($module['id'])) {
                            continue;
                        }

                        $moduleId = (string) $module['id'];
                        $rawName = $module['name'] ?? ($plugin['manifest']['name'] ?? ucfirst($id));
                        $rawDesc = $module['description'] ?? ($plugin['manifest']['description'] ?? '');

                        $modules[$moduleId] = [
                            'id' => $moduleId,
                            'name' => is_string($rawName) ? __($rawName) : $rawName,
                            'description' => is_string($rawDesc) ? __($rawDesc) : $rawDesc,
                            'name_key' => is_string($rawName) ? $rawName : null,
                            'description_key' => is_string($rawDesc) ? $rawDesc : null,
                            'icon' => $module['icon'] ?? ($plugin['manifest']['icon'] ?? 'IconBell'),
                            'default_in_app' => (bool) ($module['default_in_app'] ?? true),
                            'default_email' => (bool) ($module['default_email'] ?? false),
                            'plugin' => $id,
                        ];
                    }
                }
            }
        }

        $modules = Hook::filter('plugins.notification_modules', $modules);

        return $this->cachedNotificationModules = (is_array($modules) ? $modules : []);
    }

    /**
     * Resolve the settings URL for a plugin based on manifest declarations, config files, schemas, or naming conventions.
     *
     * @param  array<string, mixed>  $plugin
     */
    public function resolveSettingsUrl(array $plugin): ?string
    {
        $declared = $plugin['manifest']['settings_url'] ?? null;
        if ($declared) {
            if (Route::has($declared)) {
                return route($declared);
            }

            return str_starts_with($declared, '/') ? url($declared) : $declared;
        }

        $id = $plugin['manifest']['id'] ?? '';
        $configPath = ($plugin['path'] ?? '').'/config/settings.php';
        if (File::exists($configPath)) {
            $items = require $configPath;
            if (is_array($items) && ! empty($items[0]['href'])) {
                return url($items[0]['href']);
            }
        }

        if (Route::has("settings.{$id}")) {
            return route("settings.{$id}");
        }

        if (class_exists(PluginSettingsForm::class) && PluginSettingsForm::hasSchema($id)) {
            if (Route::has('settings.plugins.edit')) {
                return route('settings.plugins.edit', $id);
            }
            if (Route::has('plugins.settings.edit')) {
                return route('plugins.settings.edit', $id);
            }
        }

        if (Route::has("{$id}.settings.index")) {
            return route("{$id}.settings.index");
        }

        if (Route::has("{$id}.settings")) {
            return route("{$id}.settings");
        }

        return null;
    }
}
