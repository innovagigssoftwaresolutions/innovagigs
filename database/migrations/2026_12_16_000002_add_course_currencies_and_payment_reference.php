<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('financial_settings')) {
            DB::table('financial_settings')->updateOrInsert(
                ['key' => 'commission_percentage'],
                ['value' => '20.0000', 'updated_at' => now()]
            );
        }

        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'price_ngn')) {
                $table->decimal('price_ngn', 20, 2)->nullable()->after('price');
            }
            if (! Schema::hasColumn('courses', 'price_usd')) {
                $table->decimal('price_usd', 20, 2)->nullable()->after('price_ngn');
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index(['status', 'last_reconciliation_at'], 'payments_reconciliation_index');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('financial_settings')) {
            DB::table('financial_settings')->where('key', 'commission_percentage')->delete();
        }
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_reconciliation_index');
        });
        Schema::table('courses', function (Blueprint $table) {
            if (Schema::hasColumn('courses', 'price_usd')) {
                $table->dropColumn('price_usd');
            }
            if (Schema::hasColumn('courses', 'price_ngn')) {
                $table->dropColumn('price_ngn');
            }
        });
    }
};
