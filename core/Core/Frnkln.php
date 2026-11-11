<?php

namespace Frnkln\Core;

use Frnkln\Plugins\Hooks\HookManager;
use Frnkln\Plugins\PluginManager;
use Frnkln\Support\Helpers;
use Frnkln\Themes\ThemeManager;

class Frnkln
{
    public const VERSION = '1.0.0';

    protected PluginManager $pluginManager;

    protected ThemeManager $themeManager;

    protected HookManager $hookManager;

    public function __construct(PluginManager $pluginManager, ThemeManager $themeManager, HookManager $hookManager)
    {
        $this->pluginManager = $pluginManager;
        $this->themeManager = $themeManager;
        $this->hookManager = $hookManager;
    }

    public static function version(): string
    {
        return (string) config('frnkln.version', self::VERSION);
    }

    public static function name(): string
    {
        return 'Frnkln CMS';
    }

    public static function exposesFingerprints(): bool
    {
        return (bool) config('frnkln.fingerprints.enabled', true);
    }

    public static function exposesVersion(): bool
    {
        return static::exposesFingerprints() && (bool) config('frnkln.fingerprints.expose_version', true);
    }

    public static function generator(): string
    {
        if (! static::exposesFingerprints()) {
            return '';
        }

        if (static::exposesVersion()) {
            return static::name().' '.static::version();
        }

        return static::name();
    }

    public function addAction(string $name, callable $callback, int $priority = 10): void
    {
        $this->hookManager->addAction($name, $callback, $priority);
    }

    public function doAction(string $name, ...$args): void
    {
        $this->hookManager->doAction($name, ...$args);
    }

    public function addFilter(string $name, callable $callback, int $priority = 10): void
    {
        $this->hookManager->addFilter($name, $callback, $priority);
    }

    public function applyFilter(string $name, mixed $value, ...$args): mixed
    {
        return $this->hookManager->applyFilter($name, $value, ...$args);
    }

    public function getTheme(): ThemeManager
    {
        return $this->themeManager;
    }

    public function getPlugins(): PluginManager
    {
        return $this->pluginManager;
    }

    public function adminDir(?string $path = null): string
    {
        return Helpers::adminDir($path);
    }

    public function adminUrl(?string $path = null): string
    {
        return Helpers::adminUrl($path);
    }

    public function reservedSlugs(): array
    {
        return Helpers::reservedSlugs();
    }

    public function reservedSlugsPattern(): string
    {
        return Helpers::reservedSlugsPattern();
    }
}
