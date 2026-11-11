<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->nullable()->unique();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('status')->default('draft'); // draft, published
            $table->string('image')->nullable();
            $table->longText('content')->nullable();
            $table->text('description')->nullable();

            $table->unsignedBigInteger('views')->default(0);

            // Scheduling and Publishing
            $table->timestamp('schedule_post')->nullable();
            $table->timestamp('published_at')->nullable();

            $table->foreignId('author_id')->constrained('users');

            // SEO
            $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable();
            $table->string('seo_image')->nullable();
            $table->string('seo_index')->default('index'); // index, noindex

            // Schema
            $table->text('faq_schema')->nullable(); // JSON string or text structure
            $table->json('faqs')->nullable(); // Structured FAQ data

            $table->timestamps();

            $table->index(['status', 'published_at'], 'blog_posts_status_published_at_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_posts');
    }
};
