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
        Schema::create('blueprint_fields', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('blueprint_id')->constrained('blueprints')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('blueprint_fields')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('label', 255);
            $table->string('type', 50)->default('text');
            $table->text('instructions')->nullable();
            $table->string('placeholder', 255)->nullable();
            $table->text('default_value')->nullable();
            $table->json('options')->nullable();
            $table->integer('order')->default(0);
            $table->boolean('is_required')->default(false);
            $table->timestamps();

            $table->unique(['blueprint_id', 'name']);
            $table->index(['blueprint_id', 'order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blueprint_fields');
    }
};
