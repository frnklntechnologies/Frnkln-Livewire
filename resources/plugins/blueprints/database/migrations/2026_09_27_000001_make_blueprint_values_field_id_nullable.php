<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('blueprint_values', function (Blueprint $table) {
            // Drop previous unique constraint on field_id
            $table->dropUnique(['model_type', 'model_id', 'field_id']);

            // Make field_id nullable to support code-based / local blueprints
            $table->foreignId('field_id')->nullable()->change();

            // Add unique constraint by field_name instead
            $table->unique(['model_type', 'model_id', 'field_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('blueprint_values', function (Blueprint $table) {
            $table->dropUnique(['model_type', 'model_id', 'field_name']);
            $table->foreignId('field_id')->nullable(false)->change();
            $table->unique(['model_type', 'model_id', 'field_id']);
        });
    }
};
