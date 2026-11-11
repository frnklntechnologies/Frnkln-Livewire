<?php

namespace Frnkln\Console\Commands;

use Frnkln\Themes\Blocks\ThemeBlockCatalog;
use Frnkln\Themes\ThemeManager;
use Illuminate\Console\Command;

class ThemeBlocksCommand extends Command
{
    protected $signature = 'frnkln:theme:blocks {name? : Theme ID (defaults to the active theme)}';

    protected $description = 'Rebuild the theme manifest and list the Visual Builder blocks a theme ships in blocks/, with validation errors';

    public function handle(ThemeManager $themeManager): int
    {
        $themeManager->reset();

        $themeId = (string) ($this->argument('name') ?? $themeManager->active());
        $theme = $themeManager->get($themeId);

        if (! $theme) {
            $this->error("Theme [{$themeId}] not found.");

            return self::FAILURE;
        }

        if (! in_array(ThemeBlockCatalog::SUPPORT_FLAG, (array) ($theme['manifest']['supports'] ?? []), true)) {
            $this->warn("Theme [{$themeId}] does not declare \"supports\": [\"".ThemeBlockCatalog::SUPPORT_FLAG.'"] in theme.json.');

            return self::SUCCESS;
        }

        $rows = collect((array) ($theme['blocks'] ?? []))->map(fn (array $block): array => [
            $block['type'],
            $block['icon'],
            $block['section'] ? 'yes' : 'no',
            count($block['fields']),
        ])->values()->all();

        $this->info("Builder blocks of [{$themeId}]:");
        $this->table(['Type', 'Icon', 'Section', 'Fields'], $rows);

        $errors = (array) ($theme['blocks_errors'] ?? []);
        foreach ($errors as $block => $messages) {
            $this->error("blocks/{$block}:");
            foreach ($messages as $message) {
                $this->line("  - {$message}");
            }
        }

        return $errors === [] ? self::SUCCESS : self::FAILURE;
    }
}
