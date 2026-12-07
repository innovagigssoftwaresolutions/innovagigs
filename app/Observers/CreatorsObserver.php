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
    }

    public function deleted(Creators $creator): void
    {
        Cache::forget('home:educators');
        Cache::forget('home:counts');
        Cache::forget('browse:educators');
    }
}
