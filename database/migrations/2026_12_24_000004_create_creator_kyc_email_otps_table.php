<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creators', function (Blueprint $table) {
            if (! Schema::hasColumn('creators', 'kyc_verified_email')) {
                $table->string('kyc_verified_email', 255)->nullable()->after('email');
            }
            if (! Schema::hasColumn('creators', 'kyc_email_verified_at')) {
                $table->timestamp('kyc_email_verified_at')->nullable()->after('kyc_verified_email');
            }
        });

        if (! Schema::hasTable('creator_kyc_email_otps')) {
            Schema::create('creator_kyc_email_otps', function (Blueprint $table) {
                $table->id();
                $table->foreignId('creator_id')->constrained('creators')->cascadeOnDelete();
                $table->string('email', 255);
                $table->string('otp_hash', 255);
                $table->timestamp('expires_at');
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->timestamp('last_sent_at');
                $table->timestamp('used_at')->nullable();
                $table->timestamp('locked_at')->nullable();
                $table->timestamps();

                $table->index(['creator_id', 'expires_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('creator_kyc_email_otps');

        Schema::table('creators', function (Blueprint $table) {
            foreach (['kyc_email_verified_at', 'kyc_verified_email'] as $col) {
                if (Schema::hasColumn('creators', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
