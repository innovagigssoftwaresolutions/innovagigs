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

            // Creator (Instructor)
            $table->foreignId('creator_id')
                ->constrained('creators')
                ->cascadeOnDelete();

            // Career & Skill (optional taxonomy — creators are never forced to pick one)
            $table->foreignId('career_id')
                ->nullable()
                ->constrained('careers')
                ->nullOnDelete();

            $table->foreignId('skill_id')
                ->nullable()
                ->constrained('skills')
                ->nullOnDelete();

            $table->string('name');
            $table->string('slug')->unique();

            $table->text('description')->nullable();
            $table->string('thumbnail')->nullable();
            $table->decimal('price', 10, 2)->default(0.00);

            // Versioning
            $table->string('version')->default('1.0');
            $table->foreignId('parent_course_id')
                ->nullable()
                ->constrained('courses')
                ->nullOnDelete();

            $table->boolean('published')->default(false);
            $table->json('meta')->nullable();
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
