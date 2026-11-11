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
        if (Schema::hasTable('members') && ! Schema::hasColumn('members', 'deleted_at')) {
            Schema::table('members', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('member_addresses')) {
            Schema::create('member_addresses', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->nullable()->unique();
                $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
                $table->string('name')->nullable();
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->string('country')->nullable();
                $table->string('state')->nullable();
                $table->string('city')->nullable();
                $table->string('address')->nullable();
                $table->string('zip_code')->nullable();
                $table->boolean('is_default')->default(false);
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_addresses');

        if (Schema::hasTable('members') && Schema::hasColumn('members', 'deleted_at')) {
            Schema::table('members', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
