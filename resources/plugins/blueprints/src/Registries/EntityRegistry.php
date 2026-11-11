<?php

namespace Plugins\Blueprints\Registries;

use Frnkln\Plugins\Facades\Hook;
use Frnkln\Plugins\PluginManager;

class EntityRegistry
{
    /** @var array<string, array{alias: string, model: string, label: string, category: string, icon?: string|null, description?: string|null}> */
    protected array $entities = [];

    protected bool $discovered = false;

    /**
     * Register a new entity type for blueprints.
     */
    public function register(string $alias, string $modelClass, string $label, string $category = 'Core', ?string $icon = null, ?string $description = null): void
    {
        $this->entities[$alias] = [
            'alias' => $alias,
            'model' => $modelClass,
            'label' => $label,
            'category' => $category,
            'icon' => $icon,
            'description' => $description,
        ];
    }

    /**
     * Register multiple entities at once.
     *
     * @param  array<int, array{alias: string, model: string, label: string, category?: string, icon?: string|null, description?: string|null}>  $items
     */
    public function registerMany(array $items): void
    {
        foreach ($items as $item) {
            $this->register(
                alias: $item['alias'],
                modelClass: $item['model'],
                label: $item['label'],
                category: $item['category'] ?? 'Core',
                icon: $item['icon'] ?? null,
                description: $item['description'] ?? null
            );
        }
    }

    public function get(string $alias): ?array
    {
        $this->ensureDiscovered();

        return $this->entities[$alias] ?? null;
    }

    public function has(string $alias): bool
    {
        $this->ensureDiscovered();

        return isset($this->entities[$alias]);
    }

    public function findByModel(string|object $model): ?array
    {
        $this->ensureDiscovered();
        $class = is_object($model) ? $model::class : $model;

        foreach ($this->entities as $entry) {
            if ($entry['model'] === $class) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Return all registered entities.
     *
     * @return array<string, array{alias: string, model: string, label: string, category: string, icon?: string|null, description?: string|null}>
     */
    public function all(): array
    {
        $this->ensureDiscovered();

        return $this->entities;
    }

    public function allowedModels(): array
    {
        $this->ensureDiscovered();

        return array_column($this->entities, 'model');
    }

    /**
     * Auto-discover entities declared in active plugins' manifests and via Hooks.
     */
    public function discover(?PluginManager $pluginManager = null): void
    {
        $pluginManager = $pluginManager ?? (app()->bound(PluginManager::class) ? app(PluginManager::class) : null);

        if ($pluginManager) {
            foreach ($pluginManager->enabled() as $plugin) {
                $manifest = $plugin['manifest'] ?? [];
                $declarations = $manifest['blueprints']['entities'] ?? [];

                if (is_array($declarations)) {
                    foreach ($declarations as $declaration) {
                        if (! empty($declaration['alias']) && ! empty($declaration['model']) && ! empty($declaration['label'])) {
                            if (class_exists($declaration['model'])) {
                                $this->register(
                                    alias: $declaration['alias'],
                                    modelClass: $declaration['model'],
                                    label: $declaration['label'],
                                    category: $declaration['category'] ?? ($manifest['name'] ?? 'Plugins'),
                                    icon: $declaration['icon'] ?? null,
                                    description: $declaration['description'] ?? null
                                );
                            }
                        }
                    }
                }
            }
        }

        // Allow plugins and modules to filter/register entities dynamically via Hook
        $filtered = Hook::filter('blueprints.entities', $this->entities, $this);
        if (is_array($filtered)) {
            $this->entities = $filtered;
        }

        $this->discovered = true;
    }

    protected function ensureDiscovered(): void
    {
        if (! $this->discovered) {
            $this->discover();
        }
    }
}
