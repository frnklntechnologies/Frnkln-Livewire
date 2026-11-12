<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Widgets placed in the widget areas (sidebars) a theme declares, scoped per theme.
     */
    public function up(): void
    {
        Schema::create('theme_widgets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->nullable()->unique();
            $table->string('theme', 100);
            $table->string('sidebar', 100);
            $table->string('widget', 100);
            $table->unsignedInteger('position')->default(0);
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['theme', 'sidebar', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('theme_widgets');
    }
};
