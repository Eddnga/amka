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
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Not enough stock is an answer for the person at the screen, not a crash
        $exceptions->dontReport(StockShort::class);
        $exceptions->render(fn (StockShort $e, Request $request) => $request->expectsJson()
            ? response()->json(['message' => $e->getMessage()], 422)
            : back()->withInput()->withErrors(['stock' => $e->getMessage()]));
    })->create();
