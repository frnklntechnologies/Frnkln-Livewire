<?php

namespace Plugins\Blueprints\Contracts;

interface LocationRuleInterface
{
    /**
     * Unique key for this location subject (e.g. 'model_name', 'page_template', 'category').
     */
    public function getSubject(): string;

    /**
     * Display label (e.g. 'Model name', 'Page template', 'Category').
     */
    public function getLabel(): string;

    /**
     * Category for grouping in UI (e.g. 'Basic', 'Blog', 'Other').
     */
    public function getCategory(): string;

    /**
     * Available operators with human-readable labels.
     *
     * @return array<string, string> e.g. ['==' => 'Equal to', '!=' => 'Not equal to']
     */
    public function getOperators(): array;

    /**
     * Available values list for the dropdown select in UI.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public function getAvailableValues(): array;

    /**
     * Evaluate if the rule matches the given context.
     *
     * @param  array<string, mixed>  $context  e.g. ['entityType' => 'page', 'model' => Page, 'user' => User]
     */
    public function matches(string $operator, string $targetValue, array $context): bool;
}
