<?php

use App\Listeners\RecordUserLogin;
use App\Livewire\Admin\Courses\Show as AdminCourseShow;
use App\Livewire\Creator\Courses\CourseBuilder;
use App\Mail\CresciasMail;
use App\Models\Course;
use App\Models\Creators;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\CourseModeration;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/**
 * Create a user + creator profile pair for moderation tests.
 *
 * @return array{0: User, 1: Creators}
 */
function makeModerationCreator(string $email): array
{
    $user = User::factory()->create(['email' => $email]);

    $creator = Creators::create([
        'user_id' => $user->id,
        'name' => 'Creator '.$email,
        'email' => $email,
    ]);

    return [$user, $creator];
}

function makeModerationAdmin(string $email = 'moderator@example.com'): User
{
    $admin = User::factory()->create(['email' => $email]);
    $admin->forceFill(['role' => 'admin'])->save();

    return $admin->fresh();
}

/**
 * A complete course (module + lesson + text cell) so the submission
 * checklist passes and the content hash is meaningful.
 */
function makeModerationCourse(Creators $creator, array $attributes = []): Course
{
    $name = $attributes['name'] ?? 'Moderation Course '.Str::random(6);

    $course = Course::create(array_merge([
        'creator_id' => $creator->id,
        'name' => $name,
        'slug' => Str::slug($name).'-'.Str::random(5),
        'description' => 'A complete course description.',
        'price' => 15000,
        'published' => false,
    ], $attributes));

    $module = $course->modules()->create([
        'title' => 'Module One',
        'slug' => 'module-one-'.Str::random(6),
        'order' => 1,
        'published' => true,
    ]);

    $lesson = $module->lessons()->create([
        'title' => 'Lesson One',
        'slug' => 'lesson-one-'.Str::random(6),
        'content_type' => 'text',
        'order' => 1,
        'published' => true,
    ]);

    $lesson->cells()->create([
        'type' => 'text',
        'content' => ['html' => '<p>Practical lesson content.</p>'],
        'sort_order' => 1,
    ]);

    return $course->fresh();
}

test('creators submit for review and cannot publish directly', function () {
    Mail::fake();

    [$creator, $profile] = makeModerationCreator('submit.creator@example.com');
    $course = makeModerationCourse($profile);

    Livewire::actingAs($creator)
        ->test(CourseBuilder::class, ['course' => $course])
        ->call('publish');

    $course->refresh();

    expect($course->published)->toBeFalse()
        ->and($course->moderation_status)->toBe(Course::STATUS_PENDING_REVIEW)
        ->and($course->submitted_at)->not->toBeNull()
        ->and($course->isVisible())->toBeFalse();

    // The course is in the queue, not on the public marketplace.
    $this->get(route('courses'))->assertDontSee($course->name);

    // Creator gets a submission receipt, not an approval.
    Mail::assertQueued(CresciasMail::class, function (CresciasMail $mail) use ($creator) {
        return $mail->hasTo($creator->email)
            && $mail->mailSubject === 'Your course was submitted for review'
            && $mail->afterCommit === true;
    });
    Mail::assertNotQueued(CresciasMail::class, fn (CresciasMail $mail) => $mail->mailSubject === 'Your course is approved and live');
});

test('creators cannot submit another creators course', function () {
    [$intruder] = makeModerationCreator('intruder.creator@example.com');
    [, $ownerProfile] = makeModerationCreator('owner.creator@example.com');
    $course = makeModerationCourse($ownerProfile);

    expect(fn () => app(CourseModeration::class)->submit($course, $intruder))
        ->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);

    expect($course->fresh()->moderation_status)->toBe(Course::STATUS_DRAFT);
});

test('editing a course while it is pending cancels the submission', function () {
    Mail::fake();

    [$creator, $profile] = makeModerationCreator('edit.pending@example.com');
    $course = makeModerationCourse($profile);

    app(CourseModeration::class)->submit($course, $creator);
    expect($course->fresh()->moderation_status)->toBe(Course::STATUS_PENDING_REVIEW);

    // Any curriculum edit means an administrator would be reviewing stale
    // content, so the submission is returned to draft.
    $course->modules()->create([
        'title' => 'Late Addition',
        'slug' => 'late-addition-'.Str::random(6),
        'order' => 2,
        'published' => true,
    ]);

    $course->refresh();

    expect($course->moderation_status)->toBe(Course::STATUS_DRAFT)
        ->and($course->submitted_at)->toBeNull()
        ->and($course->published)->toBeFalse();
});

test('admin approval publishes the course, records the reviewer and notifies the creator', function () {
    Mail::fake();

    [$creator, $profile] = makeModerationCreator('approve.creator@example.com');
    $admin = makeModerationAdmin('approver@example.com');
    $course = makeModerationCourse($profile);

    app(CourseModeration::class)->submit($course, $creator);
    app(CourseModeration::class)->approve($course->fresh(), $admin);

    $course->refresh();

    expect($course->published)->toBeTrue()
        ->and($course->moderation_status)->toBe(Course::STATUS_PUBLISHED)
        ->and($course->approved_at)->not->toBeNull()
        ->and($course->reviewed_at)->not->toBeNull()
        ->and($course->reviewed_by)->toBe($admin->id)
        ->and($course->content_hash)->toHaveLength(64)
        ->and($course->isVisible())->toBeTrue();

    $this->get(route('courses'))->assertSee($course->name);
    $this->get(route('course.show', $course->slug))->assertOk()->assertSee($course->name);

    Mail::assertQueued(CresciasMail::class, function (CresciasMail $mail) use ($creator, $course) {
        return $mail->hasTo($creator->email)
            && $mail->mailSubject === 'Your course is approved and live'
            && str_contains($mail->intro, 'approved');
    });
});

test('admin rejection requires a reason, keeps the course private and allows resubmission', function () {
    Mail::fake();

    [$creator, $profile] = makeModerationCreator('reject.creator@example.com');
    $admin = makeModerationAdmin('rejecter@example.com');
    $course = makeModerationCourse($profile);

    app(CourseModeration::class)->submit($course, $creator);

    expect(fn () => app(CourseModeration::class)->reject($course->fresh(), $admin, '   '))
        ->toThrow(ValidationException::class);

    app(CourseModeration::class)->reject($course->fresh(), $admin, 'Please add learning objectives.');

    $course->refresh();

    expect($course->published)->toBeFalse()
        ->and($course->moderation_status)->toBe(Course::STATUS_REJECTED)
        ->and($course->rejection_reason)->toBe('Please add learning objectives.')
        ->and($course->isVisible())->toBeFalse();

    Mail::assertQueued(CresciasMail::class, fn (CresciasMail $mail) => $mail->mailSubject === 'Your course was not approved'
        && str_contains((string) $mail->intro, 'could not approve'));

    // The creator can revise and submit again.
    app(CourseModeration::class)->submit($course->fresh(), $creator);
    expect($course->fresh()->moderation_status)->toBe(Course::STATUS_PENDING_REVIEW);
});

test('admin change requests require feedback and keep the course private', function () {
    Mail::fake();

    [$creator, $profile] = makeModerationCreator('changes.creator@example.com');
    $admin = makeModerationAdmin('changes.admin@example.com');
    $course = makeModerationCourse($profile);

    app(CourseModeration::class)->submit($course, $creator);

    expect(fn () => app(CourseModeration::class)->requestChanges($course->fresh(), $admin, ''))
        ->toThrow(ValidationException::class);

    app(CourseModeration::class)->requestChanges($course->fresh(), $admin, 'Fix the broken quiz question.');

    $course->refresh();

    expect($course->moderation_status)->toBe(Course::STATUS_CHANGES_REQUESTED)
        ->and($course->moderation_note)->toBe('Fix the broken quiz question.')
        ->and($course->published)->toBeFalse()
        ->and($course->isVisible())->toBeFalse();

    Mail::assertQueued(CresciasMail::class, fn (CresciasMail $mail) => $mail->mailSubject === 'Changes requested for your course');
});

test('substantial edits to an approved course withdraw it from public discovery until reapproved', function () {
    Mail::fake();

    [$creator, $profile] = makeModerationCreator('edits.creator@example.com');
    $admin = makeModerationAdmin('edits.admin@example.com');
    $course = makeModerationCourse($profile);

    app(CourseModeration::class)->submit($course, $creator);
    app(CourseModeration::class)->approve($course->fresh(), $admin);

    expect($course->fresh()->isVisible())->toBeTrue();

    // An existing learner keeps access even after the course is withdrawn.
    $learner = User::factory()->create();
    $enrollment = Enrollment::create([
        'user_id' => $learner->id,
        'course_id' => $course->id,
        'active' => true,
        'price_paid' => 15000,
    ]);

    $course->update(['name' => 'Substantially Updated Course']);

    $course->refresh();

    expect($course->published)->toBeFalse()
        ->and($course->moderation_status)->toBe(Course::STATUS_UNPUBLISHED_CHANGES)
        ->and($course->isVisible())->toBeFalse()
        ->and($enrollment->fresh()->active)->toBeTrue()
        ->and(\App\Support\Entitlement::hasActiveEnrollment($learner, $course->id))->toBeTrue();

    $this->get(route('courses'))->assertDontSee('Substantially Updated Course');
});

test('a legacy published course without a baseline hash is withdrawn on its first edit', function () {
    [, $profile] = makeModerationCreator('legacy.creator@example.com');

    // A course created as published represents a row upgraded by the SQL
    // script: public and approved, but with no content_hash baseline because
    // the MySQL digest cannot match the PHP JSON fingerprint.
    $course = makeModerationCourse($profile, ['published' => true]);

    $course->forceFill([
        'published' => true,
        'moderation_status' => Course::STATUS_PUBLISHED,
        'content_hash' => null,
        'approved_at' => now(),
    ])->save();

    expect($course->fresh()->isVisible())->toBeTrue()
        ->and($course->fresh()->content_hash)->toBeNull();

    $course->update(['name' => 'Legacy Edited Course']);

    expect($course->fresh()->published)->toBeFalse()
        ->and($course->fresh()->moderation_status)->toBe(Course::STATUS_UNPUBLISHED_CHANGES)
        ->and($course->fresh()->isVisible())->toBeFalse();
});

test('an admin cannot approve a course linked to their own creator account', function () {
    Mail::fake();

    $admin = makeModerationAdmin('self.review@example.com');
    $profile = Creators::create([
        'user_id' => $admin->id,
        'name' => 'Self Reviewer',
        'email' => $admin->email,
    ]);
    $course = makeModerationCourse($profile);

    expect(fn () => app(CourseModeration::class)->approve($course, $admin))
        ->toThrow(ValidationException::class);

    expect($course->fresh()->published)->toBeFalse();
});

test('admin moderation actions are available in the course review screen', function () {
    Mail::fake();

    [$creator, $profile] = makeModerationCreator('screen.creator@example.com');
    $admin = makeModerationAdmin('screen.admin@example.com');
    $course = makeModerationCourse($profile);

    app(CourseModeration::class)->submit($course, $creator);

    Livewire::actingAs($admin)
        ->test(AdminCourseShow::class, ['course' => $course->fresh()])
        ->assertSee('Approve & publish')
        ->call('approve');

    expect($course->fresh()->isVisible())->toBeTrue();
});

test('admins can preview a pending course without enrolling and navigate every lesson', function () {
    Mail::fake();

    [$creator, $profile] = makeModerationCreator('preview.creator@example.com');
    $admin = makeModerationAdmin('preview.admin@example.com');
    $course = makeModerationCourse($profile);

    $lesson = $course->modules()->first()->lessons()->first();

    foreach ([
        ['heading', ['text' => 'A lesson heading', 'level' => 2]],
        ['code', ['language' => 'php', 'code' => 'echo "hello";']],
        ['link', ['title' => 'Useful resource', 'url' => 'https://example.com/resource', 'description' => 'Read more']],
        ['image', ['url' => 'https://cdn.example.com/lesson.png', 'alt' => 'A diagram']],
        ['file', ['url' => 'https://cdn.example.com/handout.pdf', 'display_name' => 'Handout.pdf', 'size' => 2048]],
        ['video', ['provider' => 'external', 'source' => 'youtube', 'embed_url' => 'https://www.youtube.com/embed/abc123', 'title' => 'Lesson video']],
    ] as $index => [$type, $content]) {
        $lesson->cells()->create([
            'type' => $type,
            'content' => $content,
            'sort_order' => $index + 2,
        ]);
    }

    $secondModule = $course->modules()->create([
        'title' => 'Module Two',
        'slug' => 'module-two-'.Str::random(6),
        'order' => 2,
        'published' => true,
    ]);
    $secondLesson = $secondModule->lessons()->create([
        'title' => 'Second Lesson',
        'slug' => 'second-lesson-'.Str::random(6),
        'content_type' => 'text',
        'order' => 1,
        'published' => true,
    ]);
    $secondLesson->cells()->create([
        'type' => 'text',
        'content' => ['html' => '<p>Second lesson body.</p>'],
        'sort_order' => 1,
    ]);

    app(CourseModeration::class)->submit($course->fresh(), $creator);

    $response = $this->actingAs($admin)
        ->get(route('admin.courses.preview', [$course, $lesson->slug]));

    $response->assertOk()
        ->assertSee('Practical lesson content.')
        ->assertSee('A lesson heading')
        ->assertSee('echo &quot;hello&quot;;', false)
        ->assertSee('Useful resource')
        ->assertSee('https://cdn.example.com/lesson.png')
        ->assertSee('Handout.pdf')
        ->assertSee('Lesson video')
        ->assertSee('Second Lesson');

    // Reviewer can hop to the next lesson without an enrolment row.
    $this->actingAs($admin)
        ->get(route('admin.courses.preview', [$course, $secondLesson->slug]))
        ->assertOk()
        ->assertSee('Second lesson body.');

    expect(Enrollment::where('course_id', $course->id)->count())->toBe(0);

    // Only administrators have this bypass.
    auth()->logout();
    $this->get(route('admin.courses.preview', [$course, $lesson->slug]))->assertRedirect();
});

test('pending courses are noindex and absent from the sitemap', function () {
    Mail::fake();

    [$creator, $profile] = makeModerationCreator('seo.creator@example.com');
    $course = makeModerationCourse($profile, ['name' => 'Private Pending Course']);
    app(CourseModeration::class)->submit($course, $creator);

    $this->actingAs($creator)
        ->get(route('course.show', $course->slug))
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

    $this->get(route('sitemap'))
        ->assertOk()
        ->assertDontSee($course->slug);

    // Guests are denied entirely.
    auth()->logout();
    $this->get(route('course.show', $course->slug))->assertForbidden();
});

test('published courses expose share metadata and structured data', function () {
    Mail::fake();

    [$creator, $profile] = makeModerationCreator('seo.published@example.com');
    $admin = makeModerationAdmin('seo.admin@example.com');
    $course = makeModerationCourse($profile, [
        'name' => 'Shareable SEO Course',
        'description' => 'Learn search-friendly course marketing.',
        'thumbnail' => 'https://cdn.example.com/course-cover.png',
    ]);

    app(CourseModeration::class)->submit($course, $creator);
    app(CourseModeration::class)->approve($course->fresh(), $admin);

    $response = $this->get(route('course.show', $course->slug));

    $response->assertOk()
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('rel="canonical" href="https://crescias.com/courses/'.$course->slug.'"', false)
        ->assertSee('property="og:title" content="Shareable SEO Course | Crescias"', false)
        ->assertSee('property="og:image" content="https://cdn.example.com/course-cover.png"', false)
        ->assertSee('name="twitter:card" content="summary_large_image"', false)
        ->assertSee('"@type":"Course"', false);
});

test('the homepage has the Crescias title and social metadata', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('<title>Crescias – Learn, Create and Grow.</title>', false)
        ->assertSee('property="og:site_name" content="Crescias"', false)
        ->assertSee('name="twitter:card" content="summary_large_image"', false)
        ->assertSee('"@type":"WebSite"', false);
});

test('the branded email template renders safely with the shared brand assets', function () {
    $mail = new CresciasMail(
        mailSubject: 'A branded test',
        recipientName: 'Ada <script>alert(1)</script>',
        heading: 'Welcome &amp; hello',
        intro: '<script>alert("xss")</script>Your account is ready.',
        details: ['Account' => 'ada@example.com'],
        actionText: 'Open Crescias',
        actionUrl: 'https://crescias.com/courses',
        outro: ['Manage your settings at any time.'],
        preheader: 'Branded preheader',
        eyebrow: 'Welcome',
    );

    $html = $mail->render();
    $text = view('emails.branded-text', [
        'recipientName' => $mail->recipientName,
        'heading' => $mail->heading,
        'intro' => $mail->intro,
        'details' => $mail->details,
        'actionText' => $mail->actionText,
        'actionUrl' => $mail->actionUrl,
        'outro' => $mail->outro,
        'preheader' => $mail->preheader,
        'eyebrow' => $mail->eyebrow,
    ])->render();

    expect($html)
        ->toContain('https://crescias.com/assets/logos/logo-dark.png')
        ->toContain('https://crescias.com')
        ->toContain('Contact &amp; support')
        ->toContain('https://x.com/crescias')
        ->toContain('https://www.linkedin.com/company/crescias')
        ->toContain('https://www.instagram.com/crescias')
        ->toContain((string) date('Y'))
        ->not->toContain('<script>alert("xss")</script>')
        ->toContain('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;');

    expect($text)
        ->toContain('Your account is ready.')
        ->toContain('https://crescias.com')
        ->toContain('Contact & support');
});

test('registration sends one branded welcome email', function () {
    Mail::fake();

    $user = app(\App\Actions\Fortify\CreateNewUser::class)->create([
        'name' => 'New Learner',
        'email' => 'new.learner@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect($user)->toBeInstanceOf(User::class);

    Mail::assertSent(CresciasMail::class, function (CresciasMail $mail) use ($user) {
        return $mail->hasTo($user->email)
            && $mail->mailSubject === 'Welcome to Crescias';
    });

    Mail::assertSentCount(1);
    Mail::assertNotQueued(CresciasMail::class);
});

test('a sign-in from a new IP sends one security alert', function () {
    Mail::fake();

    $user = User::factory()->create(['email' => 'returning@example.com']);
    $user->forceFill([
        'last_login_at' => now()->subDay(),
        'last_login_ip' => '10.10.10.10',
    ])->saveQuietly();

    app(RecordUserLogin::class)->handle(new Login('web', $user->fresh(), false));

    $user->refresh();

    expect($user->last_login_ip)->not->toBe('10.10.10.10');

    Mail::assertSent(CresciasMail::class, function (CresciasMail $mail) use ($user) {
        return $mail->hasTo($user->email)
            && $mail->mailSubject === 'New sign-in to your Crescias account';
    });
    Mail::assertSentCount(1);
    Mail::assertNotQueued(CresciasMail::class);
});

test('the email preview route is unavailable outside local development', function () {
    $this->get('/dev/email-preview/welcome')->assertNotFound();
});
