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
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->json('content')->nullable();
            $table->enum('content_type', ['video', 'text', 'audio', 'file', 'live']);
            $table->enum('video_type', ['youtube', 'vimeo', 'file'])->nullable();
            $table->text('video_source')->nullable(); // store full iframe code or file URL
            $table->json('attachments')->nullable();
            $table->integer('order')->default(0);
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->boolean('published')->default(true);
            $table->timestamps();
            $table->unique(['module_id', 'slug']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lessons');
    }
};
