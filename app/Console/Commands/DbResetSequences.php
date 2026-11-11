<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DbResetSequences extends Command
{
    protected $signature = 'db:reset-sequences';

    protected $description = 'Reset all table sequences to MAX(id) + 1';

    public function handle()
    {
        $this->info('Starting Sequence Reset...');

        // Only supports Postgres for now based on project requirement
        // Adapt logic if switching drivers
        $driver = DB::connection()->getDriverName();
        if ($driver !== 'pgsql') {
            $this->error("This command is optimized for PostgreSQL. Current driver: $driver");
            if (! $this->confirm('Do you want to proceed anyway? This might fail.', false)) {
                return;
            }
        }

        $tables = Schema::getTableListing();
        $ignoredTables = ['migrations', 'failed_jobs', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'job_batches'];

        foreach ($tables as $table) {
            if (in_array($table, $ignoredTables)) {
                continue;
            }

            // Check if table has 'id' column
            if (! Schema::hasColumn($table, 'id')) {
                $this->warn("Skipping $table (no 'id' column)");

                continue;
            }

            try {
                // Postgres specific logic to find sequence
                // 1. Get sequence name
                $seqName = DB::scalar("SELECT pg_get_serial_sequence(?, 'id')", [$table]);

                if (! $seqName) {
                    $this->warn("Skipping $table (no sequence found for id)");

                    continue;
                }

                // 2. Get Max ID
                $maxId = DB::table($table)->max('id') ?? 0;
                $nextId = $maxId + 1;

                // 3. Reset Sequence
                // setval(sequence, value, is_called)
                // is_called=false means next 'nextval' will return 'value'
                // is_called=true means next 'nextval' will return 'value' + increment

                // If table is empty (maxId=0), we want next ID to be 1. setval(seq, 1, false) -> nextval gives 1.
                // If table has data (maxId=10), we want next ID to be 11. setval(seq, 10, true) -> nextval gives 11.
                // Or setval(seq, 11, false) -> nextval gives 11.

                // Let's use setval(seq, nextId, false) strategy.
                DB::select('SELECT setval(?, ?, false)', [$seqName, $nextId]);

                $this->info("Reset $table sequence to start at $nextId");

            } catch (\Exception $e) {
                $this->error("Failed to reset $table: ".$e->getMessage());
            }
        }

        $this->info('Sequence Reset Complete.');
    }
}
