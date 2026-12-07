<?php

use App\Livewire\Creator\Tour;
use App\Models\Creators;
use App\Models\User;
use Livewire\Livewire;

function tourCreator(string $email): array
{
    $user = User::factory()->create(['email' => $email, 'role' => 'creator']);
    $profile = Creators::create([
        'user_id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
    ]);

    return [$user, $profile];
}

test('the educator tour opens for a first-time creator', function () {
    [$user] = tourCreator('tour.first@example.test');

    Livewire::actingAs($user)->test(Tour::class)
        ->assertSet('open', true)
        ->assertSet('step', 0)
        ->assertSee('How a Crescias course is structured')
        ->assertSee('Step 1 of 7');
});

test('the educator tour moves forward and back and finishes on the last step', function () {
    [$user, $profile] = tourCreator('tour.steps@example.test');

    $component = Livewire::actingAs($user)->test(Tour::class)
        ->call('next')
        ->assertSet('step', 1)
        ->call('back')
        ->assertSet('step', 0);

    foreach (range(1, 6) as $ignored) {
        $component->call('next');
    }

    $component->assertSet('step', 6)
        ->assertSee('Preview, then publish')
        ->call('next')
        ->assertSet('open', false);

    expect($profile->fresh()->meta['tour_completed_at'] ?? null)->not->toBeNull();
});

test('skipping the educator tour is remembered and restart reopens it', function () {
    [$user, $profile] = tourCreator('tour.skip@example.test');

    Livewire::actingAs($user)->test(Tour::class)
        ->call('skip')
        ->assertSet('open', false);

    expect($profile->fresh()->meta['tour_skipped_at'] ?? null)->not->toBeNull();

    Livewire::actingAs($user)->test(Tour::class)
        ->assertSet('open', false)
        ->call('restart')
        ->assertSet('open', true)
        ->assertSet('step', 0);

    expect($profile->fresh()->meta)->not->toHaveKey('tour_skipped_at');
});

test('the creator dashboard exposes a way to start the tour', function () {
    [$user] = tourCreator('tour.dashboard@example.test');

    $this->actingAs($user)
        ->get(route('creator.dashboard'))
        ->assertOk()
        ->assertSee('Take the tour')
        ->assertSee('Replay the tour');
});
