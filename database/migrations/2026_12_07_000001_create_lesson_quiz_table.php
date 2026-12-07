<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive association for attaching existing quizzes to lessons without
     * changing their original lesson_id ownership or quiz attempt history.
     */
    public function up(): void
    {
        Schema::create('lesson_quiz', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['lesson_id', 'quiz_id']);
            $table->index('quiz_id');
        });

        DB::table('quizzes')
            ->select(['id', 'lesson_id'])
            ->orderBy('id')
            ->chunk(250, function ($quizzes): void {
                $now = now();

                DB::table('lesson_quiz')->insertOrIgnore(
                    $quizzes->map(fn ($quiz) => [
                        'lesson_id' => $quiz->lesson_id,
                        'quiz_id' => $quiz->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all()
                );
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_quiz');
    }
};
