<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class SystemAssetController extends Controller
{
    public function rootRedirect(): RedirectResponse
    {
        return redirect('/stok');
    }

    public function pingVersion(): JsonResponse
    {
        return response()->json([
            'status' => 'live',
            'build' => 'rok-clean-3zone-v3',
            'time' => now()->toIso8601String(),
        ]);
    }

    public function health(): JsonResponse
    {
        $dbOk = false;
        try {
            DB::select('SELECT 1');
            $dbOk = true;
        } catch (Throwable) {
            $dbOk = false;
        }

        return response()->json([
            'ok' => $dbOk,
            'service' => 'rok-db',
        ], $dbOk ? 200 : 503);
    }

    public function satsetJs(): BinaryFileResponse
    {
        return response()->file(public_path('js/satset.js'), [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function manifest(): BinaryFileResponse
    {
        return response()->file(public_path('manifest.json'), [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function sw(): BinaryFileResponse
    {
        return response()->file(public_path('sw.js'), [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Service-Worker-Allowed' => '/',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function icon192(): BinaryFileResponse
    {
        return response()->file(public_path('icon-192.png'), [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function icon512(): BinaryFileResponse
    {
        return response()->file(public_path('icon-512.png'), [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function redirectStok(): RedirectResponse { return redirect('/stok'); }
    public function redirectStokEdit(string $id): RedirectResponse { return redirect("/stok/{$id}/edit"); }
    public function redirectKalkulator(): RedirectResponse { return redirect('/kalkulator'); }
    public function redirectRiwayat(): RedirectResponse { return redirect('/riwayat'); }
    public function redirectAkun(): RedirectResponse { return redirect('/akun'); }
    public function redirectJadwal(): RedirectResponse { return redirect('/jadwal'); }
}
