<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('processing_fee_bearer', 12)->nullable()->after('processing_fee_currency');
            $table->decimal('settlement_amount', 20, 2)->nullable()->after('actual_collected_amount');
            $table->char('settlement_currency', 3)->nullable()->after('settlement_amount');
            $table->timestamp('earnings_available_at')->nullable()->after('succeeded_at');
            $table->timestamp('earnings_released_at')->nullable()->after('earnings_available_at');
        });

        DB::table('payments')
            ->where('status', 'successful')
            ->whereNull('earnings_released_at')
            ->update([
                'earnings_released_at' => DB::raw('COALESCE(succeeded_at, updated_at, created_at, CURRENT_TIMESTAMP)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn([
                'processing_fee_bearer',
                'settlement_amount',
                'settlement_currency',
                'earnings_available_at',
                'earnings_released_at',
            ]);
        });
    }
};
