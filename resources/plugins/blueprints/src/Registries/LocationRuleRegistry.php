<?php

namespace Plugins\Blueprints\Registries;

use Frnkln\Plugins\Facades\Hook;
use Frnkln\Plugins\PluginManager;
use Plugins\Blueprints\Contracts\LocationRuleInterface;

class LocationRuleRegistry
{
    /** @var array<string, LocationRuleInterface> */
    protected array $rules = [];

    protected bool $discovered = false;

    public function register(LocationRuleInterface $rule): void
    {
        $this->rules[$rule->getSubject()] = $rule;
    }

    public function get(string $subject): ?LocationRuleInterface
    {
        $this->ensureDiscovered();

        return $this->rules[$subject] ?? null;
    }

    public function has(string $subject): bool
    {
        $this->ensureDiscovered();

        return isset($this->rules[$subject]);
    }

    /**
     * @return array<string, LocationRuleInterface>
     */
    public function all(): array
    {
        $this->ensureDiscovered();

        return $this->rules;
    }

    /**
     * Auto-discover location rules declared in active plugins' manifests and via Hooks.
     */
    public function discover(?PluginManager $pluginManager = null): void
    {
        $pluginManager = $pluginManager ?? (app()->bound(PluginManager::class) ? app(PluginManager::class) : null);

        if ($pluginManager) {
            foreach ($pluginManager->enabled() as $plugin) {
                $manifest = $plugin['manifest'] ?? [];
                $declaredRules = $manifest['blueprints']['location_rules'] ?? [];

                if (is_array($declaredRules)) {
                    foreach ($declaredRules as $ruleClass) {
                        if (is_string($ruleClass) && class_exists($ruleClass)) {
                            $instance = app($ruleClass);
                            if ($instance instanceof LocationRuleInterface) {
                                $this->register($instance);
                            }
                        }
                    }
                }
            }
        }

        // Allow plugins to inject custom location rules via Hook
        $hookedRules = Hook::filter('blueprints.location_rules', $this->rules, $this);
        if (is_array($hookedRules)) {
            foreach ($hookedRules as $rule) {
                if ($rule instanceof LocationRuleInterface) {
                    $this->register($rule);
                }
            }
        }

        $this->discovered = true;
    }

    /**
     * Export all subjects and grouped options for the LocationRulesBuilder frontend.
     */
    public function exportSchema(): array
    {
        $this->ensureDiscovered();

        $subjectsByCategory = [];
        $rulesMetadata = [];

        foreach ($this->rules as $subject => $rule) {
            $cat = $rule->getCategory();
            $subjectsByCategory[$cat][] = [
                'value' => $subject,
                'label' => $rule->getLabel(),
            ];

            $rulesMetadata[$subject] = [
                'subject' => $subject,
                'label' => $rule->getLabel(),
                'category' => $cat,
                'operators' => $rule->getOperators(),
                'values' => $rule->getAvailableValues(),
            ];
        }

        return [
            'subjects' => $subjectsByCategory,
            'metadata' => $rulesMetadata,
        ];
    }

    protected function ensureDiscovered(): void
    {
        if (! $this->discovered) {
            $this->discover();
        }
    }
}
