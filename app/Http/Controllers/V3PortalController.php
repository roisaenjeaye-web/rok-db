<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Models\GameAccount;
use App\Models\Kingdom;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class V3PortalController extends Controller
{
    public function help(): View
    {
        return view('v3.help');
    }

    public function developer(): View
    {
        return view('v3.developer');
    }

    public function dashboard(): View
    {
        return view('dashboard');
    }

    public function openapi(): JsonResponse
    {
        return response()->json([
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'ROK-DB Admin API',
                'version' => '3.1.0',
                'description' => 'Dokumentasi endpoint admin rok-db.',
            ],
            'paths' => [
                '/api/health' => ['get' => ['summary' => 'Health check database & service']],
                '/api/openapi.json' => ['get' => ['summary' => 'OpenAPI 3.0.3 specification (admin only)']],
                '/operations/export/json' => ['get' => ['summary' => 'Data Portability JSON snapshot (admin only)']],
                '/admin/export' => ['get' => ['summary' => 'Admin CSV/Excel export (admin only)']],
            ],
        ]);
    }

    public function operations(): View
    {
        $perfLines = @file(storage_path('app/v3/perf_metrics.jsonl'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $latestPerf = $perfLines ? (json_decode((string) end($perfLines), true) ?: []) : [];

        return view('v3.operations', [
            'backup' => $this->readJson('backup_status.json'),
            'dq' => $this->readJson('data_quality_report.json'),
            'approvals' => $this->readJson('approvals.json'),
            'perf' => $latestPerf,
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

        return redirect('/operations')->with('v3_msg', 'Keputusan approval berhasil dicatat.');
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

    public function eco(): View
    {
        $data = Cache::remember('eco_summary_v1', 30, function () {
            $perfLines = @file(storage_path('app/v3/perf_metrics.jsonl'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            $perf = $perfLines ? (json_decode((string) end($perfLines), true) ?: []) : [];
            $approvals = $this->readJson('approvals.json');
            $backup = $this->readJson('backup_status.json');
            $dq = $this->readJson('data_quality_report.json');
            $dqIssues = 0;
            foreach (($dq['findings'] ?? []) as $f) {
                if ((int) ($f['count'] ?? 0) > 0) {
                    $dqIssues++;
                }
            }

            $nodeStats = ['nodes' => 0, 'snapshots' => 0, 'open_incidents' => 0, 'mem_percent' => null, 'disk_percent' => null];
            try {
                $nodeStats['nodes'] = DB::table('sys_nodes')->count();
                $nodeStats['snapshots'] = DB::table('sys_metric_snapshots')->count();
                $nodeStats['open_incidents'] = DB::table('sys_incidents')->whereNull('resolved_at')->count();
                $lastMem = DB::table('sys_metric_snapshots')->where('metric', 'mem_percent')->orderByDesc('id')->value('value');
                $lastDisk = DB::table('sys_metric_snapshots')->where('metric', 'disk_percent')->orderByDesc('id')->value('value');
                $nodeStats['mem_percent'] = $lastMem !== null ? round((float) $lastMem, 1) : null;
                $nodeStats['disk_percent'] = $lastDisk !== null ? round((float) $lastDisk, 1) : null;
            } catch (Throwable) {}

            $rok = ['kingdoms' => 0, 'accounts' => 0, 'characters' => 0, 'pending_orders' => 0];
            try {
                $rok['kingdoms'] = Kingdom::count();
                $rok['accounts'] = GameAccount::count();
                $rok['characters'] = Character::count();
                $rok['pending_orders'] = Order::where('status', 'pending')->count();
            } catch (Throwable) {}

            $ai = ['ok' => false, 'gemini_active' => 0, 'cooldowns' => 0];
            try {
                $ctx = stream_context_create(['http' => ['timeout' => 0.5]]);
                $raw = @file_get_contents('http://127.0.0.1:20129/recovery/status', false, $ctx);
                if ($raw) {
                    $d = json_decode($raw, true);
                    if (is_array($d)) {
                        $ai['ok'] = true;
                        $ai['cooldowns'] = count((array) ($d['cooldowns'] ?? []));
                        foreach ((array) ($d['gemini_keys'] ?? []) as $gk) {
                            if (! empty($gk['isActive'])) {
                                $ai['gemini_active']++;
                            }
                        }
                    }
                }
            } catch (Throwable) {}

            $roisOsOk = false;
            try {
                $ctx = stream_context_create(['http' => ['timeout' => 0.5]]);
                $raw = @file_get_contents('http://127.0.0.1:8082/api/health', false, $ctx);
                if ($raw) {
                    $d = json_decode($raw, true);
                    $roisOsOk = ! empty($d['ok']);
                }
            } catch (Throwable) {}

            return [
                'perf' => $perf,
                'nodeStats' => $nodeStats,
                'rok' => $rok,
                'ai' => $ai,
                'roisOsOk' => $roisOsOk,
                'ops' => [
                    'pending_approvals' => count(array_filter($approvals, fn ($a) => ($a['status'] ?? '') === 'pending')),
                    'backup_ok' => (bool) ($backup['tar_integrity_ok'] ?? false),
                    'dq_status' => $dqIssues === 0 ? 'healthy' : $dqIssues . ' temuan',
                ],
            ];
        });

        return view('v3.eco', $data);
    }

    private function readJson(string $file, array $default = []): array
    {
        $path = storage_path('app/v3/' . $file);
        if (! file_exists($path)) {
            return $default;
        }
        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : $default;
    }
}
