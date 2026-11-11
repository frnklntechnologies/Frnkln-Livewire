<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * All CRUD tables that must have a uuid column.
     *
     * @var array<string>
     */
    protected array $tables = [
        // Core
        'users',
        'roles',
        'rbac_roles',
        'pages',
        'menus',
        'menu_items',
        'email_templates',
        'contacts',
        'categories',

        // Slider Plugin
        'sliders',
        'slider_items',

        // Blog Plugin
        'blog_posts',
        'blog_categories',
        'blog_tags',

        // Media Manager Plugin
        'media',
        'media_folders',

        // Fiscal Plugin
        'fiscal_settings',
        'fiscal_certificates',
        'fiscal_documents',
        'fiscal_document_events',
        'fiscal_webhook_events',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'uuid')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->uuid('uuid')->nullable()->after('id');
                });

                // Backfill UUIDs for existing rows
                $rows = DB::table($tableName)->whereNull('uuid')->select('id')->get();
                foreach ($rows as $row) {
                    DB::table($tableName)->where('id', $row->id)->update([
                        'uuid' => (string) Str::uuid(),
                    ]);
                }

                // Add unique index after backfilling
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unique('uuid');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'uuid')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('uuid');
                });
            }
        }
    }
};
