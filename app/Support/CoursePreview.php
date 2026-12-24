<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonCell;
use Illuminate\Support\Collection;

/**
 * Single source of truth for buyer "free preview" lessons.
 *
 * INVARIANTS
 * - Only the first FREE_LESSONS published lessons inside published modules
 *   of a publicly visible course are previewable. Order is deterministic:
 *   module order, module id, lesson order, lesson id.
 * - Previews never unlock downloadable material. File cells, legacy
 *   attachments and legacy file blocks are stored on the public disk with
 *   permanent URLs, so they are withheld entirely (never rendered).
 * - Quizzes are never rendered in a preview (no questions, answers or
 *   correct-answer flags reach the browser).
 * - Paid access is still decided only by Entitlement::canLearn().
 */
class CoursePreview
{
    public const MIN_FREE_LESSONS = 0;
    public const MAX_FREE_LESSONS = 3;
    public const DEFAULT_FREE_LESSONS = 3;
    public const FREE_LESSONS = 3;
    public const ALLOWED_COUNTS = [0, 1, 2, 3];

    /** Cell types that are safe to render to anonymous visitors. */
    public const SAFE_CELL_TYPES = [
        LessonCell::TYPE_HEADING,
        LessonCell::TYPE_TEXT,
        LessonCell::TYPE_VIDEO,
        LessonCell::TYPE_AUDIO,
        LessonCell::TYPE_IMAGE,
        LessonCell::TYPE_CODE,
        LessonCell::TYPE_CALLOUT,
        LessonCell::TYPE_SEPARATOR,
        LessonCell::TYPE_LINK,
    ];

    /** Legacy (pre-cell) lesson content blocks that are safe to render. */
    public const SAFE_LEGACY_BLOCKS = ['text', 'code', 'list', 'note'];

    /**
     * The previewable lessons of a course (id, module_id, slug, title only).
     * Returns an empty collection for courses that are not publicly visible.
     */
    public static function previewLessons(Course $course): Collection
    {
        if (! $course->isVisible()) {
            return collect();
        }

        $limit = $course->freePreviewLessonsCount();
        if ($limit <= 0) {
            return collect();
        }

        return Lesson::query()
            ->select('lessons.id', 'lessons.module_id', 'lessons.slug', 'lessons.title')
            ->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->where('modules.course_id', $course->id)
            ->where('modules.published', true)
            ->where('lessons.published', true)
            ->orderBy('modules.order')
            ->orderBy('modules.id')
            ->orderBy('lessons.order')
            ->orderBy('lessons.id')
            ->limit($limit)
            ->get();
    }

    /** @return array<int, int> */
    public static function previewLessonIds(Course $course): array
    {
        return self::previewLessons($course)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public static function isPreviewable(Course $course, Lesson $lesson): bool
    {
        if (! $course->isVisible()) {
            return false;
        }

        $module = $lesson->module;
        if (! $module || (int) $module->course_id !== (int) $course->id) {
            return false;
        }

        if (! $lesson->published || ! $module->published) {
            return false;
        }

        return in_array((int) $lesson->id, self::previewLessonIds($course), true);
    }

    /** Cells that may be shown in a preview, in their stored order. */
    public static function safeCells(Lesson $lesson): Collection
    {
        return $lesson->cells
            ->filter(fn (LessonCell $cell) => in_array($cell->type, self::SAFE_CELL_TYPES, true))
            ->filter(fn (LessonCell $cell) => $cell->type !== LessonCell::TYPE_TEXT
                || trim(strip_tags($cell->content['html'] ?? '')) !== '')
            ->values();
    }

    /** Legacy content blocks that may be shown in a preview. */
    public static function safeLegacyBlocks(Lesson $lesson): array
    {
        $content = $lesson->content;
        if (is_string($content)) {
            $content = json_decode($content, true);
        }
        if (! is_array($content)) {
            return [];
        }

        return array_values(array_filter($content, fn ($block) => is_array($block)
            && in_array($block['type'] ?? null, self::SAFE_LEGACY_BLOCKS, true)
            && array_key_exists('data', $block)));
    }

    /** Whether this lesson has downloadable material that the preview withholds. */
    public static function hasWithheldDownloads(Lesson $lesson): bool
    {
        if ($lesson->cells->contains(fn (LessonCell $cell) => $cell->type === LessonCell::TYPE_FILE)) {
            return true;
        }

        if (! empty($lesson->attachments)) {
            return true;
        }

        $content = is_string($lesson->content) ? json_decode($lesson->content, true) : $lesson->content;

        return is_array($content)
            && collect($content)->contains(fn ($block) => is_array($block) && ($block['type'] ?? null) === 'file');
    }

    /** Whether this lesson has a quiz that the preview withholds. */
    public static function hasWithheldQuiz(Lesson $lesson): bool
    {
        return $lesson->cells->contains(fn (LessonCell $cell) => $cell->type === LessonCell::TYPE_QUIZ)
            || $lesson->quizzes()->exists();
    }
}
