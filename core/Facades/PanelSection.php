<?php

namespace Frnkln\Facades;

use Frnkln\Support\PanelSections\PanelSectionManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Frnkln\Support\PanelSections\PanelSection section(string $id)
 * @method static \Frnkln\Support\PanelSections\PanelSectionManager registerSection(\Frnkln\Support\PanelSections\PanelSection $section)
 * @method static \Frnkln\Support\PanelSections\PanelSectionManager registerItem(string $sectionId, \Frnkln\Support\PanelSections\PanelSectionItem $item)
 * @method static array getSections()
 *
 * @see PanelSectionManager
 */
class PanelSection extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PanelSectionManager::class;
    }
}
