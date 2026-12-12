<?php

use App\Listeners\RecordUserLogin;
use App\Mail\CresciasMail;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Mail;

test('every successful sign-in queues one security notification', function () {
    Mail::fake();

    $user = User::factory()->create(['role' => 'creator']);

    app(RecordUserLogin::class)->handle(new Login('web', $user, false));

    Mail::assertQueuedCount(1);
    Mail::assertQueued(CresciasMail::class, function (CresciasMail $mail) use ($user) {
        $html = $mail->render();

        return $mail->hasTo($user->email)
            && $mail->mailSubject === 'New sign-in to your Crescias account'
            && $mail->afterCommit === true
            && str_contains($html, $user->name)
            && str_contains($html, 'Educator')
            && str_contains($html, 'If you do not recognise this activity');
    });
});

test('a single sign-in event never sends duplicate security notifications', function () {
    Mail::fake();

    $user = User::factory()->create(['role' => 'user']);
    $event = new Login('web', $user, false);

    app(RecordUserLogin::class)->handle($event);
    app(RecordUserLogin::class)->handle($event);

    Mail::assertQueuedCount(1);
});

test('login notifications are sent to administrators too', function () {
    Mail::fake();

    $admin = User::factory()->create(['role' => 'admin']);

    app(RecordUserLogin::class)->handle(new Login('web', $admin, false));

    Mail::assertQueued(CresciasMail::class, function (CresciasMail $mail) use ($admin) {
        return $mail->hasTo($admin->email)
            && str_contains($mail->render(), 'Administrator');
    });
});
