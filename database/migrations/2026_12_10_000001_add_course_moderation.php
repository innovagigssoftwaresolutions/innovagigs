<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the course moderation workflow without touching existing course
     * content, enrolments, purchases or creator records.
     *
     * `published` remains the public visibility flag (kept for backward
     * compatibility). `moderation_status` records the review state.
     * Existing published courses are marked published; drafts stay drafts.
     */
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'moderation_status')) {
                $table->string('moderation_status', 32)->default('draft')->after('published');
            }
            if (! Schema::hasColumn('courses', 'submitted_at')) {
                $table->timestamp('submitted_at')->nullable()->after('moderation_status');
            }
            if (! Schema::hasColumn('courses', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('submitted_at');
            }
            if (! Schema::hasColumn('courses', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('approved_at');
            }
            if (! Schema::hasColumn('courses', 'reviewed_by')) {
                $table->unsignedBigInteger('reviewed_by')->nullable()->after('reviewed_at');
            }
            if (! Schema::hasColumn('courses', 'moderation_note')) {
                $table->text('moderation_note')->nullable()->after('reviewed_by');
            }
            if (! Schema::hasColumn('courses', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('moderation_note');
            }
            if (! Schema::hasColumn('courses', 'content_hash')) {
                $table->string('content_hash', 64)->nullable()->after('rejection_reason');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('email_verified_at');
            }
            if (! Schema::hasColumn('users', 'last_login_ip')) {
                $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            }
        });

        // Backfill existing rows safely. This never changes visibility:
        // published=1 already means publicly accessible. The backfill is
        // written in PHP (not MySQL functions) so the same migration runs on
        // MySQL in production and SQLite in the test suite.
        $now = now();

        DB::table('courses')->orderBy('id')->chunkById(100, function ($courses) use ($now) {
            foreach ($courses as $row) {
                // The freshly added column defaults to "draft" for every
                // existing row. Only rows that were never moderated are
                // touched, so a partially upgraded install keeps its state.
                if (! in_array($row->moderation_status, [null, '', 'draft'], true)) {
                    continue;
                }

                if ((bool) $row->published) {
                    DB::table('courses')->where('id', $row->id)->update([
                        'moderation_status' => 'published',
                        'approved_at' => $row->approved_at ?? $row->updated_at ?? $row->created_at ?? $now,
                    ]);
                } else {
                    DB::table('courses')->where('id', $row->id)->update([
                        'moderation_status' => 'draft',
                    ]);
                }
            }
        });

        // Record the approved content baseline so later creator edits can be
        // detected. Wrapped defensively: a hash backfill must never block the
        // schema upgrade.
        try {
            \App\Models\Course::query()
                ->where('moderation_status', \App\Models\Course::STATUS_PUBLISHED)
                ->whereNull('content_hash')
                ->each(function (\App\Models\Course $course) {
                    $course->forceFill(['content_hash' => $course->computeContentHash()])->saveQuietly();
                });
        } catch (\Throwable $e) {
            report($e);
        }

        // Fast moderation queue queries.
        try {
            Schema::table('courses', function (Blueprint $table) {
                $table->index('moderation_status', 'courses_moderation_status_index');
            });
        } catch (\Throwable) {
            // Index already exists (safe for repeated upgrades).
        }
    }

    public function down(): void
    {
        try {
            Schema::table('courses', function (Blueprint $table) {
                $table->dropIndex('courses_moderation_status_index');
            });
        } catch (\Throwable) {
            // Ignore missing index.
        }

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn([
                'moderation_status', 'submitted_at', 'approved_at', 'reviewed_at',
                'reviewed_by', 'moderation_note', 'rejection_reason', 'content_hash',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['last_login_at', 'last_login_ip']);
        });
    }
};
