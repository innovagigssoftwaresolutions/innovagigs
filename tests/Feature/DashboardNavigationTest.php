<?php

use App\Models\Creators;
use App\Models\User;

test('student navbar gear opens the existing settings menu', function () {
    $student = User::factory()->create(['role' => 'user']);
    $html = $this->actingAs($student)->get(route('dashboard'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-test="student-menu-button"')
        ->toContain('data-settings-gear')
        ->toContain(route('profile.edit'))
        ->toContain('Settings')
        ->not->toContain('fluxui.dev/img/demo/user.png');
});

test('creator navbar gear retains its profile and security destinations', function () {
    $creator = User::factory()->create(['role' => 'creator']);
    Creators::create([
        'user_id' => $creator->id,
        'name' => $creator->name,
        'email' => $creator->email,
    ]);

    $html = $this->actingAs($creator)->get(route('creator.dashboard'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-test="creator-menu-button"')
        ->toContain('data-test="creator-menu-button-mobile"')
        ->toContain('data-settings-gear')
        ->toContain(route('creator.profile'))
        ->toContain(route('creator.security'));
});

test('admin navbar gear retains its profile and settings destinations', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-test="admin-menu-button"')
        ->toContain('data-test="admin-menu-button-mobile"')
        ->toContain('data-settings-gear')
        ->toContain(route('admin.profile'))
        ->toContain(route('admin.settings'));
});
