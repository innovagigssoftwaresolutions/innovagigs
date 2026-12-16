<?php

namespace App\Observers;

use App\Models\Creators;
use Illuminate\Support\Facades\Cache;

/** Educator create/update affects homepage educators + browse filter. */
class CreatorsObserver
{
    public function saved(Creators $creator): void
    {
        Cache::forget('home:educators');
        Cache::forget('home:counts');
        Cache::forget('browse:educators');
        Cache::forget('home:top_rated');
        Cache::forget('home:latest');
        Cache::forget('home:most_purchased');
    }

    public function deleted(Creators $creator): void
    {
        Cache::forget('home:educators');
        Cache::forget('home:counts');
        Cache::forget('browse:educators');
        Cache::forget('home:top_rated');
        Cache::forget('home:latest');
        Cache::forget('home:most_purchased');
    }
}
