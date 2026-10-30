<?php

use App\Livewire\Creator\Auth\CreatorLogin;
use App\Livewire\Creator\Courses\CourseBuilder;
use App\Livewire\Creator\Profile;
use App\Livewire\Creator\Security;
use App\Livewire\Educator\ApplicationForm;
use App\Livewire\Teach\LessonBuilder;
use App\Mail\EducatorApplicationApproved;
use App\Mail\EducatorApplicationReceived;
use App\Mail\EducatorApplicationRejected;
use App\Models\Course;
use App\Models\Creators;
use App\Models\EducatorApplication;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Livewire\Volt\Volt;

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
        ->set('phone', '+2348000000009')
        ->set('bio', 'Test bio')
        ->call('save')
        ->assertHasNoErrors();

    expect($creator->fresh()->name)->toBe('Renamed Creator');
    expect($creator->fresh()->email)->toBe('profile.edu@example.com');
    expect(Creators::where('email', 'profile.edu@example.com')->first()->phone)->toBe('+2348000000009');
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
        ->call('save')
        ->assertHasNoErrors();
    $video = $lesson->cells()->where('type', 'video')->first();
    expect($video)->not->toBeNull();
    expect($video->content['embed_url'] ?? '')->toContain('youtube');

    // Image upload
    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startAdd', 'image')
        ->set('imageUpload', UploadedFile::fake()->image('cover.jpg'))
        ->set('form.caption', 'A caption')
        ->call('save')
        ->assertHasNoErrors();
    expect($lesson->cells()->where('type', 'image')->exists())->toBeTrue();

    // File upload
    Livewire::actingAs($creator)->test(LessonBuilder::class, $params)
        ->call('startAdd', 'file')
        ->set('fileUpload', UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'))
        ->call('save')
        ->assertHasNoErrors();
    expect($lesson->cells()->where('type', 'file')->exists())->toBeTrue();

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

test('published course becomes visible on the public marketplace', function () {
    $creator = makeCreator('publish.edu@example.com');
    $profile = Creators::where('email', 'publish.edu@example.com')->first();
    $course = Course::create([
        'creator_id' => $profile->id, 'name' => 'Publish Me', 'slug' => 'publish-me-course',
        'description' => 'A full description.', 'thumbnail' => 'https://example.com/img.jpg',
        'published' => false,
    ]);
    $module = $course->modules()->create(['title' => 'M1', 'slug' => 'm1-pub', 'order' => 1, 'published' => true]);
    $lesson = $module->lessons()->create([
        'title' => 'L1', 'slug' => 'l1-pub', 'content_type' => 'text', 'order' => 1, 'published' => true,
    ]);
    $lesson->cells()->create(['type' => 'text', 'content' => ['html' => '<p>Hi</p>'], 'sort_order' => 1]);

    // Draft is hidden from the marketplace
    $this->get(route('courses'))->assertDontSee('Publish Me');

    Livewire::actingAs($creator)->test(CourseBuilder::class, ['course' => $course])
        ->call('publish');

    expect((bool) $course->fresh()->published)->toBeTrue();
    $this->get(route('courses'))->assertSee('Publish Me');
    $this->get(route('course.show', 'publish-me-course'))->assertOk()->assertSee('Publish Me');
});
