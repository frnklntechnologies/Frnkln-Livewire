<?php

namespace Plugins\Blueprints\LocationRules;

use Plugins\Blueprints\Contracts\LocationRuleInterface;
use Plugins\Blueprints\Registries\EntityRegistry;

class ModelNameRule implements LocationRuleInterface
{
    public function getSubject(): string
    {
        return 'model_name';
    }

    public function getLabel(): string
    {
        return 'Model name';
    }

    public function getCategory(): string
    {
        return 'Basic';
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
        $entities = app(EntityRegistry::class)->all();
        $values = [];

        foreach ($entities as $alias => $item) {
            $values[] = [
                'value' => $alias,
                'label' => $item['label'],
            ];
        }

        return $values;
    }

    public function matches(string $operator, string $targetValue, array $context): bool
    {
        $currentEntity = $context['entityType'] ?? null;

        if (! $currentEntity && isset($context['model'])) {
            if (is_object($context['model'])) {
                $entry = app(EntityRegistry::class)->findByModel($context['model']);
                $currentEntity = $entry['alias'] ?? class_basename($context['model']);
            } elseif (is_array($context['model']) && isset($context['model']['entityType'])) {
                $currentEntity = $context['model']['entityType'];
            }
        }

        // Normalize aliases (e.g. 'post' <-> 'blog_post')
        $normalize = function (?string $alias): string {
            $alias = strtolower((string) $alias);

            return match ($alias) {
                'post', 'blog_post', 'posts' => 'blog_post',
                'page', 'pages' => 'page',
                'user', 'users' => 'user',
                default => $alias,
            };
        };

        $isEqual = ($normalize($currentEntity) === $normalize($targetValue));

        return $operator === '==' ? $isEqual : ! $isEqual;
    }
}
