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
        Schema::create('badges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repository_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // 'github_stars', 'packagist_downloads', etc.
            $table->string('label');
            $table->string('shield_url');
            $table->string('markdown');
            $table->string('html')->nullable();
            $table->integer('priority')->default(0); // Display order
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['repository_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('badges');
    }
};
