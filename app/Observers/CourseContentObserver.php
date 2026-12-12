<?php

namespace App\Observers;

use App\Models\Lesson;
use App\Models\LessonCell;
use App\Models\Module;
use App\Services\CourseModeration;

/**
 * Detects substantive creator edits anywhere in a curriculum tree.
 *
 * A published course that changes must go back through moderation before it
 * becomes public again. Resolving the course here keeps the rule central, so
 * future editing surfaces cannot forget to enforce it.
 */
class CourseContentObserver
{
    public function saved($model): void
    {
        $this->sync($model);
    }

    public function deleted($model): void
    {
        $this->sync($model);
    }

    protected function sync($model): void
    {
        $course = match (true) {
            $model instanceof Module => $model->course,
            $model instanceof Lesson => $model->module?->course,
            $model instanceof LessonCell => $model->lesson?->module?->course,
            default => null,
        };

        if ($course) {
            CourseModeration::syncContentState($course);
        }
    }
}
