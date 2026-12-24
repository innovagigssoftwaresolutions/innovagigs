<?php

use App\Models\Answer;
use App\Models\Course;
use App\Models\Creators;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCell;
use App\Models\LessonProgress;
use App\Models\Module;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use App\Support\CoursePreview;

function makePreviewCourse(): array
{
    $creatorUser = User::factory()->create(['role' => 'creator', 'email_verified_at' => now()]);
    $creator = Creators::create([
        'user_id' => $creatorUser->id,
        'name' => 'Preview Educator',
        'email' => $creatorUser->email,
        'meta' => ['country' => 'NG'],
    ]);

    $course = Course::create([
        'creator_id' => $creator->id,
        'name' => 'Preview Mastery Course',
        'slug' => 'preview-mastery-course',
        'description' => 'Learn by trying the first three lessons.',
        'price' => 10000,
        'price_ngn' => 10000,
        'price_usd' => 10,
        'published' => true,
        'moderation_status' => Course::STATUS_PUBLISHED,
    ]);

    $m1 = Module::create([
        'course_id' => $course->id, 'title' => 'Module One', 'slug' => 'module-one', 'order' => 1, 'published' => true,
    ]);
    $mUnpub = Module::create([
        'course_id' => $course->id, 'title' => 'Hidden Module', 'slug' => 'hidden-module', 'order' => 2, 'published' => false,
    ]);
    $m2 = Module::create([
        'course_id' => $course->id, 'title' => 'Module Two', 'slug' => 'module-two', 'order' => 3, 'published' => true,
    ]);

    $l1 = Lesson::create(['module_id' => $m1->id, 'title' => 'Lesson 1', 'slug' => 'lesson-1', 'content_type' => 'text', 'order' => 1, 'published' => true]);
    $lUnpub = Lesson::create(['module_id' => $m1->id, 'title' => 'Draft Lesson', 'slug' => 'draft-lesson', 'content_type' => 'text', 'order' => 2, 'published' => false]);
    $l2 = Lesson::create(['module_id' => $m1->id, 'title' => 'Lesson 2', 'slug' => 'lesson-2', 'content_type' => 'text', 'order' => 3, 'published' => true]);
    $lInUnpubMod = Lesson::create(['module_id' => $mUnpub->id, 'title' => 'Hidden Lesson', 'slug' => 'hidden-lesson', 'content_type' => 'text', 'order' => 1, 'published' => true]);
    $l3 = Lesson::create(['module_id' => $m2->id, 'title' => 'Lesson 3', 'slug' => 'lesson-3', 'content_type' => 'text', 'order' => 1, 'published' => true]);
    $l4 = Lesson::create(['module_id' => $m2->id, 'title' => 'Lesson 4 Paid', 'slug' => 'lesson-4-paid', 'content_type' => 'text', 'order' => 2, 'published' => true]);

    LessonCell::create(['lesson_id' => $l1->id, 'type' => LessonCell::TYPE_TEXT, 'sort_order' => 1, 'content' => ['html' => '<p>Public preview text</p>']]);
    LessonCell::create(['lesson_id' => $l1->id, 'type' => LessonCell::TYPE_FILE, 'sort_order' => 2, 'content' => ['url' => 'https://example.test/secret-worksheet.pdf', 'display_name' => 'Secret Worksheet']]);

    $quiz = Quiz::create(['lesson_id' => $l1->id, 'title' => 'Secret Quiz', 'passing_score' => 70]);
    $l1->quizzes()->attach($quiz->id);
    $q = Question::create(['quiz_id' => $quiz->id, 'text' => 'What is the secret answer?', 'type' => 'mcq', 'points' => 1, 'order' => 1]);
    Answer::create(['question_id' => $q->id, 'text' => 'SUPER_SECRET_ANSWER', 'is_correct' => true, 'order' => 1]);
    Answer::create(['question_id' => $q->id, 'text' => 'WRONG_ANSWER', 'is_correct' => false, 'order' => 2]);
    LessonCell::create(['lesson_id' => $l1->id, 'type' => LessonCell::TYPE_QUIZ, 'sort_order' => 3, 'content' => ['quiz_id' => $quiz->id]]);

    $l1->update([
        'attachments' => [['type' => 'links', 'items' => [['title' => 'SECRET_ATTACHMENT', 'url' => 'https://example.test/secret-attach']]]],
    ]);

    LessonCell::create(['lesson_id' => $l2->id, 'type' => LessonCell::TYPE_TEXT, 'sort_order' => 1, 'content' => ['html' => '<p>Second preview text</p>']]);
    LessonCell::create(['lesson_id' => $l3->id, 'type' => LessonCell::TYPE_TEXT, 'sort_order' => 1, 'content' => ['html' => '<p>Third preview text</p>']]);
    LessonCell::create(['lesson_id' => $l4->id, 'type' => LessonCell::TYPE_TEXT, 'sort_order' => 1, 'content' => ['html' => '<p>PAID_ONLY_CONTENT</p>']]);

    // Approve/publish after content is created so moderation observer keeps it visible.
    $course->refresh()->forceFill([
        'published' => true,
        'moderation_status' => Course::STATUS_PUBLISHED,
        'approved_at' => now(),
        'content_hash' => $course->computeContentHash(),
    ])->saveQuietly();

    return compact('course', 'creatorUser', 'l1', 'l2', 'l3', 'l4', 'lUnpub', 'lInUnpubMod');
}

it('shows curriculum with FREE PREVIEW labels on the first 3 published lessons and keeps others locked', function () {
    ['course' => $course, 'l1' => $l1, 'l2' => $l2, 'l3' => $l3, 'l4' => $l4] = makePreviewCourse();

    $response = $this->get(route('course.show', $course->slug));
    $response->assertOk()
        ->assertSee('FREE PREVIEW')
        ->assertSee(route('course.preview', [$course->slug, $l1->slug]), false)
        ->assertSee(route('course.preview', [$course->slug, $l2->slug]), false)
        ->assertSee(route('course.preview', [$course->slug, $l3->slug]), false)
        ->assertDontSee(route('course.preview', [$course->slug, $l4->slug]), false)
        ->assertSee('Lesson 4 Paid')
        ->assertSee('Buy this course');

    expect(CoursePreview::previewLessonIds($course))->toBe([$l1->id, $l2->id, $l3->id]);
});

it('allows guests to view the first 3 published lessons without logging in or writing progress', function () {
    ['course' => $course, 'l1' => $l1, 'l2' => $l2, 'l3' => $l3] = makePreviewCourse();

    $this->get(route('course.preview', [$course->slug, $l1->slug]))
        ->assertOk()
        ->assertSee('FREE PREVIEW')
        ->assertSee('Public preview text')
        ->assertSee('Included with the full course')
        ->assertDontSee('secret-worksheet.pdf')
        ->assertDontSee('Secret Worksheet')
        ->assertDontSee('SECRET_ATTACHMENT')
        ->assertDontSee('SUPER_SECRET_ANSWER')
        ->assertDontSee('What is the secret answer?');

    $this->get(route('course.preview', [$course->slug, $l2->slug]))
        ->assertOk()
        ->assertSee('Second preview text');

    $this->get(route('course.preview', [$course->slug, $l3->slug]))
        ->assertOk()
        ->assertSee('Third preview text');

    expect(LessonProgress::count())->toBe(0);
});

it('blocks guests and non-enrolled users from previewing lesson 4 or unpublished lessons', function () {
    ['course' => $course, 'l4' => $l4, 'lUnpub' => $lUnpub, 'lInUnpubMod' => $lInUnpubMod] = makePreviewCourse();

    $this->get(route('course.preview', [$course->slug, $l4->slug]))
        ->assertRedirect(route('course.show', $course->slug))
        ->assertSessionHas('preview_locked');

    $this->get(route('course.preview', [$course->slug, $lUnpub->slug]))
        ->assertRedirect(route('course.show', $course->slug));

    $this->get(route('course.preview', [$course->slug, $lInUnpubMod->slug]))
        ->assertRedirect(route('course.show', $course->slug));

    $buyer = User::factory()->create(['role' => 'user']);
    $this->actingAs($buyer)
        ->get(route('course.preview', [$course->slug, $l4->slug]))
        ->assertRedirect(route('course.show', $course->slug))
        ->assertSessionHas('preview_locked');
});

it('keeps the full lesson player locked until active enrollment exists', function () {
    ['course' => $course, 'l1' => $l1, 'l4' => $l4] = makePreviewCourse();
    $buyer = User::factory()->create(['role' => 'user']);

    $this->actingAs($buyer)->get(route('learn.lesson', [$course->slug, $l1->slug]))->assertForbidden();
    $this->actingAs($buyer)->get(route('learn.lesson', [$course->slug, $l4->slug]))->assertForbidden();

    Enrollment::create([
        'user_id' => $buyer->id,
        'course_id' => $course->id,
        'purchased_at' => now(),
        'price_paid' => 10000,
        'active' => true,
    ]);

    $this->actingAs($buyer)
        ->get(route('course.preview', [$course->slug, $l1->slug]))
        ->assertRedirect(route('learn.lesson', [$course->slug, $l1->slug]));

    $this->actingAs($buyer)
        ->get(route('learn.lesson', [$course->slug, $l4->slug]))
        ->assertOk()
        ->assertSee('PAID_ONLY_CONTENT');
});

it('returns 404 for draft or suspended courses and cross-course lessons', function () {
    ['course' => $course, 'l1' => $l1] = makePreviewCourse();

    $otherCreatorUser = User::factory()->create(['role' => 'creator']);
    $otherCreator = Creators::create(['user_id' => $otherCreatorUser->id, 'name' => 'Other', 'email' => $otherCreatorUser->email]);
    $otherCourse = Course::create([
        'creator_id' => $otherCreator->id, 'name' => 'Other Course', 'slug' => 'other-course',
        'description' => 'Other', 'price' => 5000, 'price_ngn' => 5000, 'published' => true,
        'moderation_status' => Course::STATUS_PUBLISHED,
    ]);
    $otherModule = Module::create(['course_id' => $otherCourse->id, 'title' => 'OM', 'slug' => 'om', 'order' => 1, 'published' => true]);
    $otherLesson = Lesson::create(['module_id' => $otherModule->id, 'title' => 'OL', 'slug' => 'ol', 'content_type' => 'text', 'order' => 1, 'published' => true]);

    $this->get(route('course.preview', [$course->slug, $otherLesson->slug]))->assertNotFound();

    $course->update(['suspended_at' => now()]);
    $this->get(route('course.preview', [$course->slug, $l1->slug]))->assertNotFound();
});

it('does not show unlocked links on course page when enrollment is inactive', function () {
    ['course' => $course, 'l4' => $l4] = makePreviewCourse();
    $buyer = User::factory()->create(['role' => 'user']);

    Enrollment::create([
        'user_id' => $buyer->id,
        'course_id' => $course->id,
        'purchased_at' => now(),
        'price_paid' => 10000,
        'active' => false,
    ]);

    $this->actingAs($buyer)
        ->get(route('course.show', $course->slug))
        ->assertOk()
        ->assertDontSee(route('learn.lesson', [$course->slug, $l4->slug]), false)
        ->assertSee('FREE PREVIEW');
});

it('supports educator-controlled free_preview_lessons counts of 0, 1, 2, and 3', function () {
    ['course' => $course, 'l1' => $l1, 'l2' => $l2, 'l3' => $l3, 'l4' => $l4] = makePreviewCourse();

    // 0 lessons: all lessons locked
    $course->update(['free_preview_lessons' => 0]);
    expect(CoursePreview::previewLessonIds($course->fresh()))->toBe([]);
    $this->get(route('course.show', $course->slug))
        ->assertOk()
        ->assertSee('All lessons locked until purchase')
        ->assertDontSee(route('course.preview', [$course->slug, $l1->slug]), false);
    $this->get(route('course.preview', [$course->slug, $l1->slug]))
        ->assertRedirect(route('course.show', $course->slug));

    // 1 lesson
    $course->update(['free_preview_lessons' => 1]);
    expect(CoursePreview::previewLessonIds($course->fresh()))->toBe([$l1->id]);
    $this->get(route('course.preview', [$course->slug, $l1->slug]))
        ->assertOk()
        ->assertSee('Purchase this course to access this resource.');
    $this->get(route('course.preview', [$course->slug, $l2->slug]))
        ->assertRedirect(route('course.show', $course->slug));

    // 2 lessons
    $course->update(['free_preview_lessons' => 2]);
    expect(CoursePreview::previewLessonIds($course->fresh()))->toBe([$l1->id, $l2->id]);
    $this->get(route('course.preview', [$course->slug, $l2->slug]))->assertOk();
    $this->get(route('course.preview', [$course->slug, $l3->slug]))
        ->assertRedirect(route('course.show', $course->slug));

    // 3 lessons
    $course->update(['free_preview_lessons' => 3]);
    expect(CoursePreview::previewLessonIds($course->fresh()))->toBe([$l1->id, $l2->id, $l3->id]);
    $this->get(route('course.preview', [$course->slug, $l3->slug]))->assertOk();
    $this->get(route('course.preview', [$course->slug, $l4->slug]))
        ->assertRedirect(route('course.show', $course->slug));

    // Never creates progress or quiz attempts
    expect(LessonProgress::count())->toBe(0);
    expect(\App\Models\UserQuizAttempt::count())->toBe(0);
});

it('validates and persists free_preview_lessons during course creation and editing without unpublishing live courses', function () {
    ['course' => $course, 'creatorUser' => $creatorUser, 'l1' => $l1, 'l2' => $l2] = makePreviewCourse();

    // CreateCourse validation & persistence
    \Livewire\Livewire::actingAs($creatorUser)
        ->test(\App\Livewire\Creator\Courses\CreateCourse::class)
        ->set('name', 'New Preview Controlled Course')
        ->set('slug', 'new-preview-controlled-course')
        ->set('freePreviewLessons', 5)
        ->call('save')
        ->assertHasErrors(['freePreviewLessons']);

    \Livewire\Livewire::actingAs($creatorUser)
        ->test(\App\Livewire\Creator\Courses\CreateCourse::class)
        ->set('name', 'New Preview Controlled Course')
        ->set('slug', 'new-preview-controlled-course')
        ->set('freePreviewLessons', 1)
        ->call('save')
        ->assertHasNoErrors();

    $created = Course::where('slug', 'new-preview-controlled-course')->firstOrFail();
    expect($created->free_preview_lessons)->toBe(1);

    // CourseBuilder validation & immediate update on a published course
    \Livewire\Livewire::actingAs($creatorUser)
        ->test(\App\Livewire\Creator\Courses\CourseBuilder::class, ['course' => $course])
        ->set('freePreviewLessons', 9)
        ->call('saveBasics')
        ->assertHasErrors(['freePreviewLessons']);

    \Livewire\Livewire::actingAs($creatorUser)
        ->test(\App\Livewire\Creator\Courses\CourseBuilder::class, ['course' => $course])
        ->set('freePreviewLessons', 1)
        ->call('saveBasics')
        ->assertHasNoErrors();

    $course->refresh();
    expect($course->free_preview_lessons)->toBe(1);
    expect($course->isVisible())->toBeTrue();
    expect(CoursePreview::previewLessonIds($course))->toBe([$l1->id]);

    auth()->logout();
    $this->get(route('course.preview', [$course->slug, $l2->slug]))
        ->assertRedirect(route('course.show', $course->slug));
});
