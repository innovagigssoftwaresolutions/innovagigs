<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('creator_email_change_requests')) {
            Schema::create('creator_email_change_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('creator_id')->constrained('creators')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('old_email', 255);
                $table->string('new_email', 255);
                $table->boolean('requires_old_email_otp')->default(false);

                $table->string('old_otp_hash', 255)->nullable();
                $table->timestamp('old_otp_expires_at')->nullable();
                $table->unsignedTinyInteger('old_otp_attempts')->default(0);
                $table->timestamp('old_otp_verified_at')->nullable();

                $table->string('new_otp_hash', 255)->nullable();
                $table->timestamp('new_otp_expires_at')->nullable();
                $table->unsignedTinyInteger('new_otp_attempts')->default(0);
                $table->timestamp('new_otp_verified_at')->nullable();

                $table->timestamp('last_sent_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();

                $table->index(['creator_id', 'completed_at', 'cancelled_at'], 'creator_email_chg_active_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('creator_email_change_requests');
    }
};
