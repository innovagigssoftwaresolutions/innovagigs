<?php

use App\Livewire\Learn\LessonPlayer;
use App\Models\Course;
use App\Models\Creators;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use Livewire\Livewire;

function makeCourseWithLesson(string $slug): array
{
    $owner = User::factory()->create(['role' => 'creator']);
    $creator = Creators::create([
        'user_id' => $owner->id, 'name' => 'Owner', 'email' => $owner->email,
    ]);
    $course = Course::create([
        'creator_id' => $creator->id, 'name' => 'Paid Course', 'slug' => $slug,
        'published' => true, 'price' => 99.99,
    ]);
    $module = Module::create([
        'course_id' => $course->id, 'title' => 'M1', 'slug' => $slug.'-m1',
        'order' => 1, 'published' => true,
    ]);
    $lesson = Lesson::create([
        'module_id' => $module->id, 'title' => 'L1', 'slug' => $slug.'-l1',
        'content_type' => 'text', 'order' => 1, 'published' => true,
    ]);

    return [$course, $lesson];
}

test('unenrolled learner cannot open paid lesson (403)', function () {
    [$course, $lesson] = makeCourseWithLesson('authz-paid');
    $learner = User::factory()->create(['role' => 'user']);

    $this->actingAs($learner)
        ->get(route('learn.lesson', [$course->slug, $lesson->slug]))
        ->assertForbidden();
});

test('enrolled learner can open paid lesson (200)', function () {
    [$course, $lesson] = makeCourseWithLesson('authz-enrolled');
    $learner = User::factory()->create(['role' => 'user']);
    Enrollment::create([
        'user_id' => $learner->id, 'course_id' => $course->id,
        'price_paid' => 99.99, 'purchased_at' => now(), 'active' => true,
    ]);

    $this->actingAs($learner)
        ->get(route('learn.lesson', [$course->slug, $lesson->slug]))
        ->assertOk();
});

test('enrolled learner cannot open an unpublished lesson directly', function () {
    [$course, $lesson] = makeCourseWithLesson('authz-unpublished');
    $lesson->update(['published' => false]);
    $learner = User::factory()->create(['role' => 'user']);
    Enrollment::create([
        'user_id' => $learner->id, 'course_id' => $course->id,
        'price_paid' => 99.99, 'purchased_at' => now(), 'active' => true,
    ]);

    $this->actingAs($learner)
        ->get(route('learn.lesson', [$course->slug, $lesson->slug]))
        ->assertNotFound();
});

test('enrolled learner cannot open another course lesson via slug swap (404)', function () {
    [$courseA] = makeCourseWithLesson('authz-a');
    [, $lessonB] = makeCourseWithLesson('authz-b');
    $learner = User::factory()->create(['role' => 'user']);
    Enrollment::create([
        'user_id' => $learner->id, 'course_id' => $courseA->id,
        'price_paid' => 99.99, 'purchased_at' => now(), 'active' => true,
    ]);

    // Enrolled in A, requesting B's lesson under A's URL → not found.
    $this->actingAs($learner)
        ->get(route('learn.lesson', [$courseA->slug, $lessonB->slug]))
        ->assertNotFound();
});

test('markCompleted only affects the authenticated user', function () {
    [$course, $lesson] = makeCourseWithLesson('authz-progress');
    $learner = User::factory()->create(['role' => 'user']);
    $other = User::factory()->create(['role' => 'user']);
    Enrollment::create([
        'user_id' => $learner->id, 'course_id' => $course->id,
        'price_paid' => 99.99, 'purchased_at' => now(), 'active' => true,
    ]);

    Livewire::actingAs($learner)
        ->test(LessonPlayer::class, ['course' => $course, 'lesson' => $lesson])
        ->call('markCompleted')
        ->assertOk();

    expect(\App\Models\LessonProgress::where('user_id', $learner->id)->where('completed', true)->exists())->toBeTrue();
    expect(\App\Models\LessonProgress::where('user_id', $other->id)->exists())->toBeFalse();
});

test('creator cannot update another creator course via policy', function () {
    [$course] = makeCourseWithLesson('authz-owner');
    $intruder = User::factory()->create(['role' => 'user']);
    Creators::create(['user_id' => $intruder->id, 'name' => 'Intruder', 'email' => $intruder->email]);

    expect($intruder->can('update', $course))->toBeFalse();
    expect($intruder->can('learn-course', $course))->toBeFalse();
});
