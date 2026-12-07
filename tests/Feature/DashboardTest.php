<?php

use App\Models\Course;
use App\Models\Creators;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertStatus(200);
});

test('the learner dashboard shows continue learning and realistic recommendations', function () {
    $creatorUser = User::factory()->create(['role' => 'creator']);
    $creator = Creators::create([
        'user_id' => $creatorUser->id,
        'name' => 'Dashboard Educator',
        'email' => $creatorUser->email,
    ]);

    $enrolled = Course::create([
        'creator_id' => $creator->id,
        'name' => 'My Enrolled Course',
        'slug' => 'my-enrolled-course',
        'description' => 'A course in progress',
        'price' => 0,
        'published' => true,
    ]);
    $module = $enrolled->modules()->create([
        'title' => 'Module',
        'slug' => 'dashboard-module',
        'order' => 1,
        'published' => true,
    ]);
    Lesson::create([
        'module_id' => $module->id,
        'title' => 'Resume here',
        'slug' => 'resume-here',
        'content_type' => 'text',
        'order' => 1,
        'published' => true,
    ]);

    Course::create([
        'creator_id' => $creator->id,
        'name' => 'Suggested Course',
        'slug' => 'suggested-course',
        'description' => 'A course not yet enrolled in',
        'price' => 0,
        'published' => true,
    ]);

    $student = User::factory()->create(['role' => 'user']);
    Enrollment::create([
        'user_id' => $student->id,
        'course_id' => $enrolled->id,
        'price_paid' => 0,
        'purchased_at' => now(),
        'active' => true,
        'progress_percent' => 40,
    ]);

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Continue learning')
        ->assertSee('My Enrolled Course')
        ->assertSee('Recommended for you')
        ->assertSee('Suggested Course');
});