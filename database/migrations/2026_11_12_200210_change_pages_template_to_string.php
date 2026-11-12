<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Page templates are now declared by the active theme ({Studly}Theme::pageTemplates()) on top of the core
     * default, full_width and without_layout, so the column holds any template key instead of a fixed enum.
     */
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('template', 100)->default('default')->change();
        });

        $this->restorePartialSlugIndex();
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->enum('template', ['default', 'full_width', 'without_layout'])->default('default')->change();
        });

        $this->restorePartialSlugIndex();
    }

    /**
     * SQLite rebuilds the table on column changes and recreates `pages_slug_unique` without its
     * `WHERE deleted_at IS NULL` clause; put the partial index (soft-deleted slugs can be reused) back.
     */
    private function restorePartialSlugIndex(): void
    {
        if (! in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS pages_slug_unique');
        DB::statement('CREATE UNIQUE INDEX pages_slug_unique ON pages (slug) WHERE deleted_at IS NULL');
    }
};
