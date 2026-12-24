<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Home routes — public marketplace pages
|--------------------------------------------------------------------------
| No authentication. Only published + non-suspended courses are ever
| surfaced here (enforced in each route/component).
*/

Route::get('/', function () {
    // Cached: homepage is the highest-traffic page and these sections only
    // change when courses/reviews/educators change (see CourseObserver,
    // CourseReviewsObserver, CreatorsObserver). 1h TTL, explicit invalidation.
    $topRated = \Illuminate\Support\Facades\Cache::remember('home:top_rated', 3600, function () {
        // Top rated: published courses with at least one review, ordered by
        // real average rating (then review count). Unrated courses excluded.
        return \App\Models\Course::visible()
            ->with([
                'creator:id,name,avatar,meta',
                'modules:id,course_id,published',
                'modules.lessons:id,module_id,published',
            ])
            ->withAvg(['reviews as reviews_avg_rating' => fn ($q) => $q->visible()], 'rating')
            ->withCount(['reviews as reviews_count' => fn ($q) => $q->visible()])
            ->whereHas('reviews', fn ($q) => $q->visible())
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('reviews_count')
            ->latest()
            ->take(3)
            ->get()
            ->map(fn ($c) => \App\Support\PublicCourse::toCard($c))
            ->toArray();
    });

    // Recently uploaded: newest published courses first.
    $latestCourses = \Illuminate\Support\Facades\Cache::remember('home:latest', 3600, function () {
        return \App\Models\Course::visible()
            ->with([
                'creator:id,name,avatar,meta',
                'modules:id,course_id,published',
                'modules.lessons:id,module_id,published',
            ])
            ->withAvg(['reviews as reviews_avg_rating' => fn ($q) => $q->visible()], 'rating')
            ->withCount(['reviews as reviews_count' => fn ($q) => $q->visible()])
            ->withCount(['enrollments as purchases_count' => fn ($q) => $q->where('active', true)])
            ->latest()
            ->take(6)
            ->get()
            ->map(fn ($c) => \App\Support\PublicCourse::toCard($c))
            ->toArray();
    });

    // Most purchased: only real, active enrolments count. Courses without a
    // purchase never appear in this section.
    $mostPurchased = \Illuminate\Support\Facades\Cache::remember('home:most_purchased', 3600, function () {
        return \App\Models\Course::visible()
            ->with([
                'creator:id,name,avatar,meta',
                'modules:id,course_id,published',
                'modules.lessons:id,module_id,published',
            ])
            ->withAvg(['reviews as reviews_avg_rating' => fn ($q) => $q->visible()], 'rating')
            ->withCount(['reviews as reviews_count' => fn ($q) => $q->visible()])
            ->withCount(['enrollments as purchases_count' => fn ($q) => $q->where('active', true)])
            ->whereHas('enrollments', fn ($q) => $q->where('active', true))
            ->orderByDesc('purchases_count')
            ->orderByDesc('reviews_avg_rating')
            ->latest()
            ->take(3)
            ->get()
            ->map(fn ($c) => \App\Support\PublicCourse::toCard($c))
            ->toArray();
    });

    $educators = \Illuminate\Support\Facades\Cache::remember('home:educators', 3600, function () {
        return \App\Models\Creators::whereHas('courses', fn ($q) => $q->visible())
            ->withCount(['courses' => fn ($q) => $q->visible()])
            ->take(3)
            ->get(['id', 'name', 'avatar', 'bio'])
            ->map(fn ($e) => [
                'name' => $e->name,
                'avatar' => $e->avatar,
                'bio' => $e->bio,
                'courses_count' => $e->courses_count,
            ])
            ->toArray();
    });

    $counts = \Illuminate\Support\Facades\Cache::remember('home:counts', 3600, function () {
        return [
            'courses' => \App\Models\Course::visible()->count(),
            'educators' => \App\Models\Creators::whereHas('courses', fn ($q) => $q->visible())->count(),
        ];
    });

    return view('welcome', [
        'courses' => $latestCourses,
        'mostPurchased' => $mostPurchased,
        'topRated' => $topRated,
        'educators' => $educators,
        'courseCount' => $counts['courses'],
        'educatorCount' => $counts['educators'],
    ]);
})->name('home');

Route::get('courses', \App\Livewire\Marketplace\Browse::class)->name('courses');
Route::get('courses/{slug}', \App\Livewire\Marketplace\CoursePage::class)->name('course.show');
// Free preview of the first three published lessons. Guests allowed; the
// controller + CoursePolicy::previewLesson refuse every other lesson.
Route::get('courses/{slug}/preview/{lessonSlug}', [\App\Http\Controllers\CoursePreviewController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('course.preview');

Route::view('why-choose-us', 'pages.why')->name('why');
Route::view('faq', 'pages.faq')->name('faq');
Route::view('terms', 'pages.terms')->name('terms');
Route::view('privacy', 'pages.privacy')->name('privacy');
Route::view('become-educator', 'pages.educator')->name('educator');
Route::view('become-educator/register', 'pages.educator-register')->name('educator.register');
Route::view('organisations', 'pages.organisations')->name('organisations');
Route::view('contact', 'pages.contact')->name('contact');

// Public sitemap: only indexable pages and approved, non-suspended courses.
Route::get('sitemap.xml', function () {
    $pages = [
        ['loc' => \App\Support\Seo::url('/'), 'changefreq' => 'daily', 'priority' => '1.0'],
        ['loc' => \App\Support\Seo::url('/courses'), 'changefreq' => 'daily', 'priority' => '0.9'],
        ['loc' => \App\Support\Seo::url('/why-choose-us'), 'changefreq' => 'monthly', 'priority' => '0.6'],
        ['loc' => \App\Support\Seo::url('/faq'), 'changefreq' => 'monthly', 'priority' => '0.6'],
        ['loc' => \App\Support\Seo::url('/become-educator'), 'changefreq' => 'monthly', 'priority' => '0.6'],
        ['loc' => \App\Support\Seo::url('/organisations'), 'changefreq' => 'monthly', 'priority' => '0.6'],
        ['loc' => \App\Support\Seo::url('/contact'), 'changefreq' => 'yearly', 'priority' => '0.5'],
        ['loc' => \App\Support\Seo::url('/terms'), 'changefreq' => 'yearly', 'priority' => '0.3'],
        ['loc' => \App\Support\Seo::url('/privacy'), 'changefreq' => 'yearly', 'priority' => '0.3'],
    ];

    $courses = \App\Models\Course::visible()
        ->latest('updated_at')
        ->get(['slug', 'updated_at'])
        ->map(fn ($course) => [
            'loc' => \App\Support\Seo::courseUrl($course),
            'lastmod' => $course->updated_at?->toAtomString(),
            'changefreq' => 'weekly',
            'priority' => '0.8',
        ])
        ->all();

    return response()
        ->view('sitemap', ['pages' => $pages, 'courses' => $courses])
        ->header('Content-Type', 'application/xml; charset=UTF-8');
})->name('sitemap');

// Buy entry: preserves purchase intent across login/register, then hands to checkout.
// Suspended courses are never purchasable.
Route::get('buy/{slug}', function ($slug, \Illuminate\Http\Request $request) {
    $course = \App\Models\Course::visible()->where('slug', $slug)->firstOrFail();
    $currency = strtoupper(trim((string) $request->query('currency', '')));
    $validCurrency = in_array($currency, ['NGN', 'USD'], true)
        && $course->priceForCurrency($currency) !== null;
    $checkoutUrl = route('checkout', [
        'course' => $course->slug,
        'currency' => $validCurrency ? $currency : null,
    ], false);

    if (auth()->check()) {
        return redirect()->to($checkoutUrl);
    }

    session(['checkout_after_auth' => $checkoutUrl]);

    return redirect()->route('login');
})->name('buy');
