<?php

/*
|--------------------------------------------------------------------------
| Web routes — domain entry point
|--------------------------------------------------------------------------
| Responsibilities are separated per file; this file only loads them:
|   home.php    → public marketplace pages
|   user.php    → authenticated learner/customer workspace
|   creator.php → approved educator workspace
|   admin.php   → platform administration workspace
*/

require __DIR__.'/home.php';
require __DIR__.'/user.php';
require __DIR__.'/creator.php';
require __DIR__.'/admin.php';

// Local-only developer tooling (email previews). Never loaded in production.
if (app()->environment('local')) {
    require __DIR__.'/dev.php';
}
