<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('contacts')) {
            Schema::create('contacts', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->nullable()->unique();
                $table->string('name');
                $table->string('email')->index();
                $table->string('phone')->nullable();
                $table->string('address')->nullable();
                $table->string('subject')->nullable();
                $table->text('content')->nullable();
                $table->string('status', 20)->default('new')->index();
                $table->boolean('is_read')->default(false)->index();
                $table->timestamp('replied_at')->nullable();
                $table->foreignId('replied_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->json('custom_fields')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['status', 'created_at']);
                $table->index(['is_read', 'status']);
            });
        } else {
            Schema::table('contacts', function (Blueprint $table) {
                if (! Schema::hasColumn('contacts', 'uuid')) {
                    $table->uuid('uuid')->nullable()->unique();
                }
                if (! Schema::hasColumn('contacts', 'phone')) {
                    $table->string('phone')->nullable();
                }
                if (! Schema::hasColumn('contacts', 'address')) {
                    $table->string('address')->nullable();
                }
                if (! Schema::hasColumn('contacts', 'is_read')) {
                    $table->boolean('is_read')->default(false)->index();
                }
                if (! Schema::hasColumn('contacts', 'replied_at')) {
                    $table->timestamp('replied_at')->nullable();
                }
                if (! Schema::hasColumn('contacts', 'replied_by')) {
                    $table->foreignId('replied_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('contacts', 'ip_address')) {
                    $table->string('ip_address', 45)->nullable();
                }
                if (! Schema::hasColumn('contacts', 'user_agent')) {
                    $table->text('user_agent')->nullable();
                }
                if (! Schema::hasColumn('contacts', 'custom_fields')) {
                    $table->json('custom_fields')->nullable();
                }
                if (! Schema::hasColumn('contacts', 'deleted_at')) {
                    $table->softDeletes();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
