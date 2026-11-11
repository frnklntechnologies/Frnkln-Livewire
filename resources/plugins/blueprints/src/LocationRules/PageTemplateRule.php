<?php

namespace Plugins\Blueprints\LocationRules;

use Plugins\Blueprints\Contracts\LocationRuleInterface;

class PageTemplateRule implements LocationRuleInterface
{
    public function getSubject(): string
    {
        return 'page_template';
    }

    public function getLabel(): string
    {
        return 'Page template';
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
        return [
            ['value' => 'default', 'label' => 'Default'],
            ['value' => 'full_width', 'label' => 'Full Width'],
            ['value' => 'without_layout', 'label' => 'Without Layout'],
        ];
    }

    public function matches(string $operator, string $targetValue, array $context): bool
    {
        $entity = strtolower((string) ($context['entityType'] ?? ''));

        // Page template rules only ever apply to the 'page' entity type.
        if ($entity !== '' && $entity !== 'page' && $entity !== 'pages') {
            return false;
        }

        // When matching for entity form slots, include all template-based blueprints for 'page'
        // so Alpine.js can dynamically toggle their visibility in the browser.
        if (! empty($context['for_form'])) {
            return true;
        }

        $template = $context['template'] ?? null;

        if (! $template && isset($context['model'])) {
            if (is_object($context['model']) && isset($context['model']->template)) {
                $template = $context['model']->template;
            } elseif (is_array($context['model']) && isset($context['model']['template'])) {
                $template = $context['model']['template'];
            }
        }

        if (! $template) {
            $template = old('template', request('template', 'default'));
        }

        $isEqual = ($template === $targetValue);

        return $operator === '==' ? $isEqual : ! $isEqual;
    }
}
