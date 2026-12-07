<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Admin moderation + primary-admin protection.
     *
     * Reuses existing tables — no duplicate users/courses/purchases storage.
     * Suspensions are safe state changes (timestamps + reasons), never deletes.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable()->after('email');
            }
            if (! Schema::hasColumn('users', 'suspended_at')) {
                $table->timestamp('suspended_at')->nullable()->after('remember_token');
            }
            if (! Schema::hasColumn('users', 'suspension_reason')) {
                $table->string('suspension_reason', 500)->nullable()->after('suspended_at');
            }
            if (! Schema::hasColumn('users', 'is_primary_admin')) {
                $table->boolean('is_primary_admin')->default(false)->after('suspension_reason');
            }
        });

        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'suspended_at')) {
                $table->timestamp('suspended_at')->nullable()->after('published');
            }
            if (! Schema::hasColumn('courses', 'suspension_reason')) {
                $table->string('suspension_reason', 500)->nullable()->after('suspended_at');
            }
        });

        Schema::table('course_reviews', function (Blueprint $table) {
            if (! Schema::hasColumn('course_reviews', 'hidden_at')) {
                $table->timestamp('hidden_at')->nullable()->after('review');
            }
            if (! Schema::hasColumn('course_reviews', 'hidden_reason')) {
                $table->string('hidden_reason', 500)->nullable()->after('hidden_at');
            }
        });

        // Designate the existing primary admin (oldest admin account) so the
        // Admin UI can protect it from deletion/demotion/suspension.
        // Identity is the explicit is_primary_admin flag — never just email.
        $primary = \App\Models\User::where('role', 'admin')->orderBy('id')->first();
        if ($primary && ! $primary->is_primary_admin) {
            $primary->forceFill(['is_primary_admin' => true])->save();
        }
    }

    public function down(): void
    {
        Schema::table('course_reviews', function (Blueprint $table) {
            $table->dropColumn(['hidden_at', 'hidden_reason']);
        });
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['suspended_at', 'suspension_reason']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'suspended_at', 'suspension_reason', 'is_primary_admin']);
        });
    }
};
