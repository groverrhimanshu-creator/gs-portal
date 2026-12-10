<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage in routes: ->middleware(EnsureRole::class . ':admin')
 * Also signs out accounts that the coordinator has deactivated.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['login' => 'This account is inactive. Please contact your coordinator.']);
        }

        // A temporary password must be replaced before anything else.
        if ($user->must_change_password && !$request->routeIs('password.force', 'password.force.update')) {
            return redirect()->route('password.force');
        }

        if (!in_array($user->role, $roles, true)) {
            abort(403, 'You do not have access to this page.');
        }

        return $next($request);
    }
}
