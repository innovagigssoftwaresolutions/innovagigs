<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'free_preview_lessons')) {
                $table->unsignedTinyInteger('free_preview_lessons')
                    ->default(3)
                    ->after('published');
            }
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (Schema::hasColumn('courses', 'free_preview_lessons')) {
                $table->dropColumn('free_preview_lessons');
            }
        });
    }
};
