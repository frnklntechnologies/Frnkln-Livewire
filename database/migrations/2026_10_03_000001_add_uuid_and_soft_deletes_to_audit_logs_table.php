<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('audit_logs')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                if (! Schema::hasColumn('audit_logs', 'uuid')) {
                    $table->uuid('uuid')->nullable()->unique()->after('id');
                }
                if (! Schema::hasColumn('audit_logs', 'deleted_at')) {
                    $table->softDeletes();
                }
            });

            $rows = DB::table('audit_logs')->whereNull('uuid')->select('id')->get();
            foreach ($rows as $row) {
                DB::table('audit_logs')->where('id', $row->id)->update(['uuid' => (string) Str::uuid()]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('audit_logs')) {
            Schema::table('audit_logs', function (Blueprint $table) {
                if (Schema::hasColumn('audit_logs', 'uuid')) {
                    $table->dropColumn('uuid');
                }
                if (Schema::hasColumn('audit_logs', 'deleted_at')) {
                    $table->dropSoftDeletes();
                }
            });
        }
    }
};
