<?php

use App\Jobs\SendCampaignRecipientJob;
use App\Livewire\Admin\Campaigns\Index;
use App\Models\EmailCampaign;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

test('only admins can open the email campaign page', function () {
    $student = User::factory()->create(['role' => 'user']);
    $this->actingAs($student)->get(route('admin.campaigns.index'))->assertForbidden();

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.campaigns.index'))->assertOk();
});

test('campaign queues deduplicated eligible recipients and excludes unsubscribed accounts', function () {
    Queue::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $student = User::factory()->create([
        'role' => 'user',
        'email_verified_at' => now(),
        'marketing_unsubscribed_at' => null,
    ]);
    User::factory()->create([
        'role' => 'user',
        'email_verified_at' => now(),
        'marketing_unsubscribed_at' => now(),
    ]);
    $creator = User::factory()->create([
        'role' => 'creator',
        'email_verified_at' => now(),
    ]);

    Livewire::actingAs($admin)->test(Index::class)
        ->set('audience', 'both')
        ->set('selectAllFiltered', true)
        ->set('name', 'Platform update')
        ->set('subject', 'What is new')
        ->set('heading', 'Crescias update')
        ->set('message', 'A campaign message.')
        ->call('sendCampaign')
        ->assertHasNoErrors();

    $campaign = EmailCampaign::firstOrFail();
    expect($campaign->recipient_count)->toBe(2)
        ->and($campaign->recipients()->where('user_id', $student->id)->exists())->toBeTrue()
        ->and($campaign->recipients()->where('user_id', $creator->id)->exists())->toBeTrue();

    Queue::assertPushed(SendCampaignRecipientJob::class, 2);
});

test('failed campaign recipients can be retried and successful recipients are not queued twice', function () {
    Queue::fake();
    $admin = User::factory()->create(['role' => 'admin']);
    $student = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);

    $campaign = EmailCampaign::create([
        'created_by' => $admin->id,
        'name' => 'Retry test',
        'subject' => 'Retry test',
        'heading' => 'Retry',
        'message' => 'Message',
        'audience' => 'students',
        'status' => 'sending',
        'recipient_count' => 2,
        'sent_count' => 1,
        'failed_count' => 1,
    ]);
    $sent = $campaign->recipients()->create([
        'user_id' => $student->id,
        'email' => $student->email,
        'name' => $student->name,
        'status' => 'sent',
        'sent_at' => now(),
    ]);
    $failedUser = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
    $failed = $campaign->recipients()->create([
        'user_id' => $failedUser->id,
        'email' => $failedUser->email,
        'name' => $failedUser->name,
        'status' => 'failed',
    ]);

    Livewire::actingAs($admin)->test(Index::class)
        ->call('retryFailed', $campaign->id);

    $failed->refresh();
    $sent->refresh();
    expect($failed->status)->toBe('pending')
        ->and($sent->status)->toBe('sent');
    Queue::assertPushed(SendCampaignRecipientJob::class, 1);
});
