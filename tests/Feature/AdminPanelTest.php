<?php

use App\Livewire\Admin\Administrators\Index;
use App\Livewire\Admin\Users\Show;
use App\Models\Course;
use App\Models\CourseReviews;
use App\Models\Creators;
use App\Models\EducatorApplication;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

test('guest is sent to branded admin login', function () {
    $this->get('/admin')->assertRedirect(route('admin.login'));
    $this->get('/admin/login')->assertOk();
});

test('customer and creator cannot access admin area', function () {
    $customer = User::factory()->create(['role' => 'user']);
    $creator = User::factory()->create(['role' => 'creator']);

    $this->actingAs($customer)->get('/admin')->assertForbidden();
    $this->actingAs($creator)->get('/admin')->assertForbidden();
    $this->actingAs($customer)->get('/admin/users')->assertForbidden();
});

test('admin can open dashboard and all index pages', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    foreach (['/admin', '/admin/users', '/admin/creators', '/admin/courses', '/admin/purchases', '/admin/reviews', '/admin/administrators', '/admin/educator-applications', '/admin/profile', '/admin/settings'] as $uri) {
        $this->actingAs($admin)->get($uri)->assertOk();
    }
});

test('educator application pages use the admin workspace', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $app = EducatorApplication::create(['name' => 'QA Applicant', 'email' => 'qa-applicant-'.uniqid().'@example.com', 'phone' => '+2348000000000', 'status' => 'pending']);

    $this->actingAs($admin)->get('/admin/educator-applications')
        ->assertOk()
        ->assertSee('Crescias', false)
        ->assertSee('ADMIN', false);

    $this->actingAs($admin)->get('/admin/educator-applications/'.$app->id)->assertOk();
});

test('suspended user cannot log in', function () {
    $user = User::factory()->create(['role' => 'user', 'suspended_at' => now(), 'suspension_reason' => 'qa']);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('suspended session is blocked from protected routes', function () {
    $user = User::factory()->create(['role' => 'user', 'suspended_at' => now()]);

    $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
    $this->assertGuest();
});

test('admin can suspend and unsuspend a customer', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->create(['role' => 'user']);

    Livewire::actingAs($admin)
        ->test(Show::class, ['user' => $customer->id])
        ->set('suspendReason', 'QA check')
        ->call('suspend');

    expect($customer->fresh()->suspended_at)->not->toBeNull();

    // Suspended customer is locked out of creator + learner areas.
    $this->actingAs($customer->fresh())->get('/creator')->assertRedirect(route('creator.login'));

    Livewire::actingAs($admin)
        ->test(Show::class, ['user' => $customer->id])
        ->call('unsuspend');

    expect($customer->fresh()->suspended_at)->toBeNull();
});

test('primary admin is protected', function () {
    $primary = User::factory()->create(['role' => 'admin', 'is_primary_admin' => true]);
    $admin = User::factory()->create(['role' => 'admin']);

    Livewire::actingAs($admin)
        ->test(Show::class, ['user' => $primary->id])
        ->set('suspendReason', 'x')
        ->call('suspend')
        ->assertHasErrors('suspendReason');

    expect($primary->fresh()->suspended_at)->toBeNull();

    Livewire::actingAs($admin)
        ->test(Index::class)
        ->call('demote', $primary->id);

    expect($primary->fresh()->role)->toBe('admin');
});

test('creator suspension can include content, and unsuspend restores only auto-suspended content', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $creatorUser = User::factory()->create(['role' => 'creator']);
    $creator = Creators::create(['user_id' => $creatorUser->id, 'name' => 'QA Creator', 'email' => $creatorUser->email]);

    $courseA = Course::create(['creator_id' => $creator->id, 'name' => 'QA Course A', 'slug' => 'qa-course-a-'.uniqid(), 'published' => true]);
    $courseB = Course::create(['creator_id' => $creator->id, 'name' => 'QA Course B', 'slug' => 'qa-course-b-'.uniqid(), 'published' => true]);
    // Independently suspended content must never be auto-republished.
    $courseB->forceFill(['suspended_at' => now(), 'suspension_reason' => 'Content moderation: copyright'])->save();

    Livewire::actingAs($admin)
        ->test(App\Livewire\Admin\Creators\Show::class, ['creator' => $creator])
        ->set('suspendReason', 'QA violation')
        ->set('suspendContent', true)
        ->call('suspend');

    expect($creatorUser->fresh()->suspended_at)->not->toBeNull();
    expect($courseA->fresh()->suspended_at)->not->toBeNull();
    // Creator-only choice respected on a second pass: courseB keeps its own reason.
    expect($courseB->fresh()->suspension_reason)->toBe('Content moderation: copyright');

    Livewire::actingAs($admin)
        ->test(App\Livewire\Admin\Creators\Show::class, ['creator' => $creator])
        ->set('restoreContent', true)
        ->call('unsuspend');

    expect($creatorUser->fresh()->suspended_at)->toBeNull();
    expect($courseA->fresh()->suspended_at)->toBeNull();
    expect($courseB->fresh()->suspended_at)->not->toBeNull();
});

test('course suspend and restore round-trip', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $creatorUser = User::factory()->create(['role' => 'creator']);
    $creator = Creators::create(['user_id' => $creatorUser->id, 'name' => 'QA Creator 2', 'email' => $creatorUser->email]);
    $course = Course::create(['creator_id' => $creator->id, 'name' => 'QA Course C', 'slug' => 'qa-course-c-'.uniqid(), 'published' => true]);

    Livewire::actingAs($admin)
        ->test(App\Livewire\Admin\Courses\Show::class, ['course' => $course])
        ->set('suspendReason', 'QA moderation')
        ->call('suspend');

    expect($course->fresh()->suspended_at)->not->toBeNull();
    expect($course->fresh()->isVisible())->toBeFalse();

    Livewire::actingAs($admin)
        ->test(App\Livewire\Admin\Courses\Show::class, ['course' => $course])
        ->call('restore');

    expect($course->fresh()->suspended_at)->toBeNull();
});

test('review hide and unhide round-trip', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $creatorUser = User::factory()->create(['role' => 'creator']);
    $creator = Creators::create(['user_id' => $creatorUser->id, 'name' => 'QA Creator 3', 'email' => $creatorUser->email]);
    $course = Course::create(['creator_id' => $creator->id, 'name' => 'QA Course D', 'slug' => 'qa-course-d-'.uniqid(), 'published' => true]);
    $learner = User::factory()->create(['role' => 'user']);
    $review = CourseReviews::create(['course_id' => $course->id, 'user_id' => $learner->id, 'rating' => 2, 'review' => 'QA review']);

    Livewire::actingAs($admin)
        ->test(App\Livewire\Admin\Reviews\Index::class)
        ->call('startHide', $review->id)
        ->set('hideReason', 'QA spam')
        ->call('hide');

    expect($review->fresh()->hidden_at)->not->toBeNull();

    Livewire::actingAs($admin)
        ->test(App\Livewire\Admin\Reviews\Index::class)
        ->call('unhide', $review->id);

    expect($review->fresh()->hidden_at)->toBeNull();
});

test('purchases page renders enrollments with raw string timestamps', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $creatorUser = User::factory()->create(['role' => 'creator']);
    $creator = Creators::create(['user_id' => $creatorUser->id, 'name' => 'QA Creator 4', 'email' => $creatorUser->email]);
    $course = Course::create(['creator_id' => $creator->id, 'name' => 'QA Course E', 'slug' => 'qa-course-e-'.uniqid(), 'published' => true]);
    $learner = User::factory()->create(['role' => 'user']);

    // Dates stored as raw strings (no Carbon) — previously crashed format() calls.
    Enrollment::create([
        'user_id' => $learner->id,
        'course_id' => $course->id,
        'purchased_at' => '2026-09-01 10:00:00',
        'price_paid' => 5000,
        'active' => true,
    ]);

    $this->actingAs($admin)->get('/admin/purchases')->assertOk();
    $this->actingAs($creatorUser)->get('/creator/purchases')->assertOk();
    $this->actingAs($creatorUser)->get('/creator/income')->assertOk();
});

test('admin sales reporting keeps gateway environments and currencies separate', function () {
    Cache::forget('admin:dashboard:v2');
    $admin = User::factory()->create(['role' => 'admin']);
    $creatorUser = User::factory()->create(['role' => 'creator']);
    $creator = Creators::create([
        'user_id' => $creatorUser->id,
        'name' => 'Finance QA Creator',
        'email' => $creatorUser->email,
    ]);
    $course = Course::create([
        'creator_id' => $creator->id,
        'name' => 'Finance QA Course',
        'slug' => 'finance-qa-course-'.uniqid(),
        'published' => true,
    ]);
    $student = User::factory()->create();

    foreach ([
        ['sandbox', 'USD', '100.00'],
        ['live', 'NGN', '5000.00'],
    ] as [$environment, $currency, $amount]) {
        Payment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'creator_id' => $creator->id,
            'internal_reference' => 'CRS-ADMIN-'.strtoupper($environment),
            'status' => Payment::SUCCESSFUL,
            'currency' => $currency,
            'gateway_environment' => $environment,
            'gross_amount' => $amount,
            'settlement_amount' => $amount,
            'settlement_currency' => $currency,
            'commission_percentage' => '20.0000',
        ]);
    }

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk()
        ->assertSee('Sandbox · USD')
        ->assertSee('Live · NGN')
        ->assertSee('$100.00')
        ->assertSee('₦5,000.00');

    $this->actingAs($admin)
        ->get('/admin/purchases')
        ->assertOk()
        ->assertSee('Sandbox · USD')
        ->assertSee('Live · NGN')
        ->assertSee('$100.00')
        ->assertSee('₦5,000.00');
});
