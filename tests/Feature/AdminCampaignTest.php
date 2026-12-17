<?php

use App\Jobs\SendCampaignRecipientJob;
use App\Livewire\Admin\Campaigns\Index;
use App\Mail\CampaignMail;
use App\Models\Creators;
use App\Models\EmailCampaign;
use App\Models\User;
use App\Support\CampaignHtml;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

test('only admins can open the email campaign page', function () {
    $student = User::factory()->create(['role' => 'user']);
    $this->actingAs($student)->get(route('admin.campaigns.index'))->assertForbidden();

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.campaigns.index'))->assertOk();
});

test('audience filtering categorizes students, creators, and excludes admins and ineligible accounts', function () {
    $admin = User::factory()->create(['name' => 'Admin Boss', 'role' => 'admin', 'email_verified_at' => now()]);
    $student = User::factory()->create(['name' => 'Ada Student', 'role' => 'user', 'email_verified_at' => now()]);
    $unverifiedStudent = User::factory()->create(['name' => 'Legacy Learner', 'role' => 'user', 'email_verified_at' => null]);
    $suspendedStudent = User::factory()->create(['name' => 'Suspended Learner', 'role' => 'user', 'email_verified_at' => now(), 'suspended_at' => now()]);
    $unsubscribedStudent = User::factory()->create(['name' => 'Unsubscribed Learner', 'role' => 'user', 'email_verified_at' => now(), 'marketing_unsubscribed_at' => now()]);

    $creator = User::factory()->create(['name' => 'Chidi Creator', 'role' => 'creator', 'email_verified_at' => now()]);
    $linkedCreatorUser = User::factory()->create(['name' => 'Profile Linked Educator', 'role' => 'user', 'email_verified_at' => now()]);
    Creators::create([
        'user_id' => $linkedCreatorUser->id,
        'name' => $linkedCreatorUser->name,
        'email' => $linkedCreatorUser->email,
    ]);

    // Students only (includes role='user' even when email_verified_at is null unless verifiedOnly is enabled)
    Livewire::actingAs($admin)->test(Index::class)
        ->set('audience', 'students')
        ->assertSee('Ada Student')
        ->assertSee('Legacy Learner')
        ->assertDontSee('Chidi Creator')
        ->assertDontSee('Profile Linked Educator')
        ->assertDontSee('Admin Boss')
        ->assertDontSee('Suspended Learner')
        ->assertDontSee('Unsubscribed Learner')
        ->set('verifiedOnly', true)
        ->assertSee('Ada Student')
        ->assertDontSee('Legacy Learner');

    // Creators only (must not include ordinary students)
    Livewire::actingAs($admin)->test(Index::class)
        ->set('audience', 'creators')
        ->assertSee('Chidi Creator')
        ->assertSee('Profile Linked Educator')
        ->assertDontSee('Ada Student')
        ->assertDontSee('Legacy Learner')
        ->assertDontSee('Admin Boss');

    // Both students and creators
    Livewire::actingAs($admin)->test(Index::class)
        ->set('audience', 'both')
        ->assertSee('Ada Student')
        ->assertSee('Legacy Learner')
        ->assertSee('Chidi Creator')
        ->assertSee('Profile Linked Educator')
        ->assertDontSee('Admin Boss')
        ->assertDontSee('Suspended Learner');
});

test('server-side search supports full name, partial name, email, and shows diagnostics for excluded matches', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    User::factory()->create(['name' => 'Olumide Adeyemi', 'email' => 'olumide@example.com', 'role' => 'user', 'email_verified_at' => now()]);
    User::factory()->create(['name' => 'Zainab Bello', 'email' => 'zainab.bello@example.com', 'role' => 'user', 'email_verified_at' => now()]);
    User::factory()->create(['name' => 'Perry Unverified', 'email' => 'perry@example.com', 'role' => 'user', 'email_verified_at' => null]);

    // Full name
    Livewire::actingAs($admin)->test(Index::class)
        ->set('audience', 'students')
        ->set('search', 'Olumide Adeyemi')
        ->assertSee('olumide@example.com')
        ->assertDontSee('zainab.bello@example.com');

    // Partial name
    Livewire::actingAs($admin)->test(Index::class)
        ->set('audience', 'students')
        ->set('search', 'Zain')
        ->assertSee('Zainab Bello')
        ->assertDontSee('Olumide Adeyemi');

    // Email search (also finds Perry with role='user' and null email_verified_at)
    Livewire::actingAs($admin)->test(Index::class)
        ->set('audience', 'students')
        ->set('search', 'perry@example.com')
        ->assertSee('Perry Unverified')
        ->assertDontSee('Zainab Bello');

    // Unverified diagnostic message appears when verifiedOnly is enabled
    Livewire::actingAs($admin)->test(Index::class)
        ->set('audience', 'students')
        ->set('verifiedOnly', true)
        ->set('search', 'Perry')
        ->assertSee('No matching users found.')
        ->assertSee('not verified yet');
});

test('selections persist across pagination, searches, and audience switches without duplicates', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    // Create 15 verified students so pagination (>12 per page) triggers
    $students = collect();
    for ($i = 1; $i <= 15; $i++) {
        $students->push(User::factory()->create([
            'name' => sprintf('Learner %02d', $i),
            'email' => "learner{$i}@example.com",
            'role' => 'user',
            'email_verified_at' => now(),
        ]));
    }
    $creator = User::factory()->create([
        'name' => 'Educator One',
        'email' => 'educator1@example.com',
        'role' => 'creator',
        'email_verified_at' => now(),
    ]);

    $component = Livewire::actingAs($admin)->test(Index::class)
        ->set('audience', 'students')
        // Select a user on page 1
        ->call('toggleRecipient', $students->first()->id)
        // Search for another user on page 2 and select them
        ->set('search', 'Learner 15')
        ->call('toggleRecipient', $students->last()->id)
        // Clear search and switch to creators to also pick a creator
        ->set('search', '')
        ->set('audience', 'creators')
        ->call('toggleRecipient', $creator->id);

    expect($component->instance()->recipientCount())->toBe(3);

    // Selecting all matching results across pagination for students (15 total) + creator (1) = 16 unique
    $component->set('audience', 'students')
        ->set('search', '')
        ->call('selectAllMatching');

    expect($component->instance()->recipientCount())->toBe(16);

    // Removing one recipient decreases count accurately
    $component->call('removeSelected', $students->first()->id);
    expect($component->instance()->recipientCount())->toBe(15);
});

test('three-stage workflow previews real template without sending and queues sanitized emails on confirm', function () {
    Queue::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $student = User::factory()->create([
        'name' => 'Ngozi Learner',
        'role' => 'user',
        'email_verified_at' => now(),
    ]);

    $component = Livewire::actingAs($admin)->test(Index::class)
        ->call('toggleRecipient', $student->id)
        ->call('goToCompose')
        ->assertSet('step', 2)
        ->assertSee('Enter your email subject')
        ->set('name', 'Spring Update')
        ->set('subject', 'New Crescias Courses')
        ->set('heading', '') // optional heading
        ->set('message', '<p>Hello <strong>learners</strong></p><script>alert(1)</script><p><a href="javascript:alert(2)">Bad</a> <a href="https://crescias.com/courses">Browse</a></p>')
        ->set('hasButton', true)
        ->set('buttonText', 'View Courses')
        ->set('buttonUrl', 'https://crescias.com/courses')
        ->call('previewEmail')
        ->assertHasNoErrors()
        ->assertSet('step', 3)
        ->assertSet('preview', true)
        ->assertSee('You are about to send this email to 1 recipient.')
        ->assertSee('New Crescias Courses');

    // Preview must NOT queue any jobs
    Queue::assertNothingPushed();

    // Back to edit preserves fields
    $component->call('backToEdit')
        ->assertSet('step', 2)
        ->assertSet('subject', 'New Crescias Courses');

    // Confirm and send queues the job and sanitizes XSS
    $component->call('previewEmail')
        ->call('sendCampaign')
        ->assertHasNoErrors()
        ->assertSet('step', 1);

    $campaign = EmailCampaign::firstOrFail();
    expect($campaign->recipient_count)->toBe(1)
        ->and($campaign->heading)->toBe('')
        ->and($campaign->message)->not->toContain('<script>')
        ->and($campaign->message)->not->toContain('javascript:')
        ->and($campaign->message)->toContain('https://crescias.com/courses');

    Queue::assertPushed(SendCampaignRecipientJob::class, 1);
});

test('campaign html sanitizer strips dangerous markup and renders email-safe html and plain text', function () {
    $dirty = '<h2 onclick="steal()">Welcome</h2><p>Read <a href="https://crescias.com" style="color:red">our guide</a> or <a href="javascript:void(0)">click</a>.</p><iframe src="https://evil.test"></iframe>';

    $clean = CampaignHtml::clean($dirty);
    expect($clean)->not->toContain('onclick')
        ->and($clean)->not->toContain('javascript:')
        ->and($clean)->not->toContain('<iframe')
        ->and($clean)->not->toContain('style="color:red"')
        ->and($clean)->toContain('href="https://crescias.com"');

    $emailHtml = CampaignHtml::toEmailHtml($clean);
    expect($emailHtml)->toContain('style="margin:24px 0 10px;')
        ->and($emailHtml)->toContain('https://crescias.com');

    $plain = CampaignHtml::toPlainText($clean);
    expect($plain)->toContain('Welcome')
        ->and($plain)->toContain('our guide (https://crescias.com)');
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

test('send job sends individual emails using crescias template and marks skipped recipients completed', function () {
    Mail::fake();

    $admin = User::factory()->create(['role' => 'admin']);
    $eligible = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
    $laterUnsubscribed = User::factory()->create(['role' => 'user', 'email_verified_at' => now(), 'marketing_unsubscribed_at' => now()]);

    $campaign = EmailCampaign::create([
        'created_by' => $admin->id,
        'name' => 'Job status test',
        'subject' => 'Hello learners',
        'heading' => '',
        'message' => '<p>Course update</p>',
        'audience' => 'students',
        'status' => 'sending',
        'recipient_count' => 2,
    ]);

    $r1 = $campaign->recipients()->create([
        'user_id' => $eligible->id,
        'email' => $eligible->email,
        'name' => $eligible->name,
        'status' => 'pending',
    ]);
    $r2 = $campaign->recipients()->create([
        'user_id' => $laterUnsubscribed->id,
        'email' => $laterUnsubscribed->email,
        'name' => $laterUnsubscribed->name,
        'status' => 'pending',
    ]);

    (new SendCampaignRecipientJob($r1))->handle();
    (new SendCampaignRecipientJob($r2))->handle();

    Mail::assertSent(CampaignMail::class, 1);
    Mail::assertSent(CampaignMail::class, fn (CampaignMail $mail) => $mail->hasTo($eligible->email));

    $campaign->refresh();
    expect($campaign->sent_count)->toBe(1)
        ->and($campaign->failed_count)->toBe(0)
        ->and($campaign->status)->toBe('completed')
        ->and($campaign->finished_at)->not->toBeNull();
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
