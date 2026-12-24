<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Support\CoursePreview;
use App\Support\Entitlement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Public, read-only free-preview player.
 *
 * Deliberately a plain controller (no Livewire state): there is nothing a
 * client can hydrate or tamper with, and no progress/quiz writes happen.
 * Paid lessons are refused server-side here, independent of the UI.
 */
class CoursePreviewController extends Controller
{
    public function show(Request $request, string $slug, string $lessonSlug)
    {
        $course = Course::visible()
            ->where('slug', $slug)
            ->with('creator:id,name,avatar,meta')
            ->firstOrFail();

        $lesson = Lesson::query()
            ->where('slug', $lessonSlug)
            ->whereHas('module', fn ($q) => $q->where('course_id', $course->id))
            ->with(['module', 'cells'])
            ->firstOrFail();

        $user = $request->user();

        // Learners who already have full access use the normal player.
        if ($user && Entitlement::canLearn($user, $course)
            && $lesson->published && $lesson->module?->published) {
            return redirect()->route('learn.lesson', [$course->slug, $lesson->slug]);
        }

        if (! Gate::forUser($user)->allows('previewLesson', [$course, $lesson])) {
            return redirect()
                ->route('course.show', $course->slug)
                ->with('preview_locked', 'That lesson unlocks after you buy the course. The lessons marked FREE PREVIEW are open to everyone.');
        }

        $previewLessons = CoursePreview::previewLessons($course)->values();
        $index = $previewLessons->search(fn ($l) => (int) $l->id === (int) $lesson->id);

        $modules = $course->modules()
            ->where('published', true)
            ->select('id', 'course_id', 'title', 'order')
            ->orderBy('order')->orderBy('id')
            ->with(['lessons' => fn ($q) => $q->select('id', 'module_id', 'title', 'slug', 'order')
                ->where('published', true)->orderBy('order')->orderBy('id')])
            ->get();

        return response()
            ->view('marketplace.lesson-preview', [
                'course' => $course,
                'lesson' => $lesson,
                'cells' => CoursePreview::safeCells($lesson),
                'legacyBlocks' => CoursePreview::safeLegacyBlocks($lesson),
                'withheldDownloads' => CoursePreview::hasWithheldDownloads($lesson),
                'withheldQuiz' => CoursePreview::hasWithheldQuiz($lesson),
                'modules' => $modules,
                'previewLessonIds' => $previewLessons->pluck('id')->map(fn ($id) => (int) $id)->all(),
                'previewPosition' => $index === false ? 1 : $index + 1,
                'previewCount' => $previewLessons->count(),
                'previousPreview' => $index !== false && $index > 0 ? $previewLessons[$index - 1] : null,
                'nextPreview' => $index !== false ? ($previewLessons[$index + 1] ?? null) : null,
                'totalLessons' => $modules->sum(fn ($m) => $m->lessons->count()),
                'enrolled' => false,
                'resumeSlug' => null,
            ])
            ->header('Cache-Control', 'private, no-store');
    }
}
