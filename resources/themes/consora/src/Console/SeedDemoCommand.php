<?php

namespace Themes\Consora\Console;

use Illuminate\Console\Command;
use Themes\Consora\Database\Seeders\ConsoraDemoSeeder;

class SeedDemoCommand extends Command
{
    protected $signature = 'consora:demo {--force : Run without confirmation in production}';

    protected $description = 'Fill the Consora theme with demo content (slider, blog, FAQ, builder pages, menus and settings).';

    public function handle(): int
    {
        if ($this->laravel->isProduction() && ! $this->option('force')
            && ! $this->confirm('This replaces the homepage, the site pages, the main/footer menus and theme settings. Continue?')) {
            return self::FAILURE;
        }

        $this->call('db:seed', ['--class' => ConsoraDemoSeeder::class, '--force' => true]);
        $this->components->info('Consora demo content created.');

        return self::SUCCESS;
    }
}
