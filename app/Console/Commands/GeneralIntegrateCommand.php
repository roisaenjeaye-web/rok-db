<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Menyambungkan modul General ke UI rois-os yang sudah ada:
 *   1. widget server/AI di dashboard utama
 *   2. badge insiden di sidebar
 *   3. trait konteks untuk StudentLifeService (AI Coach)
 *
 * Semua sisipan diberi marker dan idempotent; --revert menghapusnya kembali.
 */
class GeneralIntegrateCommand extends Command
{
    protected $signature = 'general:integrate
        {--dashboard= : Path view dashboard utama}
        {--sidebar= : Path partial sidebar}
        {--coach= : Path StudentLifeService}
        {--dry-run : Tampilkan rencana tanpa menulis}
        {--revert : Hapus semua sisipan modul General}';

    protected $description = 'Sisipkan widget/badge/coach-context modul General ke UI rois-os';

    protected const WIDGET_START = '{{-- rois-general:widget:start --}}';

    protected const WIDGET_END = '{{-- rois-general:widget:end --}}';

    protected const BADGE_START = '{{-- rois-general:badge:start --}}';

    protected const BADGE_END = '{{-- rois-general:badge:end --}}';

    protected const COACH_START = '/* rois-general:coach:start */';

    protected const COACH_END = '/* rois-general:coach:end */';

    public function handle(): int
    {
        $targets = $this->resolveTargets();

        if ($targets === []) {
            $this->warn('Tidak ada file target terdeteksi. Pakai opsi eksplisit, mis. --dashboard=resources/views/dashboard.blade.php');

            return self::FAILURE;
        }

        $revert = (bool) $this->option('revert');
        $dry = (bool) $this->option('dry-run');

        foreach ($targets as $type => $path) {
            $relative = str_replace(base_path().'/', '', $path);

            if (! File::exists($path)) {
                $this->warn("Lewati {$type}: {$relative} tidak ada");

                continue;
            }

            $result = $revert
                ? $this->strip($path)
                : $this->apply($type, $path, $dry);

            $this->line(sprintf('%s %s → %s', $dry ? '[dry]' : '•', $type, $result));
        }

        if (! $revert && ! $dry) {
            $this->newLine();
            $this->info('Selesai. Verifikasi dengan: php artisan view:clear && php artisan general:status');
            $this->line('Konteks AI Coach aktif otomatis via CoachContextInjector (0 token) — tidak perlu ubah StudentLifeService.');
        }

        return self::SUCCESS;
    }

    /** @return array<string,string> */
    protected function resolveTargets(): array
    {
        $targets = [];

        $dashboard = $this->option('dashboard') ?: $this->detectDashboard();
        $sidebar = $this->option('sidebar') ?: $this->detectSidebar();
        $coach = $this->option('coach') ?: $this->detectCoach();

        if ($dashboard) {
            $targets['widget'] = $this->absolute($dashboard);
        }

        if ($sidebar) {
            $targets['badge'] = $this->absolute($sidebar);
        }

        if ($coach) {
            $targets['coach'] = $this->absolute($coach);
        }

        return $targets;
    }

    protected function absolute(string $path): string
    {
        return str_starts_with($path, '/') ? $path : base_path($path);
    }

    protected function detectDashboard(): ?string
    {
        $candidates = array_merge(
            glob(resource_path('views/*dashboard*.blade.php')) ?: [],
            glob(resource_path('views/pages/*dashboard*.blade.php')) ?: [],
            glob(resource_path('views/livewire/*dashboard*.blade.php')) ?: [],
            glob(resource_path('views/**/*dashboard*.blade.php')) ?: [],
            glob(resource_path('views/welcome.blade.php')) ?: [],
        );

        $candidates = array_values(array_unique(array_filter(
            $candidates,
            fn ($p) => ! str_contains($p, '/general/') && ! str_contains($p, '/components/')
        )));

        /* Prioritas: file bernama tepat dashboard.blade.php */
        usort($candidates, fn ($a, $b) => (int) (basename($b) === 'dashboard.blade.php') <=> (int) (basename($a) === 'dashboard.blade.php'));

        return $candidates[0] ?? null;
    }

    protected function detectSidebar(): ?string
    {
        $candidates = array_merge(
            glob(resource_path('views/layouts/*sidebar*.blade.php')) ?: [],
            glob(resource_path('views/partials/*sidebar*.blade.php')) ?: [],
            glob(resource_path('views/components/*sidebar*.blade.php')) ?: [],
            glob(resource_path('views/**/*sidebar*.blade.php')) ?: [],
        );

        $candidates = array_values(array_unique(array_filter($candidates, fn ($p) => ! str_contains($p, '/general/'))));

        return $candidates[0] ?? null;
    }

    protected function detectCoach(): ?string
    {
        $path = app_path('Services/StudentLifeService.php');

        return File::exists($path) ? $path : null;
    }

    protected function apply(string $type, string $path, bool $dry): string
    {
        $content = File::get($path);
        $relative = str_replace(base_path().'/', '', $path);

        if ($type === 'coach') {
            return $this->applyCoach($path, $content, $dry);
        }

        [$start, $end, $snippet] = $type === 'widget'
            ? [self::WIDGET_START, self::WIDGET_END, "@include('general.widget')"]
            : [self::BADGE_START, self::BADGE_END, "@include('general.sidebar-badge')"];

        if (str_contains($content, $start)) {
            return "{$relative} (sudah terpasang)";
        }

        if ($dry) {
            return "{$relative} (akan disisipkan)";
        }

        $block = $start."\n".$snippet."\n".$end."\n";

        File::put($path, $this->insertIntoBlade($content, $block));

        return "{$relative} (disisipkan)";
    }

    protected function insertIntoBlade(string $content, string $block): string
    {
        /* 1. sebelum @endsection terakhir (layout @extends) */
        $pos = strrpos($content, '@endsection');

        if ($pos !== false) {
            return substr($content, 0, $pos).$block.substr($content, $pos);
        }

        /* 2. sebelum penutup tag komponen terakhir (</x-...>) */
        if (preg_match_all('#</x-[a-z0-9\-\.]+>#i', $content, $m, PREG_OFFSET_CAPTURE)) {
            $last = end($m[0]);
            $pos = $last[1];

            return substr($content, 0, $pos).$block.substr($content, $pos);
        }

        /* 3. tambahkan di akhir file */
        return rtrim($content)."\n\n".$block;
    }

    protected function applyCoach(string $path, string $content, bool $dry): string
    {
        $relative = str_replace(base_path().'/', '', $path);

        if (str_contains($content, self::COACH_START)) {
            return "{$relative} (trait sudah ada)";
        }

        if ($dry) {
            return "{$relative} (akan ditambahi trait UsesGeneralContext)";
        }

        $block = "\n    ".self::COACH_START."\n"
            ."    use \\App\\Services\\General\\Concerns\\UsesGeneralContext;\n"
            ."    ".self::COACH_END."\n";

        /* Sisipkan setelah '{' pembuka class. */
        if (preg_match('/class\s+\w+[^{]*\{/', $content, $m, PREG_OFFSET_CAPTURE)) {
            $pos = $m[0][1] + strlen($m[0][0]);
            $content = substr($content, 0, $pos).$block.substr($content, $pos);
        } else {
            $content = rtrim($content)."\n".$block;
        }

        File::put($path, $content);

        return "{$relative} (trait ditambahkan — panggil \$this->withGeneralContext(\$prompt) bila ingin eksplisit)";
    }

    protected function strip(string $path): string
    {
        $content = File::get($path);
        $relative = str_replace(base_path().'/', '', $path);

        $pairs = [
            [self::WIDGET_START, self::WIDGET_END],
            [self::BADGE_START, self::BADGE_END],
            [self::COACH_START, self::COACH_END],
        ];

        $removed = 0;

        foreach ($pairs as [$start, $end]) {
            $pattern = '#\n?'.preg_quote($start, '#').'.*?'.preg_quote($end, '#').'\n?#s';
            $content = preg_replace($pattern, "\n", $content, -1, $count) ?? $content;
            $removed += (int) $count;
        }

        File::put($path, $content);

        return "{$relative} (".($removed > 0 ? "{$removed} blok dihapus" : 'tidak ada blok').')';
    }
}
