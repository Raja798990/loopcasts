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
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->enum('level', ['beginner', 'intermediate', 'advanced']);
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->enum('status', ['draft', 'live', 'retired'])->default('draft');
            $table->date('published_on')->nullable();
            $table->unsignedInteger('single_price_cents');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
