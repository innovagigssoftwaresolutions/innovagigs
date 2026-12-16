<?php

use App\Models\Course;
use App\Models\CourseReviews;
use App\Models\Creators;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

function homepageCreator(string $email, string $name): Creators
{
    $user = User::factory()->create(['email' => $email, 'role' => 'creator', 'name' => $name]);

    return Creators::create([
        'user_id' => $user->id,
        'name' => $name,
        'email' => $email,
    ]);
}

function homepageCourse(Creators $creator, string $name, string $slug, array $attributes = []): Course
{
    return Course::create(array_merge([
        'creator_id' => $creator->id,
        'name' => $name,
        'slug' => $slug,
        'description' => $name . ' description',
        'price' => 5000,
        'published' => true,
    ], $attributes));
}

test('the homepage puts educator calls before organisations and exposes educator login', function () {
    Cache::flush();

    $creator = homepageCreator('home.order@example.test', 'Order Educator');
    homepageCourse($creator, 'Order Test Course', 'order-test-course');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('For educators', false)
        ->assertSee('For schools', false)
        ->assertSee('Login as an Educator')
        ->assertSee('Become an Educator')
        ->assertSee('Recently uploaded')
        ->assertSee('Most purchased')
        ->assertSee('Highest rated')
        ->assertSee(route('creator.login'), false);

    $html = $this->get(route('home'))->getContent();
    expect(strpos($html, 'For educators & creators'))->toBeLessThan(
        strpos($html, 'For schools & learning organisations')
    );
});

test('homepage hero keeps its calls to action and adds a student login link', function () {
    $html = $this->get(route('home'))->assertOk()->getContent();
    $heroStart = strpos($html, '<section class="grid lg:grid-cols-2');
    $heroEnd = strpos($html, '</section>', $heroStart);
    $hero = substr($html, $heroStart, $heroEnd - $heroStart);

    expect($hero)
        ->toContain('href="'.route('courses').'"')
        ->toContain('href="'.route('register').'"')
        ->toContain('href="'.route('login').'"')
        ->toContain('Explore courses')
        ->toContain('Get started free')
        ->toContain('>Login</a>')
        ->toContain('flex flex-wrap gap-3');

    $this->get(route('login'))->assertOk();
});

test('homepage discovery uses real published courses, active purchases and visible reviews', function () {
    Cache::flush();

    $creator = homepageCreator('home.creator@example.test', 'Home Educator');

    $recent = homepageCourse($creator, 'Brand New Course', 'brand-new-course');
    $popular = homepageCourse($creator, 'Popular Course', 'popular-course');
    $rated = homepageCourse($creator, 'Highly Rated Course', 'highly-rated-course');
    $inactiveOnly = homepageCourse($creator, 'Abandoned Course', 'abandoned-course');
    homepageCourse($creator, 'Hidden Draft Course', 'hidden-draft-course', ['published' => false]);

    $buyer = User::factory()->create(['role' => 'user']);
    Enrollment::create([
        'user_id' => $buyer->id,
        'course_id' => $popular->id,
        'price_paid' => 5000,
        'purchased_at' => now(),
        'active' => true,
    ]);
    Enrollment::create([
        'user_id' => $buyer->id,
        'course_id' => $inactiveOnly->id,
        'price_paid' => 5000,
        'purchased_at' => now(),
        'active' => false,
    ]);

    $reviewer = User::factory()->create(['role' => 'user']);
    CourseReviews::create([
        'course_id' => $rated->id,
        'user_id' => $reviewer->id,
        'rating' => 5,
        'review' => 'A genuinely useful course.',
    ]);
    CourseReviews::create([
        'course_id' => $recent->id,
        'user_id' => $reviewer->id,
        'rating' => 1,
        'review' => 'Hidden review that must not surface.',
        'hidden_at' => now(),
    ]);

    $html = $this->get(route('home'))->assertOk()->getContent();

    $mostPurchased = substr(
        $html,
        strpos($html, 'Most purchased'),
        strpos($html, 'Highest rated') - strpos($html, 'Most purchased')
    );
    $highestRated = substr(
        $html,
        strpos($html, 'Highest rated'),
        strpos($html, 'For educators & creators') - strpos($html, 'Highest rated')
    );

    expect($mostPurchased)->toContain('Popular Course')
        ->and($mostPurchased)->not->toContain('Abandoned Course')
        ->and($highestRated)->toContain('Highly Rated Course')
        ->and($highestRated)->not->toContain('Hidden review that must not surface')
        ->and($html)->not->toContain('Hidden Draft Course');
});
