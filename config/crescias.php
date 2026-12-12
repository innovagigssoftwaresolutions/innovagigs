<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Public brand settings
    |--------------------------------------------------------------------------
    | The production domain is used for canonical URLs, social sharing images
    | and email links. Local APP_URL is intentionally not used for public
    | metadata: shared links must always point at the real Crescias site.
    */
    'site_name' => env('CRESCIAS_SITE_NAME', 'Crescias'),
    'site_url' => rtrim((string) env('CRESCIAS_SITE_URL', 'https://crescias.com'), '/'),

    'logo_url' => env('CRESCIAS_LOGO_URL', 'https://crescias.com/assets/logos/logo-dark.png'),
    'logo_path' => public_path('assets/logos/logo-dark.png'),
    'favicon_url' => env('CRESCIAS_FAVICON_URL', 'https://crescias.com/assets/logos/favicon.png'),

    'support_url' => env('CRESCIAS_SUPPORT_URL', 'https://crescias.com/contact'),
    // Optional. Never shown unless configured by the site owner.
    'support_email' => env('CRESCIAS_SUPPORT_EMAIL'),
    // Optional override for admin event notifications. When empty, every
    // active administrator account receives admin alerts.
    'admin_notification_email' => env('CRESCIAS_ADMIN_EMAIL'),

    'default_title' => 'Crescias – Learn, Create and Grow.',
    'default_description' => 'Crescias is a learning platform connecting learners and creators through practical knowledge and accessible education. Explore structured courses, learn at your own pace and grow your skills.',

    'social' => [
        'x' => env('CRESCIAS_X_URL', 'https://x.com/innovagigs'),
        'linkedin' => env('CRESCIAS_LINKEDIN_URL', 'https://www.linkedin.com/company/innovagigs/'),
        'instagram' => env('CRESCIAS_INSTAGRAM_URL', 'https://www.instagram.com/crescias_learning'),
    ],

    'company_description' => 'Crescias is a learning platform connecting learners and creators through practical knowledge and accessible education.',
];
