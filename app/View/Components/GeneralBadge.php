<?php

namespace App\View\Components;

use App\Models\General\SysIncident;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;

/** Badge jumlah insiden terbuka untuk sidebar: <x-general-badge /> */
class GeneralBadge extends Component
{
    public int $open = 0;

    public int $critical = 0;

    public function __construct()
    {
        try {
            $counts = Cache::remember('general:badge', 20, fn () => [
                'open' => SysIncident::query()->open()->count(),
                'critical' => SysIncident::query()->open()->where('severity', 'critical')->count(),
            ]);

            $this->open = (int) $counts['open'];
            $this->critical = (int) $counts['critical'];
        } catch (\Throwable) {
            $this->open = 0;
            $this->critical = 0;
        }
    }

    public function render(): View
    {
        return view('general.components.badge');
    }
}
