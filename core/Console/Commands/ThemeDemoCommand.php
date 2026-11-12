<?php

namespace Frnkln\Console\Commands;

use Frnkln\Themes\Services\ThemePresetService;
use Frnkln\Themes\ThemeManager;
use Illuminate\Console\Command;
use Throwable;

class ThemeDemoCommand extends Command
{
    protected $signature = 'frnkln:theme:demo
        {theme? : Theme id (defaults to the active theme)}
        {--preset= : Preset id from theme.json (defaults to the first one)}
        {--list : List the presets of the theme instead of importing}
        {--force : Run without confirmation in production}';

    protected $aliases = ['theme:demo'];

    protected $description = 'Import the demo content (presets of theme.json) of the active theme';

    public function handle(ThemeManager $themes, ThemePresetService $presets): int
    {
        $themeId = (string) ($this->argument('theme') ?: $themes->active());

        if (! $themes->has($themeId)) {
            $this->components->error("Theme [{$themeId}] not found.");

            return self::FAILURE;
        }

        if ($this->option('list')) {
            $this->table(['Id', 'Name', 'Description'], array_map(
                fn (array $preset): array => [$preset['id'], $preset['name'], $preset['description']],
                $presets->presets($themeId),
            ));

            return self::SUCCESS;
        }

        $preset = $presets->find($themeId, $this->option('preset') ?: null);
        if ($preset === null) {
            $this->components->error(__('themes.presets.flash_not_found'));

            return self::FAILURE;
        }

        if ($this->laravel->isProduction() && ! $this->option('force')
            && ! $this->confirm(__('themes.presets.confirm_description'))) {
            return self::FAILURE;
        }

        try {
            $presets->import($themeId, $preset['id']);
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(__('themes.presets.flash_imported', ['name' => $preset['name']]));

        return self::SUCCESS;
    }
}
