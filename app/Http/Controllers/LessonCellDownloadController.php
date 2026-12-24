<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonCell;
use App\Support\Entitlement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Authorized download stream for paid lesson file cells stored on the private disk.
 */
class LessonCellDownloadController extends Controller
{
    public function show(Request $request, Course $course, Lesson $lesson, LessonCell $cell)
    {
        $user = $request->user();
        abort_unless($user && Entitlement::canLearn($user, $course), 403);

        abort_unless(
            $lesson->module
                && (int) $lesson->module->course_id === (int) $course->id
                && (int) $cell->lesson_id === (int) $lesson->id
                && $cell->type === LessonCell::TYPE_FILE,
            404
        );

        $isOwnerOrAdmin = $user->isAdmin() || Entitlement::isCourseOwner($user, $course);
        if (! $isOwnerOrAdmin && (! $lesson->published || ! $lesson->module->published)) {
            abort(404);
        }

        $disk = $cell->content['disk'] ?? 'local';
        $path = $cell->content['path'] ?? null;

        abort_if(! $path || ! Storage::disk($disk)->exists($path), 404);

        $downloadName = $cell->content['original_name'] ?? $cell->content['display_name'] ?? $cell->content['name'] ?? basename($path);

        return Storage::disk($disk)->download($path, $downloadName, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
