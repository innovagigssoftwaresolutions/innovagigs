<?php

use App\Mail\CresciasMail;
use App\Support\Seo;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Local-only developer tools
|--------------------------------------------------------------------------
| This file is loaded only when APP_ENV=local. It is never registered in
| production, so these previews are not publicly reachable.
*/

Route::get('dev/email-preview/{type?}', function (?string $type = 'welcome') {
    $samples = [
        'welcome' => new CresciasMail(
            mailSubject: 'Welcome to Crescias',
            recipientName: 'Ada Learner',
            heading: 'Welcome to Crescias',
            intro: 'Your account is ready. Crescias connects learners and creators through practical, accessible education.',
            details: ['Account' => 'ada@example.com', 'Next step' => 'Browse courses and start learning.'],
            actionText: 'Explore courses',
            actionUrl: Seo::url('/courses'),
            outro: ['You can manage your profile and security settings at any time.'],
            preheader: 'Your Crescias account is ready.',
            eyebrow: 'Welcome',
        ),
        'reset' => new CresciasMail(
            mailSubject: 'Reset your Crescias password',
            recipientName: 'Ada Learner',
            heading: 'Reset your password',
            intro: 'We received a request to reset the password for your Crescias account.',
            details: ['Account' => 'ada@example.com', 'Link expires' => '60 minutes'],
            actionText: 'Reset password',
            actionUrl: Seo::url('/reset-password/sample-token'),
            outro: ['If you did not request this, ignore this email.'],
            preheader: 'Choose a new password.',
            eyebrow: 'Account security',
        ),
        'approved' => new CresciasMail(
            mailSubject: 'Your course is approved and live',
            recipientName: 'Ada Creator',
            heading: 'Your course is live',
            intro: 'Good news — your course has been approved and is now publicly available on Crescias.',
            details: ['Course' => 'Practical Data Analysis', 'Approved' => now()->format('M d, Y H:i').' UTC', 'Status' => 'Published'],
            actionText: 'View your course',
            actionUrl: Seo::url('/courses/practical-data-analysis'),
            outro: ['Learners can now discover and enrol in your course.'],
            preheader: 'Your course has been approved.',
            eyebrow: 'Course moderation',
        ),
        'rejected' => new CresciasMail(
            mailSubject: 'Your course was not approved',
            recipientName: 'Ada Creator',
            heading: 'Course review decision',
            intro: 'After review, our moderation team could not approve the course in its current form.',
            details: ['Course' => 'Practical Data Analysis', 'Reason' => 'Please replace the unlicensed image and clarify the learning outcomes.', 'Status' => 'Rejected'],
            actionText: 'Edit and resubmit',
            actionUrl: Seo::url('/creator/courses/1/edit'),
            outro: ['Address the feedback and resubmit for another review.'],
            preheader: 'A moderation decision is available.',
            eyebrow: 'Course moderation',
        ),
        'changes' => new CresciasMail(
            mailSubject: 'Changes requested for your course',
            recipientName: 'Ada Creator',
            heading: 'Our team requested some changes',
            intro: 'The moderation team reviewed your course and would like a few changes before it can be approved.',
            details: ['Course' => 'Practical Data Analysis', 'Feedback' => 'Add learning objectives and fix the broken quiz question.', 'Status' => 'Changes requested'],
            actionText: 'Update your course',
            actionUrl: Seo::url('/creator/courses/1/edit'),
            outro: ['Submit again when you are ready.'],
            preheader: 'Changes were requested for your course.',
            eyebrow: 'Course moderation',
        ),
        'enrollment' => new CresciasMail(
            mailSubject: 'You are enrolled in Practical Data Analysis',
            recipientName: 'Ada Learner',
            heading: 'Your course access is confirmed',
            intro: 'You now have access to your new Crescias course. Your progress is saved as you learn.',
            details: ['Course' => 'Practical Data Analysis', 'Instructor' => 'Ada Creator', 'Price paid' => '₦25,000.00'],
            actionText: 'Start learning',
            actionUrl: Seo::url('/courses/practical-data-analysis'),
            outro: ['You can find this course in My Learning at any time.'],
            preheader: 'Your enrolment is confirmed.',
            eyebrow: 'Learning',
        ),
        'suspended' => new CresciasMail(
            mailSubject: 'Important update about your Crescias account',
            recipientName: 'Ada Learner',
            heading: 'Your account has been suspended',
            intro: 'Access to your account on Crescias has been temporarily suspended by our moderation team.',
            details: ['Account' => 'ada@example.com', 'Reason' => 'Suspicious activity.', 'Support' => Seo::url('/contact')],
            actionText: 'Contact support',
            actionUrl: Seo::url('/contact'),
            outro: ['If you believe this was a mistake, contact our support team.'],
            preheader: 'An important update about your account.',
            eyebrow: 'Account update',
        ),
    ];

    $selected = array_key_exists((string) $type, $samples) ? $type : 'welcome';

    return response($samples[$selected]->render())
        ->header('Content-Type', 'text/html; charset=UTF-8');
})->name('dev.email-preview');
