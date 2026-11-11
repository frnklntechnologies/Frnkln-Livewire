<?php

namespace Plugins\Blueprints\Services;

use Plugins\Blueprints\Models\Blueprint;
use Plugins\Blueprints\Registries\LocationRuleRegistry;

class LocationMatcher
{
    public function __construct(
        protected LocationRuleRegistry $registry,
    ) {}

    /**
     * Determine if a blueprint matches the given context.
     *
     * Rules evaluation:
     * - Rule groups (different rule_group integers) are evaluated with OR logic.
     * - Rules within the same rule_group are evaluated with AND logic.
     *
     * @param  array<string, mixed>  $context
     */
    public function matches(Blueprint $blueprint, array $context): bool
    {
        if ($blueprint->status !== 'active') {
            return false;
        }

        $rules = $blueprint->relationLoaded('rules') ? $blueprint->rules : $blueprint->rules()->get();

        if ($rules->isEmpty()) {
            return false;
        }

        // Group rules by rule_group
        $groupedRules = $rules->groupBy('rule_group');

        // OR logic across rule groups
        foreach ($groupedRules as $ruleGroup) {
            $groupPassed = true;

            // AND logic inside rule group
            foreach ($ruleGroup as $rule) {
                $handler = $this->registry->get($rule->subject);

                if (! $handler) {
                    $groupPassed = false;
                    break;
                }

                if (! $handler->matches($rule->operator, $rule->value, $context)) {
                    $groupPassed = false;
                    break;
                }
            }

            if ($groupPassed) {
                return true;
            }
        }

        return false;
    }
}
