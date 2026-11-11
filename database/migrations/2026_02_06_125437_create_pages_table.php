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
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->nullable();
            $table->text('description')->nullable();
            $table->longText('content')->nullable();
            $table->json('builder_content')->nullable();
            $table->boolean('use_builder')->default(false);
            $table->enum('template', ['default', 'full_width', 'without_layout'])->default('default');
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->json('faq_schema')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
        });

        $driver = DB::getDriverName();
        if (in_array($driver, ['pgsql', 'sqlite'])) {
            DB::statement('CREATE UNIQUE INDEX pages_slug_unique ON pages (slug) WHERE deleted_at IS NULL');
        } else {
            Schema::table('pages', function (Blueprint $table) {
                $table->unique('slug', 'pages_slug_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
