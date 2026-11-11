<?php

namespace Frnkln\Plugins\Services;

use Frnkln\Plugins\Facades\Hook;
use Frnkln\Plugins\Forms\PluginSettingsForm;
use Frnkln\Support\Helpers;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

class PluginMenuRegistry
{
    public ?array $cachedMenuItems = null;

    public ?array $cachedSettingsItems = null;

    public ?array $cachedProfileSettingsItems = null;

    public function clearCache(): void
    {
        $this->cachedMenuItems = null;
        $this->cachedSettingsItems = null;
        $this->cachedProfileSettingsItems = null;
    }

    /**
     * Build the hierarchical menu tree for enabled plugins, respecting permissions.
     *
     * @param  array<string, array<string, mixed>>  $enabledPlugins
     * @return array<int, array<string, mixed>>
     */
    public function getMenuItems(array $enabledPlugins): array
    {
        $user = request()?->user();
        $userKey = $user ? (string) $user->id : 'guest';

        if (is_array($this->cachedMenuItems) && isset($this->cachedMenuItems[$userKey])) {
            return $this->cachedMenuItems[$userKey];
        }

        if (! is_array($this->cachedMenuItems)) {
            $this->cachedMenuItems = [];
        }

        $items = [];
        $extensions = [];

        foreach ($enabledPlugins as $plugin) {
            $configPath = $plugin['path'].'/config/menu.php';

            if (File::exists($configPath)) {
                $pluginItems = require $configPath;

                if (is_array($pluginItems)) {
                    // Normalize associative array (single menu item) to array of items
                    if (! empty($pluginItems) && ! array_is_list($pluginItems)) {
                        $pluginItems = [$pluginItems];
                    }

                    foreach ($pluginItems as $item) {
                        if (! is_array($item)) {
                            continue;
                        }

                        // Normalize title and name
                        if (empty($item['title']) && ! empty($item['name'])) {
                            $item['title'] = $item['name'];
                        } elseif (empty($item['name']) && ! empty($item['title'])) {
                            $item['name'] = $item['title'];
                        }

                        // Normalize children vs items
                        if (empty($item['items']) && ! empty($item['children']) && is_array($item['children'])) {
                            $item['items'] = $item['children'];
                        }

                        if (isset($item['permission']) && (! $user || ! $user->can($item['permission']))) {
                            continue;
                        }

                        // Check if this item targets an existing menu item/group
                        if (! empty($item['parent_id']) || ! empty($item['parent'])) {
                            $parentId = $item['parent_id'] ?? $item['parent'];
                            $extensions[$parentId][] = $item;

                            continue;
                        }

                        $manifest = $plugin['manifest'];
                        if (empty($item['icon']) && isset($manifest['icon'])) {
                            $item['icon'] = $manifest['icon'];
                        }

                        // Filter items inside groups if present
                        if (isset($item['groups']) && is_array($item['groups'])) {
                            foreach ($item['groups'] as &$group) {
                                if (isset($group['items']) && is_array($group['items'])) {
                                    $group['items'] = array_values(array_filter($group['items'], function ($sub) use ($user) {
                                        return is_array($sub) && (! isset($sub['permission']) || ($user && $user->can($sub['permission'])));
                                    }));
                                    foreach ($group['items'] as &$sub) {
                                        if (empty($sub['title']) && ! empty($sub['name'])) {
                                            $sub['title'] = $sub['name'];
                                        } elseif (empty($sub['name']) && ! empty($sub['title'])) {
                                            $sub['name'] = $sub['title'];
                                        }
                                    }
                                    unset($sub);
                                }
                            }
                            unset($group);
                            $item['groups'] = array_values(array_filter($item['groups'], fn ($g) => ! empty($g['items'])));

                            // Auto-populate flat items list from groups if items is not set
                            if (empty($item['items'])) {
                                $item['items'] = [];
                                foreach ($item['groups'] as $group) {
                                    foreach ($group['items'] as $sub) {
                                        $item['items'][] = $sub;
                                    }
                                }
                            }
                        }

                        // Filter top-level items by permission
                        if (isset($item['items']) && is_array($item['items'])) {
                            $item['items'] = array_values(array_filter($item['items'], function ($sub) use ($user) {
                                return is_array($sub) && (! isset($sub['permission']) || ($user && $user->can($sub['permission'])));
                            }));
                            foreach ($item['items'] as &$sub) {
                                if (empty($sub['title']) && ! empty($sub['name'])) {
                                    $sub['title'] = $sub['name'];
                                } elseif (empty($sub['name']) && ! empty($sub['title'])) {
                                    $sub['name'] = $sub['title'];
                                }
                            }
                            unset($sub);
                        }

                        $items[] = $item;
                    }
                }
            }
        }

        // Merge extensions into target parent menus
        foreach ($items as &$parentItem) {
            $parentId = $parentItem['id'] ?? null;
            if ($parentId && isset($extensions[$parentId])) {
                if (! isset($parentItem['items'])) {
                    $parentItem['items'] = [];
                }
                foreach ($extensions[$parentId] as $extItem) {
                    unset($extItem['parent_id'], $extItem['parent']);
                    $parentItem['items'][] = $extItem;
                }

                // Sort sub-items by priority if defined
                usort($parentItem['items'], fn ($a, $b) => ($a['priority'] ?? 50) <=> ($b['priority'] ?? 50));
                unset($extensions[$parentId]);
            }
        }
        unset($parentItem);

        // Fallback for orphan extensions if standalone is requested
        foreach ($extensions as $extGroup) {
            foreach ($extGroup as $orphanItem) {
                if (! empty($orphanItem['fallback_standalone'])) {
                    unset($orphanItem['parent_id'], $orphanItem['parent'], $orphanItem['fallback_standalone']);
                    $items[] = $orphanItem;
                }
            }
        }

        // Hook filter for programmatic modification
        $items = Hook::filter('plugins.menu.tree', $items);

        // Canonical URL normalization for all items, groups, and sub-items
        foreach ($items as &$item) {
            if (is_array($item)) {
                $this->normalizeItemUrl($item);
            }
        }
        unset($item);

        return $this->cachedMenuItems[$userKey] = $items;
    }

    /**
     * Discover plugin settings links for the settings panel.
     *
     * @param  array<string, array<string, mixed>>  $enabledPlugins
     * @return array<int, array<string, mixed>>
     */
    public function getSettingsItems(array $enabledPlugins): array
    {
        $user = auth()->user() ?? request()?->user();
        $userKey = $user ? (string) $user->id : 'guest';

        if (is_array($this->cachedSettingsItems) && isset($this->cachedSettingsItems[$userKey])) {
            return $this->cachedSettingsItems[$userKey];
        }

        if (! is_array($this->cachedSettingsItems)) {
            $this->cachedSettingsItems = [];
        }

        $items = [];

        foreach ($enabledPlugins as $id => $plugin) {
            $configPath = $plugin['path'].'/config/settings.php';
            $hasExplicitSettings = false;

            if (File::exists($configPath)) {
                $pluginItems = require $configPath;

                if (is_array($pluginItems) && ! empty($pluginItems) && array_is_list($pluginItems)) {
                    $hasExplicitSettings = true;
                    foreach ($pluginItems as $item) {
                        if (is_array($item) && isset($item['route']) && ! isset($item['href'])) {
                            if (Route::has($item['route'])) {
                                $item['href'] = route($item['route'], absolute: false);
                            } elseif (Route::has("settings.{$id}")) {
                                $item['href'] = route("settings.{$id}", absolute: false);
                            } elseif (Route::has('settings.plugins.edit')) {
                                $item['href'] = route('settings.plugins.edit', ['plugin' => $id], absolute: false);
                            } elseif (Route::has('plugins.settings.edit')) {
                                $item['href'] = route('plugins.settings.edit', ['plugin' => $id], absolute: false);
                            } else {
                                $item['href'] = null;
                            }
                        }

                        if (! is_array($item) || (! isset($item['href']) && ! isset($item['url']))) {
                            continue;
                        }

                        $itemPerm = $item['permission'] ?? null;
                        if ($itemPerm) {
                            if (! $user || (! $user->hasRole('Super Admin') && ! $user->hasRole('Admin') && ! $user->can('plugins.manage') && ! $user->can($itemPerm))) {
                                continue;
                            }
                        } else {
                            if (! $user || (! $user->hasRole('Super Admin') && ! $user->hasRole('Admin') && ! $user->can('plugins.manage'))) {
                                continue;
                            }
                        }
                        $items[] = $item;
                    }
                }
            }

            if (! $hasExplicitSettings) {
                if (Route::has("settings.{$id}")) {
                    $permission = "{$id}.settings.view";
                    if ($user && ($user->hasRole('Super Admin') || $user->hasRole('Admin') || $user->can('plugins.manage') || $user->can($permission))) {
                        $name = $plugin['manifest']['name'] ?? ucfirst($id);
                        $items[] = [
                            'title' => $name,
                            'description' => $plugin['manifest']['description'] ?? 'Configure as opções de '.$name.'.',
                            'href' => route("settings.{$id}", absolute: false),
                            'icon' => $plugin['manifest']['icon'] ?? 'IconSettings',
                            'permission' => $permission,
                        ];
                    }
                } elseif (PluginSettingsForm::hasSchema($id)) {
                    $permission = "{$id}.settings.view";
                    if ($user && ($user->hasRole('Super Admin') || $user->hasRole('Admin') || $user->can('plugins.manage') || $user->can($permission))) {
                        $schema = PluginSettingsForm::loadSchema($id);
                        $name = $plugin['manifest']['name'] ?? ucfirst($id);
                        $routeName = Route::has('settings.plugins.edit') ? 'settings.plugins.edit' : (Route::has('plugins.settings.edit') ? 'plugins.settings.edit' : null);
                        if ($routeName) {
                            $items[] = [
                                'title' => $schema['title'] ?? $name.' Settings',
                                'description' => $schema['description'] ?? 'Configure '.$name.' options.',
                                'href' => route($routeName, $id, false),
                                'icon' => $plugin['manifest']['icon'] ?? 'IconSettings',
                                'permission' => $permission,
                            ];
                        }
                    }
                }
            }
        }

        foreach ($items as &$item) {
            if (is_array($item)) {
                $this->normalizeItemUrl($item);
            }
        }
        unset($item);

        return $this->cachedSettingsItems[$userKey] = $items;
    }

    /**
     * Discover profile settings items registered by active plugins.
     *
     * @param  array<string, array<string, mixed>>  $enabledPlugins
     * @return array<int, array<string, mixed>>
     */
    public function getProfileSettingsItems(array $enabledPlugins): array
    {
        if ($this->cachedProfileSettingsItems !== null) {
            return $this->cachedProfileSettingsItems;
        }

        $items = [];

        foreach ($enabledPlugins as $plugin) {
            $configPath = $plugin['path'].'/config/profile_settings.php';

            if (File::exists($configPath)) {
                $pluginItems = require $configPath;

                if (is_array($pluginItems)) {
                    foreach ($pluginItems as $item) {
                        $user = request()->user();
                        if (isset($item['permission']) && (! $user || ! $user->can($item['permission']))) {
                            continue;
                        }
                        $items[] = $item;
                    }
                }
            }
        }

        foreach ($items as &$item) {
            if (is_array($item)) {
                $this->normalizeItemUrl($item);
            }
        }
        unset($item);

        return $this->cachedProfileSettingsItems = $items;
    }

    /**
     * Normalize item url/href based on route name or relative admin path.
     */
    protected function normalizeItemUrl(mixed &$item): void
    {
        if (! is_array($item)) {
            return;
        }
        // 1. If explicit route name is provided, resolve via route()
        if (! empty($item['route']) && Route::has($item['route'])) {
            $params = $item['route_params'] ?? [];
            $item['href'] = route($item['route'], $params, false);
            $item['url'] = $item['href'];
        } elseif (! empty($item['href']) || ! empty($item['url'])) {
            $rawUrl = (string) ($item['href'] ?? $item['url']);

            // If it's an external URL (http:// or https://) or anchor (#), keep it intact
            if (! str_starts_with($rawUrl, 'http://') && ! str_starts_with($rawUrl, 'https://') && ! str_starts_with($rawUrl, '#')) {
                $trimmed = ltrim($rawUrl, '/');
                $adminPrefix = Helpers::adminPrefix();

                // If path already starts with current admin prefix (e.g. "admin/contacts"), ensure leading slash
                if ($trimmed === $adminPrefix || str_starts_with($trimmed, $adminPrefix.'/')) {
                    $item['href'] = '/'.$trimmed;
                } else {
                    $item['href'] = '/'.$adminPrefix.'/'.$trimmed;
                }
                $item['url'] = $item['href'];
            } else {
                $item['href'] = $rawUrl;
                $item['url'] = $rawUrl;
            }
        }

        // Recursively normalize sub-items if present
        if (! empty($item['items']) && is_array($item['items'])) {
            foreach ($item['items'] as &$subItem) {
                if (is_array($subItem)) {
                    $this->normalizeItemUrl($subItem);
                }
            }
            unset($subItem);
        }
    }
}
