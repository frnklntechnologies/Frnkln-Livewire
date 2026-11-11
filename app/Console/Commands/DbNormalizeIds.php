<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DbNormalizeIds extends Command
{
    protected $signature = 'db:normalize-ids {--dry-run : Print changes without executing} {--force : Force operation without interaction}';

    protected $description = 'Normalize database IDs to start from 1 and update all foreign key references.';

    protected $driver;

    protected $offset = 1000000000; // 1 Billion offset to avoid collisions

    public function handle()
    {
        $this->driver = DB::connection()->getDriverName();

        if (! in_array($this->driver, ['mysql', 'pgsql', 'sqlite'])) {
            $this->error("Driver [{$this->driver}] is not fully supported yet.");

            return 1;
        }

        $this->warn('!!! DANGER ZONE !!!');
        $this->warn('This command will modify Primary Keys and ALL related Foreign Keys in your database.');
        $this->warn('It is DESTRUCTIVE. You MUST have a full backup before proceeding.');

        if (! $this->option('force')) {
            $confirmation = $this->ask("Please type 'I have a backup' to continue");
            if ($confirmation !== 'I have a backup') {
                $this->error('Aborting.');

                return 1;
            }
        }

        $dryRun = $this->option('dry-run');

        // 1. Map Dependencies
        $this->info('Mapping database dependencies...');
        $tables = $this->getTables();
        $dependencyMap = $this->buildDependencyMap($tables);

        if ($dryRun) {
            $this->info('Dry Run Mode. Listing planned changes:');
        }

        // Start Transaction
        if (! $dryRun) {
            DB::beginTransaction();
        }

        try {
            // Disable Foreign Keys
            if (! $dryRun) {
                $this->disableForeignKeys();
            }

            foreach ($tables as $table) {
                if ($this->shouldSkipTable($table)) {
                    continue;
                }

                $this->processTable($table, $dependencyMap, $dryRun);
            }

            // Enable Foreign Keys
            if (! $dryRun) {
                $this->enableForeignKeys();
            }

            if (! $dryRun) {
                DB::commit();
                $this->info('SUCCESS. All IDs normalized.');
                $this->comment("Run 'php artisan db:reset-sequences' now to fix auto-increments.");
            } else {
                $this->info('Dry Run Complete. No changes made.');
            }

        } catch (\Exception $e) {
            if (! $dryRun) {
                DB::rollBack();
            }
            $this->error('Error occurred: '.$e->getMessage());
            // Attempt to re-enable FKs if possible, though rollback should be enough
            try {
                $this->enableForeignKeys();
            } catch (\Exception $x) {
            }

            return 1;
        }

        return 0;
    }

    protected function getTables()
    {
        // Exclude internal tables
        $ignored = ['migrations', 'failed_jobs', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'job_batches', 'telescope_entries', 'telescope_entries_tags', 'telescope_monitoring'];
        $all = Schema::getTableListing();

        return array_values(array_diff($all, $ignored));
    }

    protected function shouldSkipTable($table)
    {
        return ! Schema::hasColumn($table, 'id');
    }

    protected function buildDependencyMap($tables)
    {
        // Returns [Table => [ [ChildTable, FkColumn], ... ]]
        $map = [];

        foreach ($tables as $targetTable) {
            $references = [];

            // This is computationally expensive, we scan all tables for FKs pointing to targetTable
            // For now, let's assume standard Laravel conventions 'singulartable_id' if constraints aren't easily readable via Schema in a generic way.
            // Better: Parse database constraints.

            $references = $this->getForeignKeysPointingTo($targetTable);
            $map[$targetTable] = $references;
        }

        return $map;
    }

    protected function getForeignKeysPointingTo($table)
    {
        $refs = [];
        $dbName = DB::connection()->getDatabaseName();

        if ($this->driver === 'mysql') {
            $results = DB::select('
                SELECT TABLE_NAME, COLUMN_NAME 
                FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
                WHERE REFERENCED_TABLE_SCHEMA = ? 
                AND REFERENCED_TABLE_NAME = ?
            ', [$dbName, $table]);

            foreach ($results as $row) {
                // Ignore self-referencing FKs if needed? No, we must update them too.
                $refs[] = ['table' => $row->TABLE_NAME, 'column' => $row->COLUMN_NAME];
            }
        } elseif ($this->driver === 'pgsql') {
            // Get current schema, default strictly to public if not set, but usually 'public'
            $schema = DB::getConfig('schema') ?: 'public';

            $results = DB::select("
                SELECT
                    tc.table_name, 
                    kcu.column_name 
                FROM 
                    information_schema.table_constraints AS tc 
                    JOIN information_schema.key_column_usage AS kcu 
                      ON tc.constraint_name = kcu.constraint_name 
                      AND tc.table_schema = kcu.table_schema
                    JOIN information_schema.constraint_column_usage AS ccu 
                      ON ccu.constraint_name = tc.constraint_name 
                      AND ccu.table_schema = tc.table_schema
                WHERE constraint_type = 'FOREIGN KEY' 
                AND ccu.table_name = ?
                AND tc.table_schema = ?
            ", [$table, $schema]);

            foreach ($results as $row) {
                $refs[] = ['table' => $row->table_name, 'column' => $row->column_name];
            }
        }

        return $refs;
    }

    protected function processTable($table, $dependencyMap, $dryRun)
    {
        $this->info("Processing table: $table");

        // Get all IDs
        $ids = DB::table($table)->orderBy('id')->pluck('id')->toArray();
        if (empty($ids)) {
            return;
        }

        // Calculate Mapping
        $mapping = [];
        $needsUpdate = false;
        $newId = 1;
        foreach ($ids as $oldId) {
            if ($oldId != $newId) {
                $needsUpdate = true;
            }
            $mapping[$oldId] = $newId;
            $newId++;
        }

        if (! $needsUpdate) {
            $this->info('  - Already normalized.');

            return;
        }

        $count = count($mapping);
        $this->info("  - Normalizing $count records...");

        if ($dryRun) {
            foreach ($dependencyMap[$table] ?? [] as $dep) {
                $this->info("    - Would update reference in {$dep['table']}.{$dep['column']}");
            }

            return;
        }

        // 1. Create Temp Table for Mapping
        // Use a standard table name to avoid potential temp table visibility issues in some drivers/configs,
        // but explicit DROP makes it safe.
        $tempTableName = 'tmp_map_'.$table;
        Schema::dropIfExists($tempTableName);

        Schema::create($tempTableName, function ($table) {
            $table->unsignedBigInteger('old_id'); // Indexing this is key
            $table->unsignedBigInteger('new_id');
            // Add index for performance
            $table->index('old_id');
        });

        // Bulk Insert Mapping
        $chunks = array_chunk($mapping, 1000, true);
        foreach ($chunks as $chunk) {
            $data = [];
            foreach ($chunk as $old => $new) {
                // Insert all because we need to join on them.
                $data[] = ['old_id' => $old, 'new_id' => $new];
            }
            if (! empty($data)) {
                DB::table($tempTableName)->insert($data);
            }
        }

        $offset = $this->offset;

        // Step 1: Shift UP
        $this->info('    - Shifting IDs...');

        // Update Table specific rows
        $this->updateWithJoin(
            $table,
            $tempTableName,
            "$table.id", "$tempTableName.old_id",
            ['id' => DB::raw("id + $offset")]
        );

        // Update Children
        foreach ($dependencyMap[$table] ?? [] as $dep) {
            $this->updateWithJoin(
                $dep['table'],
                $tempTableName,
                "{$dep['table']}.{$dep['column']}", "$tempTableName.old_id",
                [$dep['column'] => DB::raw("{$dep['column']} + $offset")]
            );
        }

        // Step 2: Shift DOWN to New ID
        $this->info('    - Applying new IDs...');

        // Note: We join on (table.id = map.old + offset)
        // But for updateWithJoin helper, strictly 'id' might be ambiguous or complex to express in raw SQL generation.
        // Let's implement a specific ShiftDown helper or generic raw execution.

        // Generic Raw Update for Shift Down
        $this->executeShiftDown($table, 'id', $tempTableName, $offset);

        foreach ($dependencyMap[$table] ?? [] as $dep) {
            $this->executeShiftDown($dep['table'], $dep['column'], $tempTableName, $offset);
        }

        Schema::dropIfExists($tempTableName);
    }

    protected function updateWithJoin($targetTable, $joinTable, $targetCol, $joinCol, $updates)
    {
        // Simple Join Update
        // MySQL: UPDATE T JOIN J ON T.c = J.c SET T.col = val
        // PG: UPDATE T SET col = val FROM J WHERE T.c = J.c

        $colAssignment = [];
        foreach ($updates as $col => $val) {
            // $val is DB::raw
            $colAssignment[] = "$col = $val";
        }
        $setString = implode(', ', $colAssignment);

        if ($this->driver === 'mysql') {
            $sql = "UPDATE $targetTable JOIN $joinTable ON $targetCol = $joinCol SET $setString";
            DB::statement($sql);
        } elseif ($this->driver === 'pgsql') {
            // Extract pure column names from "table.col" if needed,
            // but PG UPDATE target SET ... FROM join_table WHERE target.col = join_table.col

            // For Postgres, the target table in SET clause should not have alias/table prefix usually?
            // "UPDATE users SET id = ... FROM ..."

            // Generate WHERE clause from ON condition
            $where = "$targetCol = $joinCol";

            // Remove table prefix from set string for PG if it exists
            $cleanSetString = str_replace("$targetTable.", '', $setString);

            $sql = "UPDATE $targetTable SET $cleanSetString FROM $joinTable WHERE $where";
            DB::statement($sql);
        } elseif ($this->driver === 'sqlite') {
            // SQLite Update with Join via Subquery/Where IN
            // UPDATE T SET col = (SELECT ... FROM J WHERE ...) WHERE EXISTS ...
            // Complex for generic value calculation.
            // Fallback: Loop update? Or simple WHERE IN if value is just +Offset

            // For "+ OFFSET", we don't need the join value, just existence in join table.
            // "UPDATE T SET col = col + offset WHERE col IN (SELECT old_id FROM map)"

            // Clean Join Col to strict column
            $joinColName = explode('.', $joinCol)[1] ?? $joinCol;

            // Extract column from updates
            foreach ($updates as $col => $val) {
                // $val is "col + offset"
                // Extract column name
                $targetColName = $col;
                $expression = $val;

                // "UPDATE target SET col = col + offset WHERE col IN (SELECT old_id FROM temp)"
                $sql = "UPDATE $targetTable SET $col = $expression WHERE $targetColName IN (SELECT $joinColName FROM $joinTable)";
                DB::statement($sql);
            }
        }
    }

    protected function executeShiftDown($targetTable, $targetCol, $mapTable, $offset)
    {
        // TARGET.col = MAP.new_id
        // JOIN ON TARGET.col = MAP.old_id + OFFSET

        if ($this->driver === 'mysql') {
            // MySQL
            $sql = "UPDATE $targetTable 
                    JOIN $mapTable ON $targetTable.$targetCol = ($mapTable.old_id + $offset)
                    SET $targetTable.$targetCol = $mapTable.new_id";
            DB::statement($sql);

        } elseif ($this->driver === 'pgsql') {
            // Postgres
            $sql = "UPDATE $targetTable 
                    SET $targetCol = $mapTable.new_id 
                    FROM $mapTable 
                    WHERE $targetTable.$targetCol = ($mapTable.old_id + $offset)";
            DB::statement($sql);

        } elseif ($this->driver === 'sqlite') {
            // SQLite
            // UPDATE target SET col = (SELECT new_id FROM map WHERE map.old_id + offset = target.col)
            // WHERE EXISTS (SELECT 1 FROM map WHERE map.old_id + offset = target.col)

            $sql = "UPDATE $targetTable 
                     SET $targetCol = (
                        SELECT new_id FROM $mapTable WHERE ($mapTable.old_id + $offset) = $targetTable.$targetCol
                     )
                     WHERE EXISTS (
                        SELECT 1 FROM $mapTable WHERE ($mapTable.old_id + $offset) = $targetTable.$targetCol
                     )";
            DB::statement($sql);
        }
    }

    protected function disableForeignKeys()
    {
        if ($this->driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        } elseif ($this->driver === 'pgsql') {
            DB::statement("SET session_replication_role = 'replica';");
        } elseif ($this->driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');
        }
    }

    protected function enableForeignKeys()
    {
        if ($this->driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        } elseif ($this->driver === 'pgsql') {
            DB::statement("SET session_replication_role = 'origin';");
        } elseif ($this->driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON;');
        }
    }
}
