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
        Schema::create('blueprint_sections', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('blueprint_id')->constrained('blueprints')->cascadeOnDelete();
            $table->string('title');
            $table->string('handle')->nullable();
            $table->text('description')->nullable();
            $table->string('placement', 50)->default('main'); // main, sidebar
            $table->integer('order')->default(0);
            $table->timestamps();

            $table->index(['blueprint_id', 'order']);
        });

        Schema::table('blueprint_fields', function (Blueprint $table) {
            $table->foreignId('section_id')->nullable()->after('blueprint_id')->constrained('blueprint_sections')->cascadeOnDelete();
        });

        // Migrate existing blueprints: create a default section for each blueprint and attach fields
        $blueprints = DB::table('blueprints')->get();
        foreach ($blueprints as $blueprint) {
            $sectionId = DB::table('blueprint_sections')->insertGetId([
                'uuid' => (string) Str::uuid(),
                'blueprint_id' => $blueprint->id,
                'title' => $blueprint->title ?: 'Section',
                'placement' => $blueprint->placement ?: 'main',
                'order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('blueprint_fields')
                ->where('blueprint_id', $blueprint->id)
                ->whereNull('parent_id')
                ->update(['section_id' => $sectionId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('blueprint_fields', function (Blueprint $table) {
            $table->dropForeign(['section_id']);
            $table->dropColumn('section_id');
        });

        Schema::dropIfExists('blueprint_sections');
    }
};
