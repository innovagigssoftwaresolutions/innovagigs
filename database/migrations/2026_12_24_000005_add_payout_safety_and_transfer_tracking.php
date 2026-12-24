<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('withdrawals', function (Blueprint $table) {
            if (! Schema::hasColumn('withdrawals', 'gateway_transfer_id')) {
                $table->string('gateway_transfer_id', 100)->nullable()->after('gateway_payout_id');
            }
            if (! Schema::hasColumn('withdrawals', 'gateway_clawback_transfer_id')) {
                $table->string('gateway_clawback_transfer_id', 100)->nullable()->after('gateway_transfer_id');
            }
        });

        Schema::table('educator_payout_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('educator_payout_profiles', 'account_holder_name')) {
                $table->string('account_holder_name', 255)->nullable()->after('destination_type');
            }
            if (! Schema::hasColumn('educator_payout_profiles', 'available_for_withdrawal_at')) {
                $table->timestamp('available_for_withdrawal_at')->nullable()->after('approved_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('educator_payout_profiles', function (Blueprint $table) {
            foreach (['account_holder_name', 'available_for_withdrawal_at'] as $col) {
                if (Schema::hasColumn('educator_payout_profiles', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('withdrawals', function (Blueprint $table) {
            foreach (['gateway_transfer_id', 'gateway_clawback_transfer_id'] as $col) {
                if (Schema::hasColumn('withdrawals', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
