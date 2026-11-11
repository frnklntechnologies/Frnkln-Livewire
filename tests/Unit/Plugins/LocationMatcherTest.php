<?php

use App\Models\Page;
use App\Models\User;
use Plugins\Blueprints\LocationRules\ModelNameRule;
use Plugins\Blueprints\LocationRules\PageTemplateRule;
use Plugins\Blueprints\Models\Blueprint;
use Plugins\Blueprints\Models\BlueprintRule;
use Plugins\Blueprints\Registries\LocationRuleRegistry;
use Plugins\Blueprints\Services\LocationMatcher;

beforeEach(function () {
    $this->registry = new LocationRuleRegistry;
    $this->registry->register(new ModelNameRule);
    $this->registry->register(new PageTemplateRule);

    $this->matcher = new LocationMatcher($this->registry);
});

test('it matches when group rules match model name', function () {
    $blueprint = new Blueprint(['status' => 'active']);
    $blueprint->setRelation('rules', collect([
        new BlueprintRule([
            'rule_group' => 0,
            'subject' => 'model_name',
            'operator' => '==',
            'value' => 'page',
        ]),
    ]));

    $page = new Page;

    expect($this->matcher->matches($blueprint, ['entityType' => 'page', 'model' => $page]))->toBeTrue()
        ->and($this->matcher->matches($blueprint, ['entityType' => 'user', 'model' => new User]))->toBeFalse();
});

test('it enforces AND logic within the same rule group', function () {
    $blueprint = new Blueprint(['status' => 'active']);
    $blueprint->setRelation('rules', collect([
        new BlueprintRule([
            'rule_group' => 0,
            'subject' => 'model_name',
            'operator' => '==',
            'value' => 'page',
        ]),
        new BlueprintRule([
            'rule_group' => 0,
            'subject' => 'page_template',
            'operator' => '==',
            'value' => 'full_width',
        ]),
    ]));

    $standardPage = new Page(['template' => 'default']);
    $fullWidthPage = new Page(['template' => 'full_width']);

    expect($this->matcher->matches($blueprint, ['entityType' => 'page', 'model' => $standardPage]))->toBeFalse()
        ->and($this->matcher->matches($blueprint, ['entityType' => 'page', 'model' => $fullWidthPage]))->toBeTrue();
});

test('it enforces OR logic across different rule groups', function () {
    $blueprint = new Blueprint(['status' => 'active']);
    // Group 0: model_name == page
    // Group 1: model_name == user
    $blueprint->setRelation('rules', collect([
        new BlueprintRule([
            'rule_group' => 0,
            'subject' => 'model_name',
            'operator' => '==',
            'value' => 'page',
        ]),
        new BlueprintRule([
            'rule_group' => 1,
            'subject' => 'model_name',
            'operator' => '==',
            'value' => 'user',
        ]),
    ]));

    expect($this->matcher->matches($blueprint, ['entityType' => 'page', 'model' => new Page]))->toBeTrue()
        ->and($this->matcher->matches($blueprint, ['entityType' => 'user', 'model' => new User]))->toBeTrue()
        ->and($this->matcher->matches($blueprint, ['entityType' => 'blog_post', 'model' => null]))->toBeFalse();
});

test('it supports not-equal operator', function () {
    $blueprint = new Blueprint(['status' => 'active']);
    $blueprint->setRelation('rules', collect([
        new BlueprintRule([
            'rule_group' => 0,
            'subject' => 'model_name',
            'operator' => '!=',
            'value' => 'user',
        ]),
    ]));

    expect($this->matcher->matches($blueprint, ['entityType' => 'page', 'model' => new Page]))->toBeTrue()
        ->and($this->matcher->matches($blueprint, ['entityType' => 'user', 'model' => new User]))->toBeFalse();
});
