<?php

namespace App\Http\Middleware;

use App\Services\General\GeneralAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman /general hanya untuk owner yang login.
 */
class EnsureGeneralOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! GeneralAccess::allows($request->user())) {
            abort(403, 'Modul General hanya untuk owner.');
        }

        return $next($request);
    }
}
