<?php

use App\Listeners\RecordUserLogin;
use App\Mail\CresciasMail;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Mail;

test('every successful sign-in sends one security notification immediately', function () {
    Mail::fake();

    $user = User::factory()->create(['role' => 'creator']);

    app(RecordUserLogin::class)->handle(new Login('web', $user, false));

    Mail::assertSentCount(1);
    Mail::assertSent(CresciasMail::class, function (CresciasMail $mail) use ($user) {
        $html = $mail->render();

        return $mail->hasTo($user->email)
            && $mail->mailSubject === 'New sign-in to your Crescias account'
            && str_contains($html, $user->name)
            && str_contains($html, 'Educator')
            && str_contains($html, 'If you do not recognise this activity');
    });
    Mail::assertNotQueued(CresciasMail::class);
});

test('a single sign-in event never sends duplicate security notifications', function () {
    Mail::fake();

    $user = User::factory()->create(['role' => 'user']);
    $event = new Login('web', $user, false);

    app(RecordUserLogin::class)->handle($event);
    app(RecordUserLogin::class)->handle($event);

    Mail::assertSentCount(1);
});

test('login notifications are sent to administrators too', function () {
    Mail::fake();

    $admin = User::factory()->create(['role' => 'admin']);

    app(RecordUserLogin::class)->handle(new Login('web', $admin, false));

    Mail::assertSent(CresciasMail::class, function (CresciasMail $mail) use ($admin) {
        return $mail->hasTo($admin->email)
            && str_contains($mail->render(), 'Administrator');
    });
});
