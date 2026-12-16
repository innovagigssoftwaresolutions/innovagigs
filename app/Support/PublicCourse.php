<?php

namespace App\Support;

use App\Models\Course;

/**
 * Maps a Course to the array shape expected by <x-learn.course-card :public="true" />.
 * Expects creator + modules.lessons eager-loaded where counts matter.
 */
class PublicCourse
{
    public static function toCard(Course $course): array
    {
        $lessons = $course->relationLoaded('modules')
            ? $course->modules->pluck('lessons')->flatten()->filter(fn ($l) => $l->published ?? true)
            : collect();
        $currency = $course->publicPriceCurrency();
        $price = $course->priceForCurrency($currency);

        return [
            'name' => $course->name,
            'slug' => $course->slug,
            'description' => $course->description,
            'thumbnail' => $course->thumbnail,
            'price' => $price !== null ? (float) $price : 0,
            'price_currency' => $currency,
            'version' => $course->version ?? '1.0',
            'level' => $course->meta['level'] ?? null,
            'creator_name' => $course->creator->name ?? 'Instructor',
            'creator_avatar' => $course->creator->avatar ?? null,
            'total_lessons' => $lessons->count(),
            // Real aggregates when the query used withAvg/withCount('reviews').
            'rating_avg' => isset($course->reviews_avg_rating) ? (float) $course->reviews_avg_rating : null,
            'reviews_count' => isset($course->reviews_count) ? (int) $course->reviews_count : 0,
            'purchases_count' => isset($course->purchases_count) ? (int) $course->purchases_count : 0,
        ];
    }

    public static function lessonCount(Course $course): int
    {
        return $course->modules()
            ->where('modules.published', true)
            ->join('lessons', 'lessons.module_id', '=', 'modules.id')
            ->where('lessons.published', true)
            ->count();
    }
}
