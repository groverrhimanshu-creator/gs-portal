<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Routes only the head coordinator may use. Usage: ->middleware(EnsureHead::class) */
class EnsureHead
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isHead(), 403, 'Only the head coordinator can do this.');

        return $next($request);
    }
}
