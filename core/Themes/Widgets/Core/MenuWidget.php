<?php

namespace Frnkln\Themes\Widgets\Core;

use App\Models\Menu;
use App\Services\ThemeContextService;
use Frnkln\Themes\Widgets\AbstractWidget;
use Throwable;

/**
 * Title and the links of a menu (one level).
 */
class MenuWidget extends AbstractWidget
{
    public function __construct(protected ThemeContextService $context) {}

    public function key(): string
    {
        return 'menu';
    }

    public function name(): string
    {
        return __('themes.widgets.types.menu.name');
    }

    public function description(): ?string
    {
        return __('themes.widgets.types.menu.description');
    }

    public function fields(): array
    {
        return [
            ...parent::fields(),
            ['name' => 'menu', 'label' => __('themes.widgets.fields.menu'), 'type' => 'select', 'options' => $this->menuOptions(), 'required' => true],
        ];
    }

    public function rules(): array
    {
        return [...parent::rules(), 'menu' => ['required', 'string', 'exists:menus,slug']];
    }

    public function data(array $settings): array
    {
        $menu = Menu::query()->where('slug', (string) ($settings['menu'] ?? ''))->where('is_active', true)->first();

        return ['items' => $menu ? $this->context->menuTree($menu) : []];
    }

    public function defaultView(): string
    {
        return 'theme-widgets::menu';
    }

    public function icon(): string
    {
        return 'menu-01';
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    protected function menuOptions(): array
    {
        try {
            return Menu::query()->orderBy('name')->get(['name', 'slug'])
                ->map(fn (Menu $menu): array => ['value' => (string) $menu->slug, 'label' => (string) $menu->name])
                ->all();
        } catch (Throwable) {
            return [];
        }
    }
}
