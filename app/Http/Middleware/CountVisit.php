<?php

namespace App\Http\Middleware;

use App\Support\Insights;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Counts a visit to the shop after the page has been sent, pages that do not exist included */
class CountVisit
{
    public function handle(Request $request, Closure $next): Response { return $next($request); }

    public function terminate(Request $request, Response $response): void
    {
        if (! $request->is('admin', 'admin/*', 'setup/*', 'up')) {
            Insights::track($request, $response);
        }
    }
}
