<?php

use App\Models\Course;
use App\Models\Creators;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCell;
use App\Models\Module;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

function phaseFSetup(): array
{
    Storage::fake('local');

    $creatorUser = User::factory()->create(['role' => 'creator', 'email_verified_at' => now()]);
    $creator = Creators::create([
        'user_id' => $creatorUser->id,
        'name' => 'Phase F Educator',
        'email' => $creatorUser->email,
        'meta' => ['country' => 'NG'],
    ]);
    $course = Course::create([
        'creator_id' => $creator->id,
        'name' => 'Private Files Course',
        'slug' => 'private-files-course',
        'description' => 'Test',
        'price' => 5000,
        'price_ngn' => 5000,
        'published' => true,
        'moderation_status' => Course::STATUS_PUBLISHED,
    ]);
    $module = Module::create([
        'course_id' => $course->id, 'title' => 'M1', 'slug' => 'm1', 'order' => 1, 'published' => true,
    ]);
    $lesson = Lesson::create([
        'module_id' => $module->id, 'title' => 'L1', 'slug' => 'l1', 'content_type' => 'text', 'order' => 1, 'published' => true,
    ]);
    $path = 'lesson-cells/secret-guide.pdf';
    Storage::disk('local')->put($path, 'PRIVATE_PDF_CONTENT');

    $cell = LessonCell::create([
        'lesson_id' => $lesson->id,
        'type' => LessonCell::TYPE_FILE,
        'sort_order' => 1,
        'content' => [
            'disk' => 'local',
            'path' => $path,
            'url' => null,
            'original_name' => 'secret-guide.pdf',
            'display_name' => 'Secret Guide',
            'size' => 19,
        ],
    ]);

    $course->refresh()->forceFill([
        'published' => true,
        'moderation_status' => Course::STATUS_PUBLISHED,
        'approved_at' => now(),
        'content_hash' => $course->computeContentHash(),
    ])->saveQuietly();

    $buyer = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);

    return compact('course', 'module', 'lesson', 'cell', 'buyer', 'creatorUser');
}

it('requires authentication and active enrollment to download private lesson files', function () {
    ['course' => $course, 'lesson' => $lesson, 'cell' => $cell, 'buyer' => $buyer] = phaseFSetup();

    $url = route('learn.cell.download', [$course->slug, $lesson->slug, $cell->id]);

    // Guest redirected to login
    $this->get($url)->assertRedirect(route('login'));

    // Public free preview still withholds the download completely for guests
    $this->get(route('course.preview', [$course->slug, $lesson->slug]))
        ->assertOk()
        ->assertDontSee($url, false)
        ->assertDontSee('Secret Guide')
        ->assertSee('Included with the full course');

    // Unenrolled user forbidden
    $this->actingAs($buyer)->get($url)->assertForbidden();

    // Enrolled user can download with nosniff + no-store
    Enrollment::create([
        'user_id' => $buyer->id,
        'course_id' => $course->id,
        'purchased_at' => now(),
        'price_paid' => 5000,
        'active' => true,
    ]);

    $this->actingAs($buyer)
        ->get($url)
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    // Lesson player renders the authorized download route, not a public /storage URL
    $this->actingAs($buyer)
        ->get(route('learn.lesson', [$course->slug, $lesson->slug]))
        ->assertOk()
        ->assertSee($url, false);
});

it('blocks cross-course cell swaps with 404', function () {
    ['course' => $course, 'lesson' => $lesson, 'buyer' => $buyer] = phaseFSetup();

    Enrollment::create([
        'user_id' => $buyer->id,
        'course_id' => $course->id,
        'purchased_at' => now(),
        'price_paid' => 5000,
        'active' => true,
    ]);

    $otherCreatorUser = User::factory()->create(['role' => 'creator']);
    $otherCreator = Creators::create(['user_id' => $otherCreatorUser->id, 'name' => 'Other', 'email' => $otherCreatorUser->email]);
    $otherCourse = Course::create([
        'creator_id' => $otherCreator->id, 'name' => 'Other', 'slug' => 'other-f', 'description' => 'Other',
        'price' => 1000, 'published' => true, 'moderation_status' => Course::STATUS_PUBLISHED,
    ]);
    $otherModule = Module::create(['course_id' => $otherCourse->id, 'title' => 'OM', 'slug' => 'om-f', 'order' => 1, 'published' => true]);
    $otherLesson = Lesson::create(['module_id' => $otherModule->id, 'title' => 'OL', 'slug' => 'ol-f', 'content_type' => 'text', 'order' => 1, 'published' => true]);
    $otherCell = LessonCell::create([
        'lesson_id' => $otherLesson->id, 'type' => LessonCell::TYPE_FILE, 'sort_order' => 1,
        'content' => ['disk' => 'local', 'path' => 'lesson-cells/other.pdf', 'original_name' => 'other.pdf'],
    ]);

    $this->actingAs($buyer)
        ->get(route('learn.cell.download', [$course->slug, $lesson->slug, $otherCell->id]))
        ->assertNotFound();
});
