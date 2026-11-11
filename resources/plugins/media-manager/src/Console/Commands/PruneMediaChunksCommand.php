<?php

namespace Plugins\MediaManager\Console\Commands;

use Illuminate\Console\Command;
use Plugins\MediaManager\Services\ChunkUploadService;

class PruneMediaChunksCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'media:prune-chunks {--hours= : Custom retention hours to override settings}';

    /**
     * The console command description.
     */
    protected $description = 'Prune expired or abandoned media upload chunks';

    /**
     * Execute the console command.
     */
    public function handle(ChunkUploadService $chunkService): int
    {
        $hours = $this->option('hours') ? (int) $this->option('hours') : null;
        $pruned = $chunkService->pruneExpiredChunks($hours);

        $this->info("Pruned {$pruned} expired upload session(s).");

        return self::SUCCESS;
    }
}
