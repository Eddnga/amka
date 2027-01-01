<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** role:production,cashier ─► those roles and admins. Switched-off accounts are signed out. */
class Role
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (! $user->active) {
            auth()->logout();

            return redirect()->route('admin.login')->withErrors(['email' => 'This account is switched off.']);
        }
        abort_unless($roles === [] || $user->can_do(...$roles), 403);

        return $next($request);
    }
}
