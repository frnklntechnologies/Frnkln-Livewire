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
        Schema::create('blueprint_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_id')->constrained('blueprint_fields')->cascadeOnDelete();
            $table->string('field_name', 100);
            $table->string('model_type', 191);
            $table->unsignedBigInteger('model_id');
            $table->longText('value')->nullable();
            $table->timestamps();

            $table->index(['model_type', 'model_id']);
            $table->index(['model_type', 'model_id', 'field_name']);
            $table->unique(['model_type', 'model_id', 'field_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blueprint_values');
    }
};
