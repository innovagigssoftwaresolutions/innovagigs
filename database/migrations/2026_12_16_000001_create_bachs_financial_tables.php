<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('creator_id')->constrained('creators')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('internal_reference', 100)->unique();
            $table->string('gateway_checkout_id', 100)->nullable()->unique();
            $table->string('gateway_charge_id', 100)->nullable()->unique();
            $table->string('gateway_transaction_reference', 100)->nullable();
            $table->string('status', 30)->default('initiated')->index();
            $table->char('currency', 3);
            $table->decimal('gross_amount', 20, 2);
            $table->decimal('processing_fee', 20, 2)->default(0);
            $table->decimal('commission_percentage', 8, 4)->default(0);
            $table->decimal('commission_amount', 20, 2)->default(0);
            $table->decimal('educator_net', 20, 2)->default(0);
            $table->decimal('actual_collected_amount', 20, 2)->nullable();
            $table->json('gateway_payload')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('succeeded_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamp('last_reconciliation_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'currency']);
            $table->index(['user_id', 'course_id']);
        });

        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id', 100)->unique();
            $table->string('event_type', 100)->index();
            $table->json('payload');
            $table->boolean('signature_valid')->default(false);
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->unsignedSmallInteger('processing_attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained('creators')->cascadeOnUpdate()->restrictOnDelete();
            $table->char('currency', 3);
            $table->decimal('available_amount', 20, 2)->default(0);
            $table->decimal('pending_amount', 20, 2)->default(0);
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();
            $table->unique(['creator_id', 'currency'], 'wallet_creator_currency_unique');
        });

        Schema::create('wallet_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained('creators')->restrictOnDelete();
            $table->char('currency', 3);
            $table->string('entry_type', 40);
            $table->decimal('amount', 20, 2);
            $table->decimal('balance_before', 20, 2);
            $table->decimal('balance_after', 20, 2);
            $table->string('source_type', 100);
            $table->unsignedBigInteger('source_id');
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['source_type', 'source_id', 'entry_type', 'currency'], 'wallet_ledger_source_unique');
            $table->index(['creator_id', 'currency', 'created_at']);
        });

        Schema::create('creator_bachs_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->unique()->constrained('creators')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('account_id', 100)->unique();
            $table->string('environment', 10)->default('sandbox');
            $table->string('status', 30)->default('pending');
            $table->json('capabilities')->nullable();
            $table->timestamps();
        });

        Schema::create('educator_kyc_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained('creators')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('status', 20)->default('pending');
            $table->string('legal_name', 255);
            $table->char('country', 2);
            $table->date('date_of_birth')->nullable();
            $table->text('address')->nullable();
            $table->string('id_type', 50)->nullable();
            $table->string('id_document_number', 255)->nullable();
            $table->string('id_document_path', 255);
            $table->string('supporting_document_path', 255)->nullable();
            $table->text('review_note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['creator_id', 'status']);
        });

        Schema::create('educator_payout_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained('creators')->cascadeOnUpdate()->restrictOnDelete();
            $table->char('currency', 3);
            $table->string('gateway_destination_id', 100)->unique();
            $table->string('destination_type', 50);
            $table->string('status', 30)->default('pending');
            $table->boolean('is_usable')->default(false);
            $table->json('destination_metadata')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['creator_id', 'currency', 'gateway_destination_id'], 'payout_profile_unique');
        });

        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained('creators')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('payout_profile_id')->constrained('educator_payout_profiles')->restrictOnDelete();
            $table->string('internal_reference', 100)->unique();
            $table->string('gateway_payout_id', 100)->nullable()->unique();
            $table->string('gateway_reference', 100)->nullable()->unique();
            $table->char('currency', 3);
            $table->decimal('amount', 20, 2);
            $table->decimal('fee', 20, 2)->default(0);
            $table->decimal('total_debited', 20, 2);
            $table->string('status', 30)->default('requested')->index();
            $table->text('failure_reason')->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('processing_at')->nullable();
            $table->timestamp('successful_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamp('last_reconciliation_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['creator_id', 'currency', 'status']);
        });

        Schema::create('withdrawal_otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('withdrawal_id')->constrained('withdrawals')->cascadeOnDelete();
            $table->string('otp_hash', 255);
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('last_sent_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->index(['withdrawal_id', 'expires_at']);
        });

        Schema::create('financial_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value');
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('financial_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100)->index();
            $table->string('subject_type', 100);
            $table->unsignedBigInteger('subject_id');
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->text('reason')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
        });

        Schema::table('enrollments', function (Blueprint $table) {
            if (! Schema::hasColumn('enrollments', 'payment_id')) {
                $table->foreignId('payment_id')->nullable()->after('course_id')->constrained('payments')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            if (Schema::hasColumn('enrollments', 'payment_id')) {
                $table->dropConstrainedForeignId('payment_id');
            }
        });
        Schema::dropIfExists('financial_audit_logs');
        Schema::dropIfExists('financial_settings');
        Schema::dropIfExists('withdrawal_otps');
        Schema::dropIfExists('withdrawals');
        Schema::dropIfExists('educator_payout_profiles');
        Schema::dropIfExists('educator_kyc_submissions');
        Schema::dropIfExists('creator_bachs_accounts');
        Schema::dropIfExists('wallet_ledger_entries');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('payments');
    }
};
