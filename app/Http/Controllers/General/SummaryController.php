<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Services\General\GeneralAccess;
use App\Services\General\SummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SummaryController extends Controller
{
    public function __construct(private SummaryService $summary) {}

    /** GET /api/general/summary?days=7 (token) atau /general/summary (owner). */
    public function index(Request $request): JsonResponse
    {
        if (! $this->authorized($request)) {
            return response()->json(['ok' => false, 'error' => 'unauthorized'], 401);
        }

        $days = (int) $request->integer('days', 7);

        return response()->json([
            'ok' => true,
            'data' => $this->summary->build($days),
        ]);
    }

    /** GET /api/general/summary/widget — payload ringan untuk dashboard utama. */
    public function widget(Request $request): JsonResponse
    {
        if (! $this->authorized($request)) {
            return response()->json(['ok' => false, 'error' => 'unauthorized'], 401);
        }

        return response()->json([
            'ok' => true,
            'data' => $this->summary->widget(),
        ]);
    }

    protected function authorized(Request $request): bool
    {
        $expected = (string) config('general.ingest_token');
        $provided = (string) ($request->header('X-General-Token') ?: $request->bearerToken() ?: '');

        if ($expected !== '' && $provided !== '' && hash_equals($expected, $provided)) {
            return true;
        }

        return GeneralAccess::allows($request->user());
    }
}
