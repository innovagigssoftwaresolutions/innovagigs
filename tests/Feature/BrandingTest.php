<?php

use App\Mail\AdminInvitation;
use App\Mail\EducatorApplicationApproved;
use App\Mail\EducatorApplicationReceived;
use App\Mail\EducatorApplicationRejected;
use App\Models\EducatorApplication;

test('customer-facing pages use Crescias branding', function () {
    foreach ([
        route('home'),
        route('why'),
        route('faq'),
        route('terms'),
        route('privacy'),
        route('educator'),
        route('organisations'),
        route('login'),
        route('register'),
        route('creator.login'),
    ] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertSee('Crescias', false)
            ->assertDontSee('Innovagigs', false);
    }
});

test('transactional email copy and subjects use Crescias branding', function () {
    $application = EducatorApplication::create([
        'name' => 'QA Applicant',
        'email' => 'qa-branding@example.test',
        'phone' => '+2348000000000',
        'status' => 'pending',
    ]);

    $mails = [
        new EducatorApplicationReceived($application),
        new EducatorApplicationApproved($application, 'temporary-password'),
        new EducatorApplicationRejected($application),
        new AdminInvitation('QA Admin', 'qa@example.test', route('admin.login'), 'temporary-password'),
    ];

    foreach ($mails as $mail) {
        expect($mail->envelope()->subject)->not->toContain('Innovagigs')
            ->and($mail->envelope()->subject)->toContain('Crescias');

        $html = $mail->render();
        expect($html)->toContain('Crescias')
            ->and($html)->not->toContain('Innovagigs');
    }
});
