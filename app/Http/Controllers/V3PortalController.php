<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class V3PortalController extends Controller
{
    public function help(): View
    {
        return view('v3.help');
    }

    public function dashboard(): View
    {
        return view('dashboard');
    }

    public function developer(): RedirectResponse
    {
        return redirect()->away('http://31.58.231.46:8082/command/developer');
    }

    public function operations(): RedirectResponse
    {
        return redirect()->away('http://31.58.231.46:8082/command/ops');
    }

    public function eco(): RedirectResponse
    {
        return redirect()->away('http://31.58.231.46:8082/command');
    }

    public function openapi(): JsonResponse
    {
        return response()->json([
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'ROK-DB Admin API (Consolidated in rois-os)',
                'version' => '3.2.0',
                'description' => 'Dokumentasi utama kini tersedia di rois-os /command/developer.',
            ],
            'paths' => [
                '/api/health' => ['get' => ['summary' => 'Health check minimal']],
                '/api/internal/rok-summary' => ['get' => ['summary' => 'Ringkasan stok & antrean order (X-Bot-Secret)']],
                '/operations/export/json' => ['get' => ['summary' => 'Ekspor JSON rok-db (admin only)']],
            ],
        ]);
    }

    public function decideApproval(string $id, string $decision): RedirectResponse
    {
        if (! in_array($decision, ['approve', 'reject'], true)) {
            abort(400);
        }
        $path = storage_path('app/v3/approvals.json');
        $items = file_exists($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
        foreach ($items as &$item) {
            if (($item['id'] ?? '') === $id && ($item['status'] ?? '') === 'pending') {
                $item['status'] = $decision === 'approve' ? 'approved' : 'rejected';
                $item['decided_at'] = date('c');
                $item['decided_by'] = auth()->user()->email ?? 'admin';
            }
        }
        file_put_contents($path, json_encode($items, JSON_PRETTY_PRINT));
        Cache::forget('eco_summary_v1');

        return redirect()->away('http://31.58.231.46:8082/command/ops');
    }

    public function exportJson(): JsonResponse
    {
        $payload = [
            'exported_at' => date('c'),
            'timezone' => config('app.timezone'),
            'kingdoms' => DB::table('kingdoms')->get(),
            'characters' => DB::table('characters')->get(),
            'orders' => DB::table('orders')->get(),
        ];

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="rok-db-export-' . date('Ymd-His') . '.json"',
        ]);
    }
}
