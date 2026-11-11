<?php

namespace Frnkln\Console\Commands;

use Frnkln\Themes\ThemeManager;
use Illuminate\Console\Command;

class ListThemesCommand extends Command
{
    protected $signature = 'frnkln:theme:list';

    protected $aliases = ['theme:list', 'cms:theme:list'];

    protected $description = 'List all installed themes and show the active theme';

    public function handle(ThemeManager $themeManager): int
    {
        $themes = $themeManager->all();
        $activeTheme = $themeManager->active();

        if (empty($themes)) {
            $this->warn('No themes found in resources/themes directory.');

            return 0;
        }

        $rows = [];
        foreach ($themes as $id => $theme) {
            $isActive = ($id === $activeTheme);
            $manifest = $theme['manifest'] ?? [];

            $rows[] = [
                $id,
                $manifest['name'] ?? ucfirst($id),
                $manifest['version'] ?? '1.0.0',
                $manifest['author'] ?? 'Frnkln Technologies',
                $isActive ? '<fg=green;options=bold>ACTIVE</>' : '<fg=gray>Inactive</>',
            ];
        }

        $this->info("Installed Themes (Active: <fg=green;options=bold>{$activeTheme}</>):");
        $this->table(
            ['ID', 'Name', 'Version', 'Author', 'Status'],
            $rows
        );

        return 0;
    }
}
