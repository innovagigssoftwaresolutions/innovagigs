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
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('course_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->timestamp('purchased_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->decimal('price_paid', 10, 2)->default(0.00);

            $table->boolean('active')->default(true);
            $table->boolean('certificate_issued')->default(false);
            $table->timestamp('unenrolled_at')->nullable();

            // Cached progress for fast dashboards
            $table->unsignedTinyInteger('progress_percent')->default(0);

            $table->timestamps();

            // Ensure one enrollment per user per course
            $table->unique(['user_id', 'course_id'], 'user_course_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
