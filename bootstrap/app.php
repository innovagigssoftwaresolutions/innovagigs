<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Laravel Cloud terminates TLS at the load balancer — trust proxies
        // so URL generation, secure cookies, and validation see HTTPS.
        $middleware->trustProxies(at: '*');
        $middleware->validateCsrfTokens(except: [
            'webhooks/bachs',
        ]);

        $middleware->alias([
            'creator' => \App\Http\Middleware\EnsureCreator::class,
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'not.suspended' => \App\Http\Middleware\EnsureNotSuspended::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response, \Throwable $e, \Illuminate\Http\Request $request) {
            $status = $response->getStatusCode();

            if (! in_array($status, [403, 404, 419, 429, 500, 503], true)) {
                return $response;
            }

            if ($request->expectsJson() && ! $request->header('X-Livewire')) {
                return response()->json([
                    'message' => match ($status) {
                        403 => 'You do not have permission to access this page.',
                        404 => 'The page you requested could not be found.',
                        419 => 'Your session has expired.',
                        429 => 'Too many requests. Please try again shortly.',
                        503 => 'The service is temporarily unavailable.',
                        default => 'Something went wrong.',
                    },
                ], $status);
            }

            if ($request->header('X-Livewire')) {
                if ($status === 419) {
                    return response()->view('errors.419', [], 419);
                }
                if ($status === 403) {
                    return response()->view('errors.403', [], 403);
                }
                if ($status >= 500) {
                    return response()->view('errors.500', [], 500);
                }
            }

            return response()->view('errors.' . $status, [], $status);
        });
    })->create();
