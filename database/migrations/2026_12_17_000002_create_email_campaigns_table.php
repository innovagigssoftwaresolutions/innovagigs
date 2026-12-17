<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'marketing_unsubscribed_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('marketing_unsubscribed_at')->nullable()->after('email_verified_at');
            });
        }

        if (! Schema::hasTable('email_campaigns')) {
            Schema::create('email_campaigns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->string('name');
                $table->string('subject');
                $table->string('heading');
                $table->text('message');
                $table->string('button_text')->nullable();
                $table->text('button_url')->nullable();
                $table->string('audience', 30);
                $table->string('status', 20)->default('draft');
                $table->unsignedInteger('recipient_count')->default(0);
                $table->unsignedInteger('sent_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'created_at']);
            });
        }

        if (! Schema::hasTable('email_campaign_recipients')) {
            Schema::create('email_campaign_recipients', function (Blueprint $table) {
                $table->id();
                $table->foreignId('email_campaign_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('email');
                $table->string('name');
                $table->string('status', 20)->default('pending');
                $table->text('error')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();
                $table->unique(['email_campaign_id', 'user_id']);
                $table->index(['email_campaign_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaign_recipients');
        Schema::dropIfExists('email_campaigns');
        if (Schema::hasColumn('users', 'marketing_unsubscribed_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('marketing_unsubscribed_at');
            });
        }
    }
};
