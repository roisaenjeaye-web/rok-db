<x-layouts::app :title="__('Dashboard — rok-db')">
    <link rel="stylesheet" href="/css/rois-design-system.css">
    <div id="rois-main-content" class="flex h-full w-full flex-1 flex-col gap-5 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Dashboard Operasional rok-db</h1>
                <p class="text-sm text-neutral-500 dark:text-neutral-400">Ringkasan real-time kingdom, akun game, karakter & antrean order RoK (WIB).</p>
            </div>
            <div class="flex items-center gap-2">
                <x-rois.status-badge status="healthy" label="TiDB Connected" />
                <a href="/stok" class="rounded-lg bg-blue-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Buka Stok & Akun</a>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
                <div class="text-xs font-semibold uppercase text-neutral-500">Kingdom Aktif</div>
                <div class="rois-tabular mt-1 text-2xl font-bold">{{ \App\Models\Kingdom::count() }}</div>
            </div>
            <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
                <div class="text-xs font-semibold uppercase text-neutral-500">Akun Game</div>
                <div class="rois-tabular mt-1 text-2xl font-bold">{{ \App\Models\GameAccount::count() }}</div>
            </div>
            <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
                <div class="text-xs font-semibold uppercase text-neutral-500">Karakter Farm</div>
                <div class="rois-tabular mt-1 text-2xl font-bold">{{ \App\Models\Character::count() }}</div>
            </div>
            <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
                <div class="text-xs font-semibold uppercase text-neutral-500">Order Pending</div>
                <div class="rois-tabular mt-1 text-2xl font-bold">{{ \App\Models\Order::where('status', 'pending')->count() }}</div>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <a href="/admin" class="rounded-xl border border-neutral-200 bg-white p-4 hover:border-blue-500 dark:border-neutral-700 dark:bg-neutral-900">
                <div class="font-semibold">Panel Admin & Antrean</div>
                <div class="mt-1 text-xs text-neutral-500">Kelola order FIFO, lock kingdom & bot WhatsApp.</div>
            </a>
            <a href="/calculator" class="rounded-xl border border-neutral-200 bg-white p-4 hover:border-blue-500 dark:border-neutral-700 dark:bg-neutral-900">
                <div class="font-semibold">Kalkulator Pajak 19%</div>
                <div class="mt-1 text-xs text-neutral-500">Hitung kotor, bersih (× 0.81) & kebutuhan akun.</div>
            </a>
            <a href="/api/health" class="rounded-xl border border-neutral-200 bg-white p-4 hover:border-blue-500 dark:border-neutral-700 dark:bg-neutral-900">
                <div class="font-semibold">API Health Check</div>
                <div class="mt-1 text-xs text-neutral-500">Cek status Laravel 13, TiDB & koneksi sistem.</div>
            </a>
        </div>
    </div>
    <x-rois.command-palette app="rok-db" />
</x-layouts::app>
