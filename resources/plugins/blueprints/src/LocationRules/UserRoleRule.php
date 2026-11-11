<?php

namespace Plugins\Blueprints\LocationRules;

use Plugins\Blueprints\Contracts\LocationRuleInterface;
use Spatie\Permission\Models\Role;

class UserRoleRule implements LocationRuleInterface
{
    public function getSubject(): string
    {
        return 'user_role';
    }

    public function getLabel(): string
    {
        return 'Logged in has role';
    }

    public function getCategory(): string
    {
        return 'Other';
    }

    public function getOperators(): array
    {
        return [
            '==' => 'Equal to',
            '!=' => 'Not equal to',
        ];
    }

    public function getAvailableValues(): array
    {
        try {
            return Role::all()->map(fn ($role) => [
                'value' => $role->name,
                'label' => ucfirst($role->name),
            ])->toArray();
        } catch (\Throwable) {
            return [];
        }
    }

    public function matches(string $operator, string $targetValue, array $context): bool
    {
        $user = $context['user'] ?? auth()->user();

        if (! $user) {
            return false;
        }

        $hasRole = $user->hasRole($targetValue);

        return $operator === '==' ? $hasRole : ! $hasRole;
    }
}
