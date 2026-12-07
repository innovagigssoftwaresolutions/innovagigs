<?php

use App\Livewire\Teach\LessonBuilder;
use App\Models\Course;
use App\Models\Creators;
use App\Models\Lesson;
use App\Models\User;
use App\Services\BunnyStreamService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

const BUNNY_TEST_LIBRARY_ID = '12345';
const BUNNY_TEST_VIDEO_ID = 'a4d5d24b-7b6e-4e31-bb5a-8d244af90f19';

function configureFakeBunnyStream(): void
{
    config([
        'services.bunny_stream.library_id' => BUNNY_TEST_LIBRARY_ID,
        'services.bunny_stream.api_key' => 'fake-write-key',
        'services.bunny_stream.read_only_api_key' => 'fake-read-key',
        'services.bunny_stream.embed_token_key' => null,
    ]);
}

function bunnyLessonForCreator(string $email): array
{
    $creatorUser = User::factory()->create(['email' => $email, 'role' => 'creator']);
    $profile = Creators::create([
        'user_id' => $creatorUser->id,
        'name' => 'Video Test Educator',
        'email' => $creatorUser->email,
    ]);
    $course = Course::create([
        'creator_id' => $profile->id,
        'name' => 'Video upload test course',
        'slug' => 'bunny-test-' . str_replace(['@', '.'], '-', $email),
        'published' => false,
    ]);
    $module = $course->modules()->create([
        'title' => 'Module',
        'slug' => 'bunny-module-' . $creatorUser->id,
        'order' => 1,
        'published' => true,
    ]);
    $lesson = Lesson::create([
        'module_id' => $module->id,
        'title' => 'Lesson',
        'slug' => 'bunny-lesson-' . $creatorUser->id,
        'content_type' => 'text',
        'order' => 1,
        'published' => true,
    ]);

    return [$creatorUser, $course, $lesson];
}

test('Bunny Stream uses the write key for video creation and signs TUS with the documented digest', function () {
    configureFakeBunnyStream();
    Http::fake([
        'https://video.bunnycdn.com/library/12345/videos' => Http::response(['guid' => BUNNY_TEST_VIDEO_ID], 200),
        'https://video.bunnycdn.com/library/12345/videos/' . BUNNY_TEST_VIDEO_ID => Http::response([
            'guid' => BUNNY_TEST_VIDEO_ID,
            'videoLibraryId' => 12345,
            'status' => 3,
            'encodeProgress' => 41,
        ], 200),
    ]);

    $service = app(BunnyStreamService::class);
    expect($service->createVideo('French greetings'))->toBe(BUNNY_TEST_VIDEO_ID);

    $authorization = $service->uploadAuthorization(BUNNY_TEST_VIDEO_ID);
    $expected = hash(
        'sha256',
        BUNNY_TEST_LIBRARY_ID . 'fake-write-key' . $authorization['expirationTime'] . BUNNY_TEST_VIDEO_ID
    );

    expect($authorization['endpoint'])->toBe(BunnyStreamService::TUS_ENDPOINT)
        ->and($authorization['signature'])->toBe($expected)
        ->and($authorization)->not->toHaveKey('apiKey');

    expect($service->videoStatus(BUNNY_TEST_VIDEO_ID))->toMatchArray([
        'status' => 'processing',
        'progress' => 41,
    ]);

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request->hasHeader('AccessKey', 'fake-write-key'));
    Http::assertSent(fn (Request $request) => $request->method() === 'GET'
        && $request->hasHeader('AccessKey', 'fake-read-key'));
});

test('creator can create an authorized Bunny upload and store processing then ready status on the lesson cell', function () {
    configureFakeBunnyStream();
    $statusResponses = Http::sequence()
        ->push([
            'guid' => BUNNY_TEST_VIDEO_ID,
            'videoLibraryId' => 12345,
            'status' => 3,
            'encodeProgress' => 27,
        ])
        ->push([
            'guid' => BUNNY_TEST_VIDEO_ID,
            'videoLibraryId' => 12345,
            'status' => 4,
            'encodeProgress' => 100,
        ]);
    Http::fake([
        'https://video.bunnycdn.com/library/12345/videos' => Http::response(['guid' => BUNNY_TEST_VIDEO_ID], 200),
        'https://video.bunnycdn.com/library/12345/videos/' . BUNNY_TEST_VIDEO_ID => $statusResponses,
    ]);

    [$creator, $course, $lesson] = bunnyLessonForCreator('bunny.owner@example.test');
    $component = Livewire::actingAs($creator)->test(LessonBuilder::class, [
        'courseSlug' => $course->slug,
        'lessonSlug' => $lesson->slug,
    ]);

    $component->call('startAdd', 'video')
        ->set('form.provider', 'crescias_upload')
        ->set('form.title', 'Greetings in French')
        ->set('form.description', 'Listen to the phrases and repeat.')
        ->call('beginVideoUpload', 'greetings.mp4', 'video/mp4', 1048576, 1700000000000)
        ->assertHasNoErrors()
        ->assertSet('form.provider', 'crescias_upload')
        ->assertSet('form.video_id', BUNNY_TEST_VIDEO_ID)
        ->assertSet('form.status', 'created');

    $cell = $lesson->cells()->where('type', 'video')->firstOrFail();
    expect($cell->content['provider'])->toBe('bunny_stream')
        ->and($cell->content['title'])->toBe('Greetings in French')
        ->and($cell->content['file_fingerprint'])->toBe(hash('sha256', 'greetings.mp4|1048576|1700000000000'));

    $component->call('markVideoUploadComplete', BUNNY_TEST_VIDEO_ID)
        ->assertSet('form.status', 'processing')
        ->assertSet('form.encode_progress', 27);

    $component->call('refreshVideoStatus', BUNNY_TEST_VIDEO_ID)
        ->assertSet('form.status', 'ready')
        ->assertSet('form.encode_progress', 100);

    $component->call('save')->assertHasNoErrors();

    expect($cell->fresh()->content['status'])->toBe('ready')
        ->and($cell->fresh()->content['library_id'])->toBe(BUNNY_TEST_LIBRARY_ID)
        ->and($cell->fresh()->content['provider'])->toBe('bunny_stream');
});

test('Bunny Stream embed URL uses the native player and optional embed token without exposing its key', function () {
    configureFakeBunnyStream();
    config(['services.bunny_stream.embed_token_key' => 'fake-embed-token-key']);

    $url = app(BunnyStreamService::class)->embedUrl(BUNNY_TEST_LIBRARY_ID, BUNNY_TEST_VIDEO_ID);
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    expect($url)->toStartWith(
        'https://player.mediadelivery.net/embed/' . BUNNY_TEST_LIBRARY_ID . '/' . BUNNY_TEST_VIDEO_ID . '?'
    )->and($query['token'])->toBe(hash(
        'sha256',
        'fake-embed-token-key' . BUNNY_TEST_VIDEO_ID . $query['expires']
    ))->and($url)->not->toContain('fake-embed-token-key');
});

test('lesson editor offers Crescias video upload and protects it when configuration is absent', function () {
    config([
        'services.bunny_stream.library_id' => null,
        'services.bunny_stream.api_key' => null,
    ]);
    Http::fake();

    [$creator, $course, $lesson] = bunnyLessonForCreator('bunny-unconfigured@example.test');

    Livewire::actingAs($creator)->test(LessonBuilder::class, [
        'courseSlug' => $course->slug,
        'lessonSlug' => $lesson->slug,
    ])
        ->call('startAdd', 'video')
        ->set('form.provider', 'crescias_upload')
        ->assertSee('Upload Video')
        ->assertSee('Upload video to Crescias')
        ->assertSee('Video uploads are not configured on this Crescias environment yet.')
        ->assertDontSee('Bunny')
        ->call('beginVideoUpload', 'lesson.mp4', 'video/mp4', 1024, 1700000000000)
        ->assertHasErrors('bunnyUpload');

    Http::assertNothingSent();
});

test('student course overview can show an enrolled private development test course', function () {
    [$creator, $course, $lesson] = bunnyLessonForCreator('bunny-private-course@example.test');
    $course->update(['meta' => ['development_only' => true]]);
    $student = User::factory()->create(['role' => 'user']);
    \App\Models\Enrollment::create([
        'user_id' => $student->id,
        'course_id' => $course->id,
        'price_paid' => 0,
        'purchased_at' => now(),
        'active' => true,
    ]);

    $this->get(route('courses'))->assertDontSee($course->name);

    $this->actingAs($student)
        ->get(route('my-course', $course->slug))
        ->assertOk()
        ->assertSee($lesson->title);

    $unenrolled = User::factory()->create(['role' => 'user']);
    $this->actingAs($unenrolled)
        ->get(route('my-course', $course->slug))
        ->assertForbidden();
});

test('an enrolled learner can open a private course detail page to leave a review', function () {
    [$creator, $course] = bunnyLessonForCreator('bunny-private-review@example.test');
    $course->update(['meta' => ['development_only' => true]]);
    $student = User::factory()->create(['role' => 'user']);
    \App\Models\Enrollment::create([
        'user_id' => $student->id,
        'course_id' => $course->id,
        'price_paid' => 0,
        'purchased_at' => now(),
        'active' => true,
    ]);

    $this->actingAs($student)
        ->get(route('course.show', $course->slug))
        ->assertOk()
        ->assertSee('Ratings & reviews', false)
        ->assertSee('Leave a review');

    $this->actingAs($student)
        ->get(route('course.show', 'a-slug-that-does-not-exist'))
        ->assertNotFound();
});

test('admin can see the private Bunny test course in the course administration list', function () {
    [, $course] = bunnyLessonForCreator('bunny-admin-visible@example.test');
    $course->update(['meta' => ['development_only' => true]]);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.courses.index'))
        ->assertOk()
        ->assertSee($course->name)
        ->assertSee('Video Test Educator');
});

test('Bunny upload authorization is unavailable when server credentials are missing', function () {
    config([
        'services.bunny_stream.library_id' => null,
        'services.bunny_stream.api_key' => null,
    ]);

    expect(app(BunnyStreamService::class)->isConfigured())->toBeFalse();
});
