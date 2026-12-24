<?php

test('branded 403 404 419 429 500 and 503 views do not expose exception details', function () {
    foreach ([403, 404, 419, 429, 500, 503] as $status) {
        $html = view('errors.'.$status)->render();
        expect($html)->not->toContain('Stack trace')
            ->and($html)->not->toContain('SQLSTATE');
        if ($status === 419) {
            expect($html)->toContain('Your session has expired');
        } else {
            expect($html)->toContain((string) $status);
        }
    }
});
