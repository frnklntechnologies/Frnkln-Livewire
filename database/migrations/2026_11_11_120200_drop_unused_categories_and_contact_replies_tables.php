<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `categories` was superseded by the Blog plugin's `blog_categories`, and `contact_replies`
 * by the Contacts plugin's `contact_messages`; nothing reads or writes either table.
 * The `contacts` table itself is owned by the Contacts plugin migrations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('contact_replies');
        Schema::dropIfExists('categories');
    }

    public function down(): void
    {
        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->string('slug')->unique();
                $table->text('description')->nullable();
                $table->string('status')->default('published');
                $table->integer('order')->default(0);
                $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('contact_replies') && Schema::hasTable('contacts')) {
            Schema::create('contact_replies', function (Blueprint $table) {
                $table->id();
                $table->foreignId('contact_id')->constrained('contacts')->cascadeOnDelete();
                $table->text('content');
                $table->timestamps();
            });
        }
    }
};
