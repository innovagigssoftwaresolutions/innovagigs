<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creators', function (Blueprint $table) {
            if (! Schema::hasColumn('creators', 'country')) {
                $table->char('country', 2)->nullable()->after('email');
            }
            if (! Schema::hasColumn('creators', 'country_verified_at')) {
                $table->timestamp('country_verified_at')->nullable()->after('country');
            }
            if (! Schema::hasColumn('creators', 'country_reconciliation_required')) {
                $table->boolean('country_reconciliation_required')->default(false)->after('country_verified_at');
            }
            if (! Schema::hasColumn('creators', 'country_change_requested_to')) {
                $table->char('country_change_requested_to', 2)->nullable()->after('country_reconciliation_required');
            }
            if (! Schema::hasColumn('creators', 'country_change_reason')) {
                $table->text('country_change_reason')->nullable()->after('country_change_requested_to');
            }
            if (! Schema::hasColumn('creators', 'country_change_requested_at')) {
                $table->timestamp('country_change_requested_at')->nullable()->after('country_change_reason');
            }
        });

        Schema::table('creator_bachs_accounts', function (Blueprint $table) {
            if (! Schema::hasColumn('creator_bachs_accounts', 'country')) {
                $table->char('country', 2)->nullable()->after('account_id');
            }
            if (! Schema::hasColumn('creator_bachs_accounts', 'requirements_collector')) {
                $table->string('requirements_collector', 20)->nullable()->after('status');
            }
            if (! Schema::hasColumn('creator_bachs_accounts', 'verification_status')) {
                $table->string('verification_status', 30)->default('not_started')->after('requirements_collector');
            }
            if (! Schema::hasColumn('creator_bachs_accounts', 'person_id')) {
                $table->string('person_id', 100)->nullable()->after('verification_status');
            }
            if (! Schema::hasColumn('creator_bachs_accounts', 'requirements_currently_due')) {
                $table->json('requirements_currently_due')->nullable()->after('capabilities');
            }
            if (! Schema::hasColumn('creator_bachs_accounts', 'requirements_past_due')) {
                $table->json('requirements_past_due')->nullable()->after('requirements_currently_due');
            }
            if (! Schema::hasColumn('creator_bachs_accounts', 'requirements_pending_verification')) {
                $table->json('requirements_pending_verification')->nullable()->after('requirements_past_due');
            }
            if (! Schema::hasColumn('creator_bachs_accounts', 'requirements_disabled_reason')) {
                $table->string('requirements_disabled_reason', 255)->nullable()->after('requirements_pending_verification');
            }
            if (! Schema::hasColumn('creator_bachs_accounts', 'onboarding_url')) {
                $table->text('onboarding_url')->nullable()->after('requirements_disabled_reason');
            }
            if (! Schema::hasColumn('creator_bachs_accounts', 'onboarding_url_expires_at')) {
                $table->timestamp('onboarding_url_expires_at')->nullable()->after('onboarding_url');
            }
            if (! Schema::hasColumn('creator_bachs_accounts', 'last_synced_at')) {
                $table->timestamp('last_synced_at')->nullable()->after('onboarding_url_expires_at');
            }
            if (! Schema::hasColumn('creator_bachs_accounts', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('last_synced_at');
            }
        });

        Schema::table('educator_payout_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('educator_payout_profiles', 'bachs_account_id')) {
                $table->string('bachs_account_id', 100)->nullable()->after('creator_id');
            }
            if (! Schema::hasColumn('educator_payout_profiles', 'country')) {
                $table->char('country', 2)->nullable()->after('currency');
            }
            if (! Schema::hasColumn('educator_payout_profiles', 'status_reason')) {
                $table->text('status_reason')->nullable()->after('status');
            }
            if (! Schema::hasColumn('educator_payout_profiles', 'last_synced_at')) {
                $table->timestamp('last_synced_at')->nullable()->after('approved_at');
            }
        });

        Schema::table('educator_kyc_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('educator_kyc_submissions', 'provider')) {
                $table->string('provider', 30)->default('bachs')->after('creator_id');
            }
            if (! Schema::hasColumn('educator_kyc_submissions', 'provider_account_id')) {
                $table->string('provider_account_id', 100)->nullable()->after('provider');
            }
        });
    }

    public function down(): void
    {
        Schema::table('educator_kyc_submissions', function (Blueprint $table) {
            foreach (['provider', 'provider_account_id'] as $col) {
                if (Schema::hasColumn('educator_kyc_submissions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('educator_payout_profiles', function (Blueprint $table) {
            foreach (['bachs_account_id', 'country', 'status_reason', 'last_synced_at'] as $col) {
                if (Schema::hasColumn('educator_payout_profiles', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('creator_bachs_accounts', function (Blueprint $table) {
            foreach ([
                'country', 'requirements_collector', 'verification_status', 'person_id',
                'requirements_currently_due', 'requirements_past_due', 'requirements_pending_verification',
                'requirements_disabled_reason', 'onboarding_url', 'onboarding_url_expires_at',
                'last_synced_at', 'verified_at',
            ] as $col) {
                if (Schema::hasColumn('creator_bachs_accounts', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('creators', function (Blueprint $table) {
            foreach ([
                'country', 'country_verified_at', 'country_reconciliation_required',
                'country_change_requested_to', 'country_change_reason', 'country_change_requested_at',
            ] as $col) {
                if (Schema::hasColumn('creators', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
