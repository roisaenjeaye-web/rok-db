<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auth ingest host -> API: header X-General-Token (atau Bearer).
 * Perbandingan constant-time; tidak pernah membocorkan token di response.
 */
class EnsureGeneralToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('general.ingest_token');

        if ($expected === '') {
            return response()->json([
                'ok' => false,
                'error' => 'ingest_disabled',
                'message' => 'GENERAL_INGEST_TOKEN belum diset di .env',
            ], 503);
        }

        $provided = (string) ($request->header('X-General-Token') ?? '');

        if ($provided === '') {
            $bearer = (string) $request->bearerToken();
            $provided = $bearer !== '' ? $bearer : '';
        }

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json([
                'ok' => false,
                'error' => 'unauthorized',
            ], 401);
        }

        return $next($request);
    }
}
