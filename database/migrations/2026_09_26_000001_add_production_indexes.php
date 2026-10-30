<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Production query-pattern indexes.
 *
 * Every index below corresponds to an actual query in the codebase:
 * - courses(published, suspended_at): scopeVisible() used on home, browse,
 *   course page, buy, header nav (routes/home.php, Browse, CoursePage).
 * - courses(creator_id, published): creator dashboards + whereHas filters.
 * - modules(course_id, order): LessonPlayer::loadStructure + CourseBuilder.
 * - lessons(module_id, order): sidebar/prev-next ordering.
 * - enrollments(course_id, active), (user_id, active): dashboards, checkout,
 *   LessonPlayer::authorizeAccess, progress updates.
 * - lesson_progress(user_id, completed), (lesson_id): sidebar completion flags.
 * - user_progress(user_id, course_id, type, status): markCompleted aggregates.
 * - course_reviews(course_id, hidden_at): withAvg/withCount + CoursePage.
 * - educator_applications(status): admin counts + pending dedupe.
 * - users(role, suspended_at): admin dashboard + suspension middleware.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->index(['published', 'suspended_at'], 'courses_visibility_idx');
            $table->index(['creator_id', 'published'], 'courses_creator_published_idx');
            $table->index('created_at', 'courses_created_at_idx');
        });

        Schema::table('modules', function (Blueprint $table) {
            $table->index(['course_id', 'order'], 'modules_course_order_idx');
            $table->index(['course_id', 'published'], 'modules_course_published_idx');
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->index(['module_id', 'order'], 'lessons_module_order_idx');
            $table->index(['module_id', 'published'], 'lessons_module_published_idx');
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->index(['course_id', 'active'], 'enrollments_course_active_idx');
            $table->index(['user_id', 'active'], 'enrollments_user_active_idx');
            $table->index('created_at', 'enrollments_created_at_idx');
        });

        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->index(['user_id', 'completed'], 'lesson_progress_user_completed_idx');
            $table->index('lesson_id', 'lesson_progress_lesson_idx');
        });

        Schema::table('user_progress', function (Blueprint $table) {
            $table->index(['user_id', 'course_id', 'type', 'status'], 'user_progress_lookup_idx');
            $table->index(['course_id', 'type', 'status'], 'user_progress_course_idx');
        });

        Schema::table('course_reviews', function (Blueprint $table) {
            $table->index(['course_id', 'hidden_at'], 'course_reviews_course_visible_idx');
            $table->index(['hidden_at', 'rating'], 'course_reviews_visible_rating_idx');
        });

        Schema::table('educator_applications', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'educator_apps_status_created_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index(['role', 'suspended_at'], 'users_role_suspended_idx');
        });

        Schema::table('creators', function (Blueprint $table) {
            $table->index('user_id', 'creators_user_id_idx');
        });
    }

    public function down(): void
    {
        Schema::table('creators', function (Blueprint $table) {
            $table->dropIndex('creators_user_id_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_suspended_idx');
        });

        Schema::table('educator_applications', function (Blueprint $table) {
            $table->dropIndex('educator_apps_status_created_idx');
        });

        Schema::table('course_reviews', function (Blueprint $table) {
            $table->dropIndex('course_reviews_course_visible_idx');
            $table->dropIndex('course_reviews_visible_rating_idx');
        });

        Schema::table('user_progress', function (Blueprint $table) {
            $table->dropIndex('user_progress_lookup_idx');
            $table->dropIndex('user_progress_course_idx');
        });

        Schema::table('lesson_progress', function (Blueprint $table) {
            $table->dropIndex('lesson_progress_user_completed_idx');
            $table->dropIndex('lesson_progress_lesson_idx');
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropIndex('enrollments_course_active_idx');
            $table->dropIndex('enrollments_user_active_idx');
            $table->dropIndex('enrollments_created_at_idx');
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->dropIndex('lessons_module_order_idx');
            $table->dropIndex('lessons_module_published_idx');
        });

        Schema::table('modules', function (Blueprint $table) {
            $table->dropIndex('modules_course_order_idx');
            $table->dropIndex('modules_course_published_idx');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex('courses_visibility_idx');
            $table->dropIndex('courses_creator_published_idx');
            $table->dropIndex('courses_created_at_idx');
        });
    }
};
