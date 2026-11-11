<?php

namespace Plugins\Blueprints\Facades;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Plugins\Blueprints\Contracts\LocationRuleInterface;
use Plugins\Blueprints\Registries\EntityRegistry;
use Plugins\Blueprints\Registries\LocalBlueprintRegistry;
use Plugins\Blueprints\Registries\LocationRuleRegistry;
use Plugins\Blueprints\Services\BlueprintsManager;

/**
 * @method static void registerEntity(string $alias, string $modelClass, string $label, string $category = 'Core', ?string $icon = null, ?string $description = null)
 * @method static void registerLocationRule(LocationRuleInterface $rule)
 * @method static void registerLocal(array $blueprintDefinition)
 * @method static Collection getApplicable(string $entityType, ?object $model = null, array $extraContext = [])
 * @method static array getValidationRules(string $entityType, ?Model $model = null, array $extraContext = [])
 * @method static array getValues(Model $model)
 * @method static void saveValues(Model $model, array $values)
 * @method static array prepareEntityFormProps(?Model $model, string $entityType)
 *
 * @see BlueprintsManager
 */
class Blueprints extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return BlueprintsManager::class;
    }

    /**
     * Register a new entity type for blueprints.
     */
    public static function registerEntity(string $alias, string $modelClass, string $label, string $category = 'Core', ?string $icon = null, ?string $description = null): void
    {
        app(EntityRegistry::class)->register($alias, $modelClass, $label, $category, $icon, $description);
    }

    /**
     * Register a custom location rule for blueprints.
     */
    public static function registerLocationRule(LocationRuleInterface $rule): void
    {
        app(LocationRuleRegistry::class)->register($rule);
    }

    /**
     * Register a code-based local blueprint definition.
     *
     * @param  array<string, mixed>  $definition
     */
    public static function registerLocal(array $definition): void
    {
        app(LocalBlueprintRegistry::class)->register($definition);
    }
}
