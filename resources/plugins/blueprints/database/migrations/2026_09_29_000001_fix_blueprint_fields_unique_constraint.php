<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE blueprint_fields DROP CONSTRAINT IF EXISTS blueprint_fields_blueprint_id_name_unique');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS blueprint_fields_root_unique ON blueprint_fields (blueprint_id, name) WHERE parent_id IS NULL');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS blueprint_fields_sub_unique ON blueprint_fields (parent_id, name) WHERE parent_id IS NOT NULL');
        } elseif ($driver === 'sqlite') {
            // SQLite allows partial indexes
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS blueprint_fields_root_unique ON blueprint_fields (blueprint_id, name) WHERE parent_id IS NULL');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS blueprint_fields_sub_unique ON blueprint_fields (parent_id, name) WHERE parent_id IS NOT NULL');
        } else {
            Schema::table('blueprint_fields', function (Blueprint $table) {
                $table->dropUnique('blueprint_fields_blueprint_id_name_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql' || $driver === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS blueprint_fields_root_unique');
            DB::statement('DROP INDEX IF EXISTS blueprint_fields_sub_unique');
        }

        Schema::table('blueprint_fields', function (Blueprint $table) {
            $table->unique(['blueprint_id', 'name']);
        });
    }
};
