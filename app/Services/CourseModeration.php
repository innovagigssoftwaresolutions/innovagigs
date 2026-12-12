<?php

namespace App\Services;

use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The single authority for course moderation state.
 *
 * Creators can only submit. Only administrators can approve, reject or
 * request changes. The public `published` flag is never set by a creator:
 * it is derived from an administrator decision, so unreviewed material can
 * never silently become public.
 */
class CourseModeration
{
    /**
     * Creator submits a draft (or a revised course) for review.
     */
    public function submit(Course $course, User $actor, ?string $checklistError = null): Course
    {
        $course = $course->fresh();

        $this->assertCanManage($course, $actor);

        if ($course->isSuspended()) {
            throw ValidationException::withMessages([
                'course' => 'This course is suspended. Contact support before resubmitting it.',
            ]);
        }

        if ($course->moderation_status === Course::STATUS_PENDING_REVIEW) {
            throw ValidationException::withMessages([
                'course' => 'This course is already waiting for review.',
            ]);
        }

        if ($course->moderation_status === Course::STATUS_PUBLISHED && $course->published) {
            throw ValidationException::withMessages([
                'course' => 'This course is already published. Make your changes, then submit them for review.',
            ]);
        }

        if ($checklistError !== null) {
            throw ValidationException::withMessages(['course' => $checklistError]);
        }

        $resubmission = in_array($course->moderation_status, [
            Course::STATUS_CHANGES_REQUESTED,
            Course::STATUS_REJECTED,
            Course::STATUS_UNPUBLISHED_CHANGES,
        ], true);

        DB::transaction(function () use ($course) {
            $course->forceFill([
                // Never public until an administrator approves it again.
                'published' => false,
                'moderation_status' => Course::STATUS_PENDING_REVIEW,
                'submitted_at' => now(),
                'reviewed_at' => null,
                'reviewed_by' => null,
                // Previous decision feedback stays visible to the creator
                // until the new review replaces it.
            ])->save();
        });

        $course->refresh();

        CresciasNotifier::courseSubmitted($course, $resubmission);

        if ($resubmission) {
            CresciasNotifier::courseResubmittedToAdmin($course);
        } else {
            CresciasNotifier::courseSubmittedToAdmin($course);
        }

        return $course;
    }

    /**
     * Administrator approves and publishes the reviewed content.
     */
    public function approve(Course $course, User $admin): Course
    {
        $this->assertAdmin($admin);
        $this->assertNotSelfReview($course, $admin);

        $course = $course->fresh();

        if ($course->moderation_status === Course::STATUS_PUBLISHED && $course->published) {
            // Already live and approved — do not send a duplicate email.
            return $course;
        }

        if ($course->isSuspended()) {
            throw ValidationException::withMessages([
                'course' => 'Restore the course before approving it.',
            ]);
        }

        DB::transaction(function () use ($course, $admin) {
            $course->forceFill([
                'published' => true,
                'moderation_status' => Course::STATUS_PUBLISHED,
                'approved_at' => now(),
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
                'moderation_note' => null,
                'rejection_reason' => null,
                // Snapshot exactly the content that was reviewed.
                'content_hash' => $course->computeContentHash(),
            ])->save();
        });

        $course->refresh();
        CresciasNotifier::courseApproved($course);

        return $course;
    }

    /**
     * Administrator rejects the submission. The creator may revise and
     * resubmit later; nothing is deleted.
     */
    public function reject(Course $course, User $admin, string $reason): Course
    {
        $this->assertAdmin($admin);
        $this->assertNotSelfReview($course, $admin);

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'decisionReason' => 'A rejection reason is required so the creator knows what to fix.',
            ]);
        }

        $course = $course->fresh();

        DB::transaction(function () use ($course, $admin, $reason) {
            $course->forceFill([
                'published' => false,
                'moderation_status' => Course::STATUS_REJECTED,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
                'rejection_reason' => $reason,
                'moderation_note' => $reason,
            ])->save();
        });

        $course->refresh();
        CresciasNotifier::courseRejected($course, $reason);

        return $course;
    }

    /**
     * Administrator asks for changes without a final rejection.
     */
    public function requestChanges(Course $course, User $admin, string $feedback): Course
    {
        $this->assertAdmin($admin);
        $this->assertNotSelfReview($course, $admin);

        $feedback = trim($feedback);

        if ($feedback === '') {
            throw ValidationException::withMessages([
                'decisionReason' => 'Feedback is required so the creator knows what to improve.',
            ]);
        }

        $course = $course->fresh();

        DB::transaction(function () use ($course, $admin, $feedback) {
            $course->forceFill([
                'published' => false,
                'moderation_status' => Course::STATUS_CHANGES_REQUESTED,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
                'moderation_note' => $feedback,
                'rejection_reason' => null,
            ])->save();
        });

        $course->refresh();
        CresciasNotifier::courseChangesRequested($course, $feedback);

        return $course;
    }

    /**
     * Called after any creator content write (course, module, lesson, cell).
     *
     * - A live course whose approved content changed is withdrawn from public
     *   discovery until an administrator reviews the new version.
     * - A submission edited while pending is cancelled, so an administrator
     *   never approves stale content.
     * - Drafts and requested-changes courses simply keep their state.
     */
    public static function syncContentState(Course $course): void
    {
        $course = $course->fresh();

        if (! $course) {
            return;
        }

        if ($course->moderation_status === Course::STATUS_PENDING_REVIEW) {
            $course->forceFill([
                'moderation_status' => Course::STATUS_DRAFT,
                'submitted_at' => null,
            ])->save();

            return;
        }

        if ($course->moderation_status !== Course::STATUS_PUBLISHED || ! $course->published) {
            return;
        }

        $approvedHash = $course->content_hash;

        // A published course whose baseline is missing (for example a legacy
        // row upgraded through the SQL script) is treated conservatively: the
        // first content write withdraws it until a reviewer approves it and
        // records a fresh baseline hash.
        if ($approvedHash !== null && hash_equals((string) $approvedHash, $course->computeContentHash())) {
            return;
        }

        $course->forceFill([
            'published' => false,
            'moderation_status' => Course::STATUS_UNPUBLISHED_CHANGES,
        ])->save();
    }

    protected function assertCanManage(Course $course, User $actor): void
    {
        if ($actor->isAdmin()) {
            return;
        }

        if (! \App\Support\Entitlement::isCourseOwner($actor, $course)) {
            abort(403, 'You can only submit your own courses.');
        }
    }

    protected function assertAdmin(User $admin): void
    {
        if (! $admin->isAdmin()) {
            abort(403, 'Only administrators can moderate courses.');
        }
    }

    /**
     * A creator-linked administrator must never approve their own course.
     */
    protected function assertNotSelfReview(Course $course, User $admin): void
    {
        $creator = $course->creator;

        if (! $creator) {
            return;
        }

        $linkedUserId = $creator->user_id;
        $creatorEmail = strtolower((string) ($creator->email ?: $creator->user?->email));

        if ((int) $linkedUserId === (int) $admin->id
            || ($creatorEmail !== '' && $creatorEmail === strtolower((string) $admin->email))) {
            throw ValidationException::withMessages([
                'decisionReason' => 'You cannot review a course linked to your own account.',
            ]);
        }
    }
}
