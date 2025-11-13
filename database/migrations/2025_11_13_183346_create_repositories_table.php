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
        Schema::create('repositories', function (Blueprint $table) {
            $table->id();
            $table->string('host'); // 'github', 'gitlab', etc.
            $table->string('owner');
            $table->string('name');
            $table->string('full_name')->unique(); // 'github/laravel/framework'
            $table->json('metadata')->nullable(); // Raw API response
            $table->string('primary_language')->nullable();
            $table->integer('stars')->default(0);
            $table->integer('forks')->default(0);
            $table->integer('contributors_count')->default(0);
            $table->string('license')->nullable();
            $table->timestamp('last_fetched_at')->nullable();
            $table->timestamps();

            $table->index(['host', 'owner', 'name']);
            $table->index('last_fetched_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('repositories');
    }
};
