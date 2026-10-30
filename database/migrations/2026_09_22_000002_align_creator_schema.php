<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Aligns the live database with the role system the codebase
        // already expects (see users table migration + seeders).
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 20)->default('user')->after('password');
            });
        }

        // Optional link + contact field for creator profiles.
        // Existing email-based linking keeps working untouched.
        if (! Schema::hasColumn('creators', 'user_id')) {
            Schema::table('creators', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('creators', 'phone')) {
            Schema::table('creators', function (Blueprint $table) {
                $table->string('phone')->nullable()->after('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('creators', function (Blueprint $table) {
            $table->dropColumn(['phone', 'user_id']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
