<?php

namespace Plugins\Blueprints\Providers;

use App\Models\Page;
use App\Models\User;
use Frnkln\Facades\PluginSlot;
use Frnkln\Forms\FormAbstract;
use Frnkln\Plugins\Facades\Hook;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Plugins\Blog\Models\Post;
use Plugins\Blueprints\FieldTypes\CheckboxFieldType;
use Plugins\Blueprints\FieldTypes\ColorFieldType;
use Plugins\Blueprints\FieldTypes\DateFieldType;
use Plugins\Blueprints\FieldTypes\DateTimeFieldType;
use Plugins\Blueprints\FieldTypes\EmailFieldType;
use Plugins\Blueprints\FieldTypes\MediaFieldType;
use Plugins\Blueprints\FieldTypes\NumberFieldType;
use Plugins\Blueprints\FieldTypes\RadioFieldType;
use Plugins\Blueprints\FieldTypes\RangeFieldType;
use Plugins\Blueprints\FieldTypes\RepeaterFieldType;
use Plugins\Blueprints\FieldTypes\RichTextFieldType;
use Plugins\Blueprints\FieldTypes\SelectFieldType;
use Plugins\Blueprints\FieldTypes\SwitchFieldType;
use Plugins\Blueprints\FieldTypes\TextareaFieldType;
use Plugins\Blueprints\FieldTypes\TextFieldType;
use Plugins\Blueprints\FieldTypes\UrlFieldType;
use Plugins\Blueprints\LocationRules\BlogCategoryRule;
use Plugins\Blueprints\LocationRules\ModelNameRule;
use Plugins\Blueprints\LocationRules\PageTemplateRule;
use Plugins\Blueprints\LocationRules\UserRoleRule;
use Plugins\Blueprints\Registries\EntityRegistry;
use Plugins\Blueprints\Registries\FieldTypeRegistry;
use Plugins\Blueprints\Registries\LocalBlueprintRegistry;
use Plugins\Blueprints\Registries\LocationRuleRegistry;
use Plugins\Blueprints\Services\BlueprintsManager;
use Plugins\Blueprints\Services\LocationMatcher;
use Plugins\Blueprints\Support\BlueprintFormAdapter;
use Plugins\Faq\Models\FaqCategory;
use Plugins\Faq\Models\FaqItem;
use Plugins\Members\Models\Member;
use Plugins\Slider\Models\Slider;

class BlueprintsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FieldTypeRegistry::class, function () {
            $registry = new FieldTypeRegistry;

            $registry->register(new TextFieldType);
            $registry->register(new TextareaFieldType);
            $registry->register(new NumberFieldType);
            $registry->register(new SelectFieldType);
            $registry->register(new CheckboxFieldType);
            $registry->register(new SwitchFieldType);
            $registry->register(new RadioFieldType);
            $registry->register(new RangeFieldType);
            $registry->register(new ColorFieldType);
            $registry->register(new EmailFieldType);
            $registry->register(new UrlFieldType);
            $registry->register(new DateFieldType);
            $registry->register(new DateTimeFieldType);
            $registry->register(new MediaFieldType);
            $registry->register(new RichTextFieldType);
            $registry->register(new RepeaterFieldType);

            return $registry;
        });

        $this->app->singleton(LocationRuleRegistry::class, function () {
            $registry = new LocationRuleRegistry;

            $registry->register(new ModelNameRule);
            $registry->register(new PageTemplateRule);
            $registry->register(new UserRoleRule);
            $registry->register(new BlogCategoryRule);

            return $registry;
        });

        $this->app->singleton(LocalBlueprintRegistry::class, function () {
            return new LocalBlueprintRegistry;
        });

        $this->app->singleton(EntityRegistry::class, function () {
            $registry = new EntityRegistry;

            $registry->register('page', Page::class, 'Página', 'Basic');

            if (class_exists(Post::class)) {
                $registry->register('blog_post', Post::class, 'Post do Blog', 'Blog');
            }

            $registry->register('user', User::class, 'Usuário da Plataforma', 'Other');

            if (class_exists(Member::class)) {
                $registry->register('member', Member::class, 'Membro', 'Members');
            }

            if (class_exists(FaqItem::class)) {
                $registry->register('faq_item', FaqItem::class, 'Item de FAQ', 'FAQ');
            }

            if (class_exists(FaqCategory::class)) {
                $registry->register('faq_category', FaqCategory::class, 'Categoria de FAQ', 'FAQ');
            }

            if (class_exists(Slider::class)) {
                $registry->register('slider', Slider::class, 'Slider', 'Slider');
            }

            return $registry;
        });

        $this->app->singleton(LocationMatcher::class, function ($app) {
            return new LocationMatcher($app->make(LocationRuleRegistry::class));
        });

        $this->app->singleton(BlueprintsManager::class, function ($app) {
            return new BlueprintsManager(
                $app->make(LocationMatcher::class),
                $app->make(EntityRegistry::class),
                $app->make(FieldTypeRegistry::class),
                $app->make(LocalBlueprintRegistry::class)
            );
        });

        require_once __DIR__.'/../Support/helpers.php';
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../resources/lang', 'blueprints');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'blueprints');

        // Hook into entity form props to pass applicable blueprints & values
        Hook::addFilter('entity.form.props', function (array $props, mixed $model, string $entityType) {
            /** @var BlueprintsManager $manager */
            $manager = $this->app->make(BlueprintsManager::class);
            $blueprintProps = $manager->prepareEntityFormProps($model, $entityType);

            return array_merge($props, $blueprintProps);
        });

        // Hook into entity form saved action to persist blueprint values
        Hook::addAction('entity.form.saved', function (mixed $model, mixed $request) {
            if ($model instanceof Model && $request && method_exists($request, 'has')) {
                if ($request->has('blueprints')) {
                    /** @var BlueprintsManager $manager */
                    $manager = $this->app->make(BlueprintsManager::class);
                    $values = (array) $request->input('blueprints', []);
                    $manager->saveValues($model, $values);
                }
            }
        });

        // Hook into FormAbstract schema generation to inject Blueprint sections transparently
        Hook::addFilter('form.sections', function (array $sections, mixed $form) {
            if ($form instanceof FormAbstract) {
                return BlueprintFormAdapter::injectSections($sections, $form);
            }

            return $sections;
        });

        // Hook into FormAbstract value filling to provide Blueprint field values
        Hook::addFilter('form.fill', function (array $values, mixed $form, mixed $model): array {
            if (! ($model instanceof Model)) {
                return $values;
            }

            /** @var BlueprintsManager $manager */
            $manager = $this->app->make(BlueprintsManager::class);

            return array_merge($values, $manager->getValuesForModel($model));
        });

        // Register UI slot handlers for Blade forms
        $slotHandler = function (array $data, string $placement) {
            $entityType = $data['entityType'] ?? null;
            $model = $data['model'] ?? null;
            if (! $entityType && $model) {
                $entityType = is_object($model) ? class_basename($model) : ($model['entityType'] ?? null);
            }
            if (! $entityType) {
                return '';
            }

            // Normalize common entity aliases (e.g. 'post' vs 'blog_post')
            $normalizedEntityType = match (strtolower((string) $entityType)) {
                'post', 'blog_post', 'posts' => 'blog_post',
                'page', 'pages' => 'page',
                'user', 'users' => 'user',
                default => $entityType,
            };

            // Extract context (template, category, etc.)
            $template = $data['template'] ?? null;
            if (! $template && $model) {
                $template = is_object($model) ? ($model->template ?? null) : ($model['template'] ?? null);
            }
            if (! $template) {
                $template = old('template', request('template', 'default'));
            }

            $extraContext = array_merge($data, [
                'template' => $template,
                'model' => $model,
                'request' => request(),
                'for_form' => true,
            ]);

            /** @var BlueprintsManager $manager */
            $manager = $this->app->make(BlueprintsManager::class);
            $modelObject = is_object($model) ? $model : null;
            $blueprints = $manager->getApplicableBlueprints($normalizedEntityType, $modelObject, $extraContext);

            // Filter blueprints that have sections (or blueprint placement) matching this slot placement
            $isSidebar = str_contains($placement, 'sidebar');
            $matched = $blueprints->filter(function ($bp) use ($isSidebar) {
                $bpPlacement = $bp->placement ?? 'main';
                $bpMatches = $isSidebar ? str_contains($bpPlacement, 'sidebar') : ! str_contains($bpPlacement, 'sidebar');

                if ($bp->relationLoaded('sections') && $bp->sections->isNotEmpty()) {
                    return $bp->sections->contains(function ($sec) use ($bpPlacement, $isSidebar) {
                        $secPlacement = $sec->placement ?: $bpPlacement;

                        return $isSidebar ? str_contains($secPlacement, 'sidebar') : ! str_contains($secPlacement, 'sidebar');
                    });
                }

                return $bpMatches;
            });

            if ($matched->isEmpty()) {
                return '';
            }

            return view('blueprints::partials.slot-fields', [
                'blueprints' => $matched,
                'model' => $model,
                'placement' => $placement,
                'entityType' => $normalizedEntityType,
                'template' => $template,
                'context' => $extraContext,
            ])->render();
        };

        PluginSlot::register('entity.form.main.bottom', fn (array $data) => $slotHandler($data, 'main_bottom'), 10);
        PluginSlot::register('entity.form.main.top', fn (array $data) => $slotHandler($data, 'main_top'), 10);
        PluginSlot::register('entity.form.sidebar.bottom', fn (array $data) => $slotHandler($data, 'sidebar_bottom'), 10);
        PluginSlot::register('entity.form.sidebar.top', fn (array $data) => $slotHandler($data, 'sidebar_top'), 10);
    }
}
