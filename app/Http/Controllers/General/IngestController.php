<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Services\General\IngestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Endpoint ingest dari host (general-push.sh).
 * Semua payload divalidasi; error tak terduga tetap dicatat tanpa stack trace ke klien.
 */
class IngestController extends Controller
{
    public function __construct(private IngestService $ingest) {}

    public function metrics(Request $request): JsonResponse
    {
        $data = $request->validate([
            'node' => ['required', 'array'],
            'node.code' => ['required', 'string', 'max:48'],
            'node.name' => ['nullable', 'string', 'max:96'],
            'node.role' => ['nullable', 'string', 'max:32'],
            'node.hostname' => ['nullable', 'string', 'max:128'],
            'node.ip' => ['nullable', 'string', 'max:45'],
            'node.os' => ['nullable', 'string', 'max:64'],
            'node.cpu_cores' => ['nullable', 'integer', 'min:1', 'max:1024'],
            'node.mem_total_mb' => ['nullable', 'integer', 'min:0'],
            'node.disk_total_gb' => ['nullable', 'integer', 'min:0'],
            'captured_at' => ['nullable'],
            'disk' => ['nullable', 'array', 'max:20'],
            'disk.*.mount' => ['required_with:disk', 'string', 'max:120'],
            'disk.*.used_percent' => ['required_with:disk', 'numeric', 'min:0', 'max:100'],
            'mem' => ['nullable', 'array'],
            'mem.used_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'cpu' => ['nullable', 'array'],
            'cpu.used_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'cpu.load_1m' => ['nullable', 'numeric', 'min:0'],
            'containers' => ['nullable', 'array', 'max:100'],
            'containers.*.name' => ['required_with:containers', 'string', 'max:96'],
            'containers.*.status' => ['nullable', 'string', 'max:32'],
            'services' => ['nullable', 'array', 'max:50'],
            'services.*.name' => ['required_with:services', 'string', 'max:96'],
            'services.*.status' => ['nullable', 'string', 'max:32'],
            'metrics' => ['nullable', 'array', 'max:200'],
            'metrics.*.key' => ['required_with:metrics', 'string', 'max:48'],
            'metrics.*.value' => ['required_with:metrics', 'numeric'],
        ]);

        try {
            $result = $this->ingest->metrics($data);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'error' => 'ingest_failed'], 500);
        }

        return response()->json(['ok' => true] + $result);
    }

    public function ai(Request $request): JsonResponse
    {
        $data = $request->validate([
            'providers' => ['required', 'array', 'max:30'],
            'providers.*.code' => ['required', 'string', 'max:48'],
            'providers.*.name' => ['nullable', 'string', 'max:96'],
            'providers.*.driver' => ['nullable', 'string', 'max:32'],
            'providers.*.model' => ['nullable', 'string', 'max:96'],
            'providers.*.status' => ['nullable', 'string', 'max:16'],
            'providers.*.latency_ms' => ['nullable', 'integer', 'min:0'],
            'providers.*.tokens_in' => ['nullable', 'integer', 'min:0'],
            'providers.*.tokens_out' => ['nullable', 'integer', 'min:0'],
            'providers.*.cost_usd' => ['nullable', 'numeric', 'min:0'],
            'providers.*.quota_used' => ['nullable', 'numeric', 'min:0'],
            'providers.*.quota_limit' => ['nullable', 'numeric', 'min:0'],
            'providers.*.last_error' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $result = $this->ingest->ai($data);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'error' => 'ingest_failed'], 500);
        }

        return response()->json(['ok' => true] + $result);
    }

    public function cron(Request $request): JsonResponse
    {
        $data = $request->validate([
            'job' => ['required', 'string', 'max:96'],
            'status' => ['nullable', 'string', 'max:16'],
            'exit_code' => ['nullable', 'integer', 'min:0', 'max:255'],
            'duration_ms' => ['nullable', 'integer', 'min:0'],
            'started_at' => ['nullable'],
            'finished_at' => ['nullable'],
            'output' => ['nullable', 'string', 'max:20000'],
            'node' => ['nullable', 'string', 'max:48'],
            'meta' => ['nullable', 'array'],
        ]);

        try {
            $result = $this->ingest->cron($data);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'error' => 'ingest_failed'], 500);
        }

        return response()->json(['ok' => true] + $result);
    }

    public function audit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'actor' => ['nullable', 'string', 'max:96'],
            'channel' => ['nullable', 'string', 'max:24'],
            'command' => ['required', 'string', 'max:160'],
            'args' => ['nullable', 'string', 'max:2000'],
            'exit_code' => ['nullable', 'integer', 'min:-255', 'max:255'],
            'duration_ms' => ['nullable', 'integer', 'min:0'],
            'ip' => ['nullable', 'string', 'max:45'],
            'output' => ['nullable', 'string', 'max:20000'],
            'executed_at' => ['nullable'],
        ]);

        try {
            $result = $this->ingest->audit($data);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['ok' => false, 'error' => 'ingest_failed'], 500);
        }

        return response()->json(['ok' => true] + $result);
    }

    public function health(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'module' => 'general',
            'time' => now()->toIso8601String(),
        ]);
    }
}
