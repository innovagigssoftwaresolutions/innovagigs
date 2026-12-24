<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('withdrawals', function (Blueprint $table) {
            if (! Schema::hasColumn('withdrawals', 'otp_verified_at')) {
                $table->timestamp('otp_verified_at')->nullable()->after('requested_at');
            }
            if (! Schema::hasColumn('withdrawals', 'gateway_submitted_at')) {
                $table->timestamp('gateway_submitted_at')->nullable()->after('approved_at');
            }
            if (! Schema::hasColumn('withdrawals', 'gateway_status')) {
                $table->string('gateway_status', 30)->nullable()->after('status');
            }
            if (! Schema::hasColumn('withdrawals', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('failed_at');
            }
        });

        Schema::table('withdrawals', function (Blueprint $table) {
            $table->index(['status', 'requested_at'], 'withdrawals_status_requested_idx');
        });

        Schema::table('withdrawal_otps', function (Blueprint $table) {
            if (! Schema::hasColumn('withdrawal_otps', 'locked_at')) {
                $table->timestamp('locked_at')->nullable()->after('used_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('withdrawal_otps', function (Blueprint $table) {
            if (Schema::hasColumn('withdrawal_otps', 'locked_at')) {
                $table->dropColumn('locked_at');
            }
        });

        Schema::table('withdrawals', function (Blueprint $table) {
            $table->dropIndex('withdrawals_status_requested_idx');
            foreach (['otp_verified_at', 'gateway_submitted_at', 'gateway_status', 'cancelled_at'] as $column) {
                if (Schema::hasColumn('withdrawals', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
