<?php

use App\Livewire\Creator\Courses\CreateCourse;
use App\Livewire\Marketplace\Checkout;
use App\Models\Course;
use App\Models\Creators;
use App\Models\EducatorKycSubmission;
use App\Models\EducatorPayoutProfile;
use App\Models\User;
use Database\Seeders\CreatorTestAccountSeeder;
use Database\Seeders\FrenchLanguageSandboxCourseSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

function seedFrenchSandboxCourseForTest(): array
{
    Mail::fake();

    $admin = User::factory()->create([
        'name' => 'Sandbox Admin',
        'role' => 'admin',
        'is_primary_admin' => true,
    ]);

    app(CreatorTestAccountSeeder::class)->run();
    app(FrenchLanguageSandboxCourseSeeder::class)->run();

    $educator = User::where('email', CreatorTestAccountSeeder::EMAIL)->firstOrFail();
    $course = Course::where('slug', FrenchLanguageSandboxCourseSeeder::COURSE_SLUG)->firstOrFail();

    return [$admin, $educator, $course];
}

it('allows the test educator to create and manage courses without KYC or payout activation', function () {
    [, $educator, $course] = seedFrenchSandboxCourseForTest();

    $this->actingAs($educator)->get(route('creator.dashboard'))->assertOk();
    $this->actingAs($educator)->get(route('creator.courses.create'))->assertOk();
    $this->actingAs($educator)->get(route('creator.courses.edit', $course))->assertOk();

    Livewire::actingAs($educator)
        ->test(CreateCourse::class)
        ->set('name', 'Sandbox Course Creation Check')
        ->set('slug', 'sandbox-course-creation-check')
        ->set('description', 'A draft course created by the sandbox educator account.')
        ->set('price', '0')
        ->call('save')
        ->assertHasNoErrors();

    expect(Course::where('slug', 'sandbox-course-creation-check')
        ->where('creator_id', $course->creator_id)
        ->exists())->toBeTrue();
    expect(EducatorKycSubmission::where('creator_id', $course->creator_id)->exists())->toBeFalse();
    expect(EducatorPayoutProfile::where('creator_id', $course->creator_id)->exists())->toBeFalse();
});

it('publishes the moderated French course and lets a learner choose either independent price', function () {
    [, , $course] = seedFrenchSandboxCourseForTest();

    expect($course->isVisible())->toBeTrue()
        ->and($course->price_ngn)->toBe('5000.00')
        ->and($course->price_usd)->toBe('3.00')
        ->and(DB::table('careers')->where('id', $course->career_id)->value('name'))->toBe('Languages')
        ->and(DB::table('skills')->where('id', $course->skill_id)->value('name'))->toBe('French');

    $this->get(route('course.show', $course->slug))
        ->assertOk()
        ->assertSee($course->name);

    $learner = User::factory()->create(['role' => 'user']);

    Livewire::actingAs($learner)
        ->test(Checkout::class, ['course' => $course])
        ->assertSee('₦5,000.00')
        ->set('currency', 'USD')
        ->assertSee('$3.00');
});

it('allows a non-Nigerian educator to set USD pricing without saving NGN pricing', function () {
    [, $educator] = seedFrenchSandboxCourseForTest();
    $creator = Creators::where('user_id', $educator->id)->firstOrFail();
    $creator->update(['meta' => ['country' => 'US']]);

    Livewire::actingAs($educator)
        ->test(CreateCourse::class)
        ->set('name', 'USD Only Sandbox Course')
        ->set('slug', 'usd-only-sandbox-course')
        ->set('priceNgn', '5000')
        ->set('priceUsd', '3')
        ->call('save')
        ->assertHasNoErrors();

    $course = Course::where('slug', 'usd-only-sandbox-course')->firstOrFail();
    expect($course->price_ngn)->toBeNull()
        ->and($course->price_usd)->toBe('3.00')
        ->and($course->priceForCurrency('NGN'))->toBeNull()
        ->and($course->priceForCurrency('USD'))->toBe('3.00');
});
