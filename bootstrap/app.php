<?php

use App\Support\StockShort;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // The browser setup page works before the database exists (no sessions)
        then: fn () => Illuminate\Support\Facades\Route::group([], base_path('routes/setup.php')),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.home'));
        $middleware->alias(['role' => \App\Http\Middleware\Role::class]);
        // The Unsubscribe button inside Gmail has no form of ours; the secret link is the proof
        $middleware->validateCsrfTokens(except: ['newsletter/*']);
        $middleware->append([\App\Http\Middleware\SecurityHeaders::class, \App\Http\Middleware\CountVisit::class]);
        // The domain runs through Cloudflare (https://www.cloudflare.com/ips). Only its servers are believed when they say
        // who the visitor is; otherwise every customer would look like one person and share one order limit.
        $middleware->trustProxies(at: ['173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20',
            '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
            '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32'],
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Not enough stock is an answer for the person at the screen, not a crash
        $exceptions->dontReport(StockShort::class);
        $exceptions->render(fn (StockShort $e, Request $request) => $request->expectsJson()
            ? response()->json(['message' => $e->getMessage()], 422)
            : back()->withInput()->withErrors(['stock' => $e->getMessage()]));
    })->create();
