<?php

use App\Livewire\Creator\Auth\CreatorLogin;
use App\Livewire\Creator\Courses\CourseBuilder;
use App\Livewire\Creator\Courses\CreateCourse;
use App\Livewire\Creator\Profile;
use App\Livewire\Creator\Security;
use App\Livewire\Educator\ApplicationForm;
use App\Livewire\Learn\LessonPlayer;
use App\Livewire\Teach\LessonBuilder;
use App\Mail\EducatorApplicationApproved;
use App\Mail\EducatorApplicationReceived;
use App\Mail\EducatorApplicationRejected;
use App\Models\Course;
use App\Models\Creators;
use App\Models\EducatorApplication;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\User;
use App\Services\CourseModeration;
use App\Support\LessonHtml;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function makeCreator(string $email = 'edu.test@example.com'): User
{
    $user = User::factory()->create(['email' => $email]);
    Creators::create(['user_id' => $user->id, 'name' => 'Edu Test', 'email' => $email]);

    return $user->fresh();
}

test('educator application can be submitted and sends received email', function () {
    Mail::fake();

    Livewire::test(ApplicationForm::class)
        ->set('name', 'Adaeze Okafor')
        ->set('email', 'ada@example.com')
        ->set('phone', '+2348012345678')
        ->call('submit')
        ->assertSet('submitted', true);

    expect(EducatorApplication::where('email', 'ada@example.com')->where('status', 'pending')->exists())->toBeTrue();
    Mail::assertQueued(EducatorApplicationReceived::class);
});

test('duplicate pending applications are not created', function () {
    Mail::fake();

    Livewire::test(ApplicationForm::class)
        ->set('name', 'Adaeze Okafor')->set('email', 'ada@example.com')->set('phone', '+2348012345678')
        ->call('submit');
    Livewire::test(ApplicationForm::class)
        ->set('name', 'Adaeze Okafor')->set('email', 'ada@example.com')->set('phone', '+2348012345678')
        ->call('submit');

    expect(EducatorApplication::where('email', 'ada@example.com')->count())->toBe(1);
});

test('admin can approve an application, creating educator access and email', function () {
    Mail::fake();
    $admin = User::factory()->create(['email' => 'admin.test@example.com']);
    $admin->forceFill(['role' => 'admin'])->save();

    $app = EducatorApplication::create(['name' => 'New Edu', 'email' => 'newedu@example.com', 'phone' => '+2348000000000', 'status' => 'pending']);

    $this->actingAs($admin)->post(route('admin.educator-applications.approve', $app))->assertRedirect();

    $app->refresh();
    expect($app->status)->toBe('approved');

    $user = User::where('email', 'newedu@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->isCreator())->toBeTrue();
    expect($user->must_change_password)->toBeTrue();
    expect(Creators::where('email', 'newedu@example.com')->exists())->toBeTrue();
    Mail::assertQueued(EducatorApplicationApproved::class, function ($mail) use ($app) {
        return $mail->application->is($app)
            && is_string($mail->temporaryPassword)
            && strlen($mail->temporaryPassword) >= 8
            && str_contains($mail->render(), $mail->temporaryPassword)
            && str_contains($mail->render(), '/creator/login');
    });
    // Only the hash is stored — never the plain password.
    expect($user->password)->not->toContain('password');
});

test('creator with temporary password is sent to change it on login', function () {
    $creator = makeCreator('temp.edu@example.com');
    $creator->forceFill([
        'password' => bcrypt('secret123'),
        'must_change_password' => true,
    ])->save();

    Livewire::test(CreatorLogin::class)
        ->set('email', 'temp.edu@example.com')->set('password', 'secret123')
        ->call('login')
        ->assertRedirect(route('creator.security'));
});

test('creator area forces password change on page loads', function () {
    $creator = makeCreator('force.edu@example.com');
    $creator->forceFill(['must_change_password' => true])->save();

    $this->actingAs($creator)->get(route('creator.dashboard'))
        ->assertRedirect(route('creator.security'));
});

test('creator password change happens inside the creator workspace', function () {
    $creator = makeCreator('flag.edu@example.com');
    $creator->forceFill([
        'password' => Hash::make('temp-pass-123'),
        'must_change_password' => true,
    ])->save();

    $this->actingAs($creator);

    Livewire::test(Security::class)
        ->set('current_password', 'temp-pass-123')
        ->set('password', 'brand-new-password')
        ->set('password_confirmation', 'brand-new-password')
        ->call('updatePassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('creator.dashboard'));

    $creator->refresh();
    expect($creator->must_change_password)->toBeFalse();
    expect(Hash::check('brand-new-password', $creator->password))->toBeTrue();
});

test('creator profile page updates creator data without touching auth email', function () {
    $creator = makeCreator('profile.edu@example.com');

    $this->actingAs($creator)->get(route('creator.profile'))->assertOk()->assertSee('Creator Profile');

    Livewire::actingAs($creator)->test(Profile::class)
        ->set('name', 'Renamed Creator')
        ->set('country', 'us')
        ->set('phone', '+2348000000009')
        ->set('bio', 'Test bio')
        ->call('save')
        ->assertHasNoErrors();

    expect($creator->fresh()->name)->toBe('Renamed Creator');
    expect($creator->fresh()->email)->toBe('profile.edu@example.com');
    expect(Creators::where('email', 'profile.edu@example.com')->first()->phone)->toBe('+2348000000009')
        ->and(Creators::where('email', 'profile.edu@example.com')->first()->countryCode())->toBe('US');
});

test('creator profile ownership uses the linked user before a matching email', function () {
    $owner = makeCreator('linked.owner@example.com');
    $educator = User::factory()->create([
        'email' => 'profile.collision@example.com',
        'role' => 'creator',
    ]);
    $ownedByAnother = Creators::create([
        'user_id' => $owner->id,
        'email' => $educator->email,
        'name' => 'Another Educator',
        'bio' => 'Must remain unchanged.',
    ]);

    $this->actingAs($educator)->get(route('creator.profile'))->assertOk();

    Livewire::actingAs($educator)->test(Profile::class)
        ->set('name', 'My Own Profile')
        ->set('bio', 'Updated by the educator.')
        ->call('save')
        ->assertHasNoErrors();

    $ownedByAnother->refresh();
    expect($ownedByAnother->bio)->toBe('Must remain unchanged.');
    expect(Creators::where('user_id', $educator->id)->value('bio'))
        ->toBe('Updated by the educator.');
    expect(fn () => Gate::forUser($educator)->authorize('update', $ownedByAnother))
        ->toThrow(AuthorizationException::class);
});

test('a linked profile email cannot grant creator access to a different user', function () {
    $owner = makeCreator('profile.owner@example.com');
    $learner = User::factory()->create(['email' => 'profile.learner@example.com']);
    Creators::create([
        'user_id' => $owner->id,
        'email' => $learner->email,
        'name' => 'Profile Owner',
    ]);

    expect($learner->fresh()->isCreator())->toBeFalse();
    $this->actingAs($learner)->get(route('creator.profile'))->assertForbidden();
});

test('admins can still view and update their own creator profile', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('creator.profile'))->assertOk();

    Livewire::actingAs($admin)->test(Profile::class)
        ->set('name', 'Admin Name')
        ->call('save')
        ->assertHasNoErrors();
});

test('creator workspace has no learner navigation links', function () {
    $creator = makeCreator('nolink.edu@example.com');

    foreach (['creator.dashboard', 'creator.courses.index', 'creator.profile', 'creator.security'] as $route) {
        $html = $this->actingAs($creator)->get(route($route))->assertOk()->getContent();
        expect($html)->not->toContain(route('dashboard', absolute: false));
        expect($html)->not->toContain(route('profile.edit', absolute: false));
    }
});

test('creator logout returns to creator login', function () {
    $creator = makeCreator('logout.edu@example.com');

    $this->actingAs($creator)->post(route('creator.logout'))
        ->assertRedirect(route('creator.login'));
    $this->assertGuest();
});

test('admin can reject an application with a note and email', function () {
    Mail::fake();
    $admin = User::factory()->create(['email' => 'admin2.test@example.com']);
    $admin->forceFill(['role' => 'admin'])->save();

    $app = EducatorApplication::create(['name' => 'Nope Edu', 'email' => 'nope@example.com', 'phone' => '+2348000000001', 'status' => 'pending']);

    $this->actingAs($admin)->post(route('admin.educator-applications.reject', $app), ['admin_note' => 'Not enough detail.'])->assertRedirect();

    $app->refresh();
    expect($app->status)->toBe('rejected');
    expect($app->admin_note)->toBe('Not enough detail.');
    Mail::assertQueued(EducatorApplicationRejected::class);
});

test('non-admins cannot access educator applications', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('admin.educator-applications.index'))->assertForbidden();
});

test('creator login accepts approved educators and rejects learners', function () {
    $creator = makeCreator('login.edu@example.com');
    $creator->forceFill(['password' => bcrypt('secret123')])->save();
    $learner = User::factory()->create(['email' => 'learner@example.com']);
    $learner->forceFill(['password' => bcrypt('secret123')])->save();

    Livewire::test(CreatorLogin::class)
        ->set('email', 'learner@example.com')->set('password', 'secret123')
        ->call('login')
        ->assertHasErrors('email');
    expect(auth()->check())->toBeFalse();

    Livewire::test(CreatorLogin::class)
        ->set('email', 'login.edu@example.com')->set('password', 'secret123')
        ->call('login')
        ->assertHasNoErrors();
    expect(auth()->check())->toBeTrue();
});

test('learners cannot access creator routes; creators can', function () {
    $learner = User::factory()->create();
    $creator = makeCreator('dash.edu@example.com');

    $this->actingAs($learner)->get(route('creator.dashboard'))->assertForbidden();
    $this->actingAs($learner)->get(route('creator.profile'))->assertForbidden();
    $this->actingAs($learner)->get(route('creator.security'))->assertForbidden();
    $this->actingAs($creator)->get(route('creator.dashboard'))->assertOk();
    $this->actingAs($creator)->get(route('creator.courses.index'))->assertOk();
    $this->actingAs($creator)->get(route('creator.courses.create'))->assertOk();
    $this->actingAs($creator)->get(route('creator.income'))->assertOk();
    $this->actingAs($creator)->get(route('creator.purchases'))->assertOk();
    $this->actingAs($creator)->get(route('creator.guide'))->assertOk();
    $this->actingAs($creator)->get(route('creator.profile'))->assertOk();
    $this->actingAs($creator)->get(route('creator.security'))->assertOk();
});

test('guests are sent to creator login', function () {
    $this->get(route('creator.dashboard'))->assertRedirect(route('creator.login'));
});

test('creators cannot manage another educators course', function () {
    $creatorA = makeCreator('a.edu@example.com');
    $creatorB = makeCreator('b.edu@example.com');

    $profileA = Creators::where('email', 'a.edu@example.com')->first();
    $course = Course::create([
        'creator_id' => $profileA->id,
        'name' => 'A Course', 'slug' => 'a-course-ownership',
        'published' => false,
    ]);

    $this->actingAs($creatorB)->get(route('creator.courses.edit', $course))->assertForbidden();
    $this->actingAs($creatorA)->get(route('creator.courses.edit', $course))->assertOk();
});

test('creator can build module and lesson through the builder', function () {
    $creator = makeCreator('build.edu@example.com');
    $profile = Creators::where('email', 'build.edu@example.com')->first();
    $course = Course::create(['creator_id' => $profile->id, 'name' => 'Build Me', 'slug' => 'build-me-course', 'published' => false]);

    Livewire::actingAs($creator)->test(CourseBuilder::class, ['course' => $course])
        ->set('moduleTitle', 'HTML Fundamentals')
        ->call('saveModule');

    expect($course->modules()->where('title', 'HTML Fundamentals')->exists())->toBeTrue();

    $module = $course->modules()->first();
    Livewire::actingAs($creator)->test(CourseBuilder::class, ['course' => $course])
        ->call('startAddLesson', $module->id)
        ->set('lessonTitle', 'HTML Elements and Forms')
        ->call('saveLesson');

    expect($module->lessons()->where('title', 'HTML Elements and Forms')->exists())->toBeTrue();
});

test('creator can create a general course without a thumbnail', function () {
    $creator = makeCreator('general-course.edu@example.com');

    Livewire::actingAs($creator)->test(CreateCourse::class)
        ->set('name', 'Everyday French')
        ->set('shortDescription', 'Build confidence in daily conversations.')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();

    $course = Course::where('name', 'Everyday French')->firstOrFail();
    expect((bool) $course->published)->toBeFalse()
        ->and($course->thumbnail)->toBeNull()
        ->and($course->slug)->toBe('everyday-french');
});

test('optional lesson starter creates ordered blocks and keeps the lesson unpublished', function () {
    $creator = makeCreator('starter.edu@example.com');
    $profile = Creators::where('email', 'starter.edu@example.com')->first();
    $course = Course::create(['creator_id' => $profile->id, 'name' => 'Course', 'slug' => 'starter-course']);
    $module = $course->modules()->create(['title' => 'Module', 'slug' => 'starter-module', 'order' => 1]);

    Livewire::actingAs($creator)->test(CourseBuilder::class, ['course' => $course])
        ->call('startAddLesson', $module->id)
        ->set('lessonTitle', 'Ordering a meal')
        ->set('lessonStarterTemplate', true)
        ->call('saveLesson')
        ->assertHasNoErrors();

    $lesson = $module->lessons()->firstOrFail();
    expect((bool) $lesson->published)->toBeFalse()
        ->and($lesson->cells()->orderBy('sort_order')->pluck('type')->all())
        ->toBe(['video', 'text', 'quiz', 'link']);
});

test('every cell type can be created, edited, reordered and deleted', function () {
    Storage::fake('public');

    $creator = makeCreator('cells.edu@example.com');
    $profile = Creators::where('email', 'cells.edu@example.com')->first();
    $course = Course::create(['creator_id' => $profile->id, 'name' => 'Cell Course', 'slug' => 'cell-course', 'published' => false]);
    $module = $course->modules()->create(['title' => 'M1', 'slug' => 'm1-cells', 'order' => 1, 'published' => true]);
    $lesson = $module->lessons()->create([
        'title' => 'L1', 'slug' => 'l1-cells', 'content_type' => 'text', 'order' => 1, 'published' => true,
    ]);
    $quiz = Quiz::create(['lesson_id' => $lesson->id, 'title' => 'L1 Quiz']);
    $lesson->quizzes()->attach($quiz->id);
    $question = $quiz->questions()->create(['text' => 'Question?', 'points' => 1, 'order' => 1]);
    $question->answers()->createMany([
        ['text' => 'Correct', 'is_correct' => true, 'order' => 1],
        ['text' => 'Incorrect', 'is_correct' => false, 'order' => 2],
    ]);

    $params = ['courseSlug' => $course->slug, 'lessonSlug' => $lesson->slug];

    // Text
    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startAdd', 'text')
        ->set('form.html', '<p>Hello cells</p>')
        ->call('save')
        ->assertHasNoErrors();
    expect($lesson->cells()->where('type', 'text')->exists())->toBeTrue();

    // Video (external URL)
    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startAdd', 'video')
        ->set('form.url', 'https://www.youtube.com/watch?v=UB1O30fR-EE')
        ->set('form.title', 'Conversation practice')
        ->set('form.description', 'Watch and repeat the phrases.')
        ->call('save')
        ->assertHasNoErrors();
    $video = $lesson->cells()->where('type', 'video')->first();
    expect($video)->not->toBeNull();
    expect($video->content['embed_url'] ?? '')->toContain('youtube')
        ->and($video->content['title'])->toBe('Conversation practice')
        ->and($video->content['description'])->toBe('Watch and repeat the phrases.');

    // Image upload
    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startAdd', 'image')
        ->set('imageUpload', UploadedFile::fake()->image('cover.jpg'))
        ->set('form.caption', 'A caption')
        ->set('form.alt', 'A diagram showing a conversation')
        ->call('save')
        ->assertHasNoErrors();
    expect($lesson->cells()->where('type', 'image')->first()->content['alt'])->toBe('A diagram showing a conversation');

    // File upload
    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startAdd', 'file')
        ->set('fileUpload', UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'))
        ->set('form.display_name', 'French practice notes')
        ->set('form.caption', 'A printable practice sheet.')
        ->call('save')
        ->assertHasNoErrors();
    $uploadedFile = $lesson->cells()->where('type', 'file')->first();
    expect($uploadedFile->content['display_name'])->toBe('French practice notes')
        ->and($uploadedFile->content['original_name'])->toBe('notes.pdf')
        ->and($uploadedFile->content['caption'])->toBe('A printable practice sheet.');

    // Code
    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startAdd', 'code')
        ->set('form.language', 'html')
        ->set('form.code', '<h1>Hi</h1>')
        ->call('save')
        ->assertHasNoErrors();
    expect($lesson->cells()->where('type', 'code')->exists())->toBeTrue();

    // Quiz cell (reuses the lesson quiz)
    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startAdd', 'quiz')
        ->call('save')
        ->assertHasNoErrors();
    expect($lesson->cells()->where('type', 'quiz')->where('content->quiz_id', $quiz->id)->exists())->toBeTrue();

    expect($lesson->cells()->count())->toBe(6);

    // Edit the text cell
    $text = $lesson->cells()->where('type', 'text')->first();
    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startEdit', $text->id)
        ->set('form.html', '<p>Edited content</p>')
        ->call('save')
        ->assertHasNoErrors();
    expect($text->fresh()->content['html'])->toContain('Edited content');

    // Reorder: move the last cell (quiz) up one
    $orderedBefore = $lesson->cells()->orderBy('sort_order')->orderBy('id')->pluck('id')->toArray();
    $lastId = end($orderedBefore);
    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)->call('moveUp', $lastId);
    $orderedAfter = $lesson->cells()->orderBy('sort_order')->orderBy('id')->pluck('id')->toArray();
    expect($orderedAfter)->not->toBe($orderedBefore);
    expect($orderedAfter[array_search($lastId, $orderedAfter) + 1])->toBe($orderedBefore[count($orderedBefore) - 2]);

    // Delete the file cell
    $file = $lesson->cells()->where('type', 'file')->first();
    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('askDelete', $file->id)
        ->call('delete', $file->id);
    expect($lesson->cells()->where('type', 'file')->exists())->toBeFalse();
    expect($lesson->cells()->count())->toBe(5);
});

test('educator can create, edit, reorder and attach a multiple-choice quiz', function () {
    $creator = makeCreator('quiz-builder.edu@example.com');
    $profile = Creators::where('email', 'quiz-builder.edu@example.com')->first();
    $course = Course::create(['creator_id' => $profile->id, 'name' => 'Course', 'slug' => 'quiz-builder-course']);
    $module = $course->modules()->create(['title' => 'Module', 'slug' => 'quiz-builder-module', 'order' => 1]);
    $lesson = $module->lessons()->create([
        'title' => 'Lesson', 'slug' => 'quiz-builder-lesson', 'content_type' => 'text', 'order' => 1,
    ]);
    $otherLesson = $module->lessons()->create([
        'title' => 'Other lesson', 'slug' => 'quiz-builder-other', 'content_type' => 'text', 'order' => 2,
    ]);
    $params = ['courseSlug' => $course->slug, 'lessonSlug' => $lesson->slug];
    $questionData = [
        [
            'id' => null, 'text' => 'Which greeting is formal?', 'points' => 1, 'correct_index' => 1,
            'answers' => [
                ['id' => null, 'text' => 'Salut'],
                ['id' => null, 'text' => 'Bonjour'],
            ],
        ],
        [
            'id' => null, 'text' => 'How do you say thank you?', 'points' => 1, 'correct_index' => 0,
            'answers' => [
                ['id' => null, 'text' => 'Merci'],
                ['id' => null, 'text' => 'Pardon'],
            ],
        ],
    ];

    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startAdd', 'quiz')
        ->set('quizTitle', 'French greetings')
        ->set('quizDescription', 'Check your understanding.')
        ->set('quizQuestions', $questionData)
        ->call('moveQuizQuestionUp', 1)
        ->call('save')
        ->assertHasNoErrors()
        ->assertDontSee('Time limit')
        ->assertDontSee('Attempts allowed');

    $quiz = $lesson->quizzes()->with('questions.answers')->firstOrFail();
    expect($quiz->title)->toBe('French greetings')
        ->and($quiz->meta['description'])->toBe('Check your understanding.')
        ->and($quiz->questions)->toHaveCount(2)
        ->and($quiz->questions->first()->text)->toBe('How do you say thank you?')
        ->and($quiz->questions->first()->answers->firstWhere('is_correct', true)?->text)->toBe('Merci');

    $quizCell = $lesson->cells()->where('type', 'quiz')->firstOrFail();
    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startEdit', $quizCell->id)
        ->set('quizTitle', 'French greeting practice')
        ->set('quizQuestions.0.text', 'Updated question')
        ->call('removeQuizQuestion', 1)
        ->call('save')
        ->assertHasNoErrors();
    expect($quiz->fresh()->title)->toBe('French greeting practice')
        ->and($quiz->questions()->orderBy('order')->first()->text)->toBe('Updated question')
        ->and($quiz->questions()->count())->toBe(1);

    $otherQuiz = Quiz::create(['lesson_id' => $otherLesson->id, 'title' => 'Shared quiz']);
    $otherLesson->quizzes()->attach($otherQuiz->id);
    $otherQuestion = $otherQuiz->questions()->create(['text' => 'Shared question?', 'order' => 1]);
    $otherQuestion->answers()->createMany([
        ['text' => 'Yes', 'is_correct' => true, 'order' => 1],
        ['text' => 'No', 'is_correct' => false, 'order' => 2],
    ]);

    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startAdd', 'quiz')
        ->set('quizIdToAttach', $otherQuiz->id)
        ->call('loadExistingQuiz', $otherQuiz->id)
        ->call('save')
        ->assertHasNoErrors();

    expect($lesson->quizzes()->whereKey($otherQuiz->id)->exists())->toBeTrue()
        ->and($otherLesson->quizzes()->whereKey($otherQuiz->id)->exists())->toBeTrue();

    $currentQuizCell = $lesson->cells()->where('type', 'quiz')->firstOrFail();
    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startEdit', $currentQuizCell->id)
        ->call('removeQuizFromLesson')
        ->assertHasNoErrors();

    expect($lesson->quizzes()->whereKey($otherQuiz->id)->exists())->toBeFalse()
        ->and($lesson->cells()->where('type', 'quiz')->exists())->toBeFalse()
        ->and($otherLesson->quizzes()->whereKey($otherQuiz->id)->exists())->toBeTrue();
});

test('learner can submit a quiz and receives persisted answer feedback', function () {
    $creator = makeCreator('quiz-student.edu@example.com');
    $profile = Creators::where('email', 'quiz-student.edu@example.com')->first();
    $course = Course::create(['creator_id' => $profile->id, 'name' => 'Course', 'slug' => 'quiz-student-course', 'published' => true]);
    $module = $course->modules()->create(['title' => 'Module', 'slug' => 'quiz-student-module', 'order' => 1, 'published' => true]);
    $lesson = $module->lessons()->create([
        'title' => 'Lesson', 'slug' => 'quiz-student-lesson', 'content_type' => 'text', 'order' => 1, 'published' => true,
    ]);
    $quiz = Quiz::create(['lesson_id' => $lesson->id, 'title' => 'Quick check']);
    $lesson->quizzes()->attach($quiz->id);
    $question = $quiz->questions()->create(['text' => 'Pick the right answer', 'order' => 1]);
    $correct = $question->answers()->create(['text' => 'Correct', 'is_correct' => true, 'order' => 1]);
    $question->answers()->create(['text' => 'Incorrect', 'is_correct' => false, 'order' => 2]);
    $lesson->cells()->create([
        'type' => 'quiz', 'content' => ['quiz_id' => $quiz->id, 'title' => $quiz->title], 'sort_order' => 1,
    ]);
    $learner = User::factory()->create(['role' => 'user']);
    Enrollment::create([
        'user_id' => $learner->id, 'course_id' => $course->id, 'price_paid' => 0,
        'purchased_at' => now(), 'active' => true,
    ]);

    $learnerLesson = Livewire::actingAs($learner)->test(LessonPlayer::class, ['course' => $course, 'lesson' => $lesson])
        ->call('submitQuiz')
        ->assertHasErrors("responses.{$question->id}");

    $learnerLesson
        ->set("responses.{$question->id}", $correct->id)
        ->call('submitQuiz')
        ->assertHasNoErrors()
        ->assertSet('quizPassed', true)
        ->assertSet('quizScore', 100)
        ->assertSee('Correct answer:')
        ->assertSee('100% — you passed.');

    expect($quiz->attempts()->count())->toBe(1)
        ->and($quiz->attempts()->first()->answers()->count())->toBe(1);
});

test('rich text is sanitized while retaining common editor formatting', function () {
    $html = LessonHtml::clean('<h2>Heading</h2><p><b>Bold</b> and <i>italic</i> <a href="javascript:alert(1)">unsafe</a></p><ul><li>Point</li></ul>');

    expect($html)->toContain('<h2>Heading</h2>')
        ->and($html)->toContain('<strong>Bold</strong>')
        ->and($html)->toContain('<em>italic</em>')
        ->and($html)->toContain('href="#blocked"')
        ->and($html)->toContain('<ul><li>Point</li></ul>')
        ->and($html)->not->toContain('javascript:');
});

test('educator can add audio and titled external resources with safe URLs', function () {
    Storage::fake('public');
    $creator = makeCreator('resources.edu@example.com');
    $profile = Creators::where('email', 'resources.edu@example.com')->first();
    $course = Course::create(['creator_id' => $profile->id, 'name' => 'Course', 'slug' => 'resources-course']);
    $module = $course->modules()->create(['title' => 'Module', 'slug' => 'resources-module', 'order' => 1]);
    $lesson = $module->lessons()->create([
        'title' => 'Lesson', 'slug' => 'resources-lesson', 'content_type' => 'text', 'order' => 1,
    ]);
    $params = ['courseSlug' => $course->slug, 'lessonSlug' => $lesson->slug];

    $audioComponent = Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startAdd', 'audio');
    $audioComponent
        ->set('fileUpload', UploadedFile::fake()->create('pronunciation.mp3', 40, 'audio/mpeg'))
        ->set('form.title', 'Pronunciation practice')
        ->set('form.description', 'Listen and repeat.')
        ->call('save')
        ->assertHasNoErrors();

    $audio = $lesson->cells()->where('type', 'audio')->firstOrFail();
    expect($audio->content['original_name'])->toBe('pronunciation.mp3')
        ->and(Storage::disk('public')->exists($audio->content['path']))->toBeTrue();

    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startAdd', 'link')
        ->set('form.title', 'French pronunciation guide')
        ->set('form.url', 'https://example.com/french')
        ->set('form.description', 'Extra listening practice.')
        ->call('save')
        ->assertHasNoErrors();

    $link = $lesson->cells()->where('type', 'link')->firstOrFail();
    expect($link->content['title'])->toBe('French pronunciation guide');
    $linkHtml = view('users.lessons.cells.link', ['cell' => $link])->render();
    expect($linkHtml)->toContain('French pronunciation guide')
        ->and($linkHtml)->toContain('target="_blank"')
        ->and($linkHtml)->toContain('rel="noopener noreferrer"')
        ->and($linkHtml)->not->toContain('https://example.com/french</');

    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startAdd', 'link')
        ->set('form.title', 'Unsafe link')
        ->set('form.url', 'javascript:alert(1)')
        ->call('save')
        ->assertHasErrors('form.url');
});

test('course is only publicly visible after an administrator approves the submission', function () {
    $creator = makeCreator('publish.edu@example.com');
    $profile = Creators::where('email', 'publish.edu@example.com')->first();
    $course = Course::create([
        'creator_id' => $profile->id, 'name' => 'Publish Me', 'slug' => 'publish-me-course',
        'description' => 'A full description.',
        'published' => false,
    ]);
    $module = $course->modules()->create(['title' => 'M1', 'slug' => 'm1-pub', 'order' => 1, 'published' => true]);
    $lesson = $module->lessons()->create([
        'title' => 'L1', 'slug' => 'l1-pub', 'content_type' => 'text', 'order' => 1, 'published' => true,
    ]);
    $lesson->cells()->create(['type' => 'text', 'content' => ['html' => '<p>Hi</p>'], 'sort_order' => 1]);

    // Draft is hidden from the marketplace.
    $this->get(route('courses'))->assertDontSee('Publish Me');

    // "Publish" now submits for review; it never publishes directly.
    Livewire::actingAs($creator)->test(CourseBuilder::class, ['course' => $course])
        ->call('publish');

    $course->refresh();
    expect($course->published)->toBeFalse()
        ->and($course->moderation_status)->toBe(Course::STATUS_PENDING_REVIEW);

    $this->get(route('courses'))->assertDontSee('Publish Me');

    $admin = User::factory()->create();
    $admin->forceFill(['role' => 'admin'])->save();

    app(CourseModeration::class)->approve($course->fresh(), $admin->fresh());

    $course->refresh();
    expect($course->published)->toBeTrue()
        ->and($course->moderation_status)->toBe(Course::STATUS_PUBLISHED);

    $this->get(route('courses'))->assertSee('Publish Me');
    $this->get(route('course.show', 'publish-me-course'))->assertOk()->assertSee('Publish Me');
});

test('approving an existing account preserves the password it already uses', function () {
    Mail::fake();

    $admin = User::factory()->create(['email' => 'admin.existing@example.com']);
    $admin->forceFill(['role' => 'admin'])->save();

    $creator = User::factory()->create([
        'email' => 'existing.edu@example.com',
        'role' => 'user',
        'password' => Hash::make('my-existing-password'),
    ]);
    $originalHash = $creator->password;

    $app = EducatorApplication::create([
        'name' => 'Existing Edu',
        'email' => 'existing.edu@example.com',
        'phone' => '+2348000000000',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)->post(route('admin.educator-applications.approve', $app))->assertRedirect();

    $creator->refresh();

    expect($creator->role)->toBe('creator')
        ->and($creator->password)->toBe($originalHash)
        ->and($creator->must_change_password)->toBeFalse();

    Mail::assertQueued(EducatorApplicationApproved::class, function (EducatorApplicationApproved $mail) {
        $html = $mail->render();

        return $mail->usedExistingPassword === true
            && $mail->temporaryPassword === null
            && str_contains($html, 'has not been changed')
            && str_contains($html, '/creator/login');
    });
});

test('application received email says applying does not grant access', function () {
    Mail::fake();

    Livewire::test(ApplicationForm::class)
        ->set('name', 'No Access Yet')
        ->set('email', 'no.access@example.com')
        ->set('phone', '+2348012345678')
        ->call('submit');

    Mail::assertQueued(EducatorApplicationReceived::class, function (EducatorApplicationReceived $mail) {
        return str_contains($mail->render(), 'does not grant access');
    });
});

test('the expired session page is friendly and branded', function () {
    $html = view('errors.419')->render();

    expect($html)
        ->toContain('Crescias')
        ->toContain('Your session has expired')
        ->toContain('Sign in again')
        ->toContain(route('creator.login'))
        ->toContain(route('admin.login'));
});
