<?php

namespace App\Support;

use App\Models\Course;
use Illuminate\Support\Str;

/**
 * Central SEO/social-sharing helpers.
 *
 * Public URLs and images are always generated against the configured
 * production domain so a WhatsApp/LinkedIn preview never points at a local
 * development host.
 */
class Seo
{
    public static function siteName(): string
    {
        return (string) config('crescias.site_name', 'Crescias');
    }

    public static function siteUrl(): string
    {
        return rtrim((string) config('crescias.site_url', 'https://crescias.com'), '/');
    }

    public static function url(string $path = ''): string
    {
        if ($path === '') {
            return self::siteUrl();
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        if (Str::startsWith($path, '//')) {
            return 'https:'.$path;
        }

        return self::siteUrl().'/'.ltrim($path, '/');
    }

    /**
     * Absolute HTTPS image URL with a safe Crescias fallback.
     */
    public static function image(?string $path): string
    {
        $fallback = (string) config('crescias.logo_url', 'https://crescias.com/assets/logos/logo-dark.png');

        if (! is_string($path) || trim($path) === '') {
            return $fallback;
        }

        $path = trim($path);

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        if (Str::startsWith($path, '//')) {
            return 'https:'.$path;
        }

        // Storage::url() commonly returns /storage/... in this application.
        return self::url($path);
    }

    /**
     * Strip HTML, decode entities and shorten a description for meta tags.
     */
    public static function description(?string $text, int $limit = 160, ?string $fallback = null): string
    {
        $fallback ??= (string) config('crescias.default_description');
        $clean = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        if ($clean === '') {
            return $fallback;
        }

        return Str::limit($clean, $limit, '…');
    }

    /**
     * Canonical URL for an arbitrary path, always on the production domain.
     */
    public static function canonical(string $path = ''): string
    {
        return self::url($path);
    }

    public static function courseUrl(Course $course): string
    {
        return self::url('/courses/'.$course->slug);
    }

    /**
     * Schema.org Course JSON-LD for an individually shared course.
     */
    public static function courseStructuredData(Course $course): array
    {
        $description = self::description($course->description, 300, (string) config('crescias.default_description'));
        $creatorName = $course->creator->name ?? 'Crescias Educator';
        $priceCurrency = $course->publicPriceCurrency();
        $price = $course->priceForCurrency($priceCurrency);

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Course',
            'name' => $course->name,
            'description' => $description,
            'url' => self::courseUrl($course),
            'image' => self::image($course->thumbnail),
            'provider' => [
                '@type' => 'Organization',
                'name' => self::siteName(),
                'url' => self::siteUrl(),
                'logo' => (string) config('crescias.logo_url'),
            ],
            'instructor' => [
                '@type' => 'Person',
                'name' => $creatorName,
            ],
            'offers' => [
                '@type' => 'Offer',
                'price' => number_format((float) ($price ?? 0), 2, '.', ''),
                'priceCurrency' => $priceCurrency,
                'availability' => 'https://schema.org/InStock',
                'url' => self::courseUrl($course),
            ],
        ];

        if ($course->review_count > 0 && $course->rating_avg !== null) {
            $data['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (string) round((float) $course->rating_avg, 1),
                'reviewCount' => (int) $course->review_count,
            ];
        }

        return $data;
    }
}
