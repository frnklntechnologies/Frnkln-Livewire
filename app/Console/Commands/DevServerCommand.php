<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\Process;

class DevServerCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'frnkln:dev';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run the local web server and queue worker together (no frontend build step is needed)';

    /** @var array<string, string> Process name => output color. */
    private const PROCESSES = [
        'server' => '#93c5fd',
        'queue' => '#c4b5fd',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $pool = Process::pool(function (Pool $pool): void {
            $pool->as('server')->forever()->command([PHP_BINARY, 'artisan', 'serve']);
            $pool->as('queue')->forever()->command([PHP_BINARY, 'artisan', 'queue:listen', '--tries=1']);
        })->start(function (string $type, string $output, string $key): void {
            foreach (preg_split('/\R/', rtrim($output)) ?: [] as $line) {
                $this->line(sprintf('<fg=%s>[%s]</> %s', self::PROCESSES[$key] ?? 'white', $key, $line));
            }
        });

        $results = $pool->wait();

        return $results->successful() ? self::SUCCESS : self::FAILURE;
    }
}
