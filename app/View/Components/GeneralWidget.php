<?php

namespace App\View\Components;

use App\Services\General\SummaryService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;

/** Widget kecil untuk dashboard utama rois-os: <x-general-widget /> */
class GeneralWidget extends Component
{
    /** NB: jangan beri nama properti `data` — Laravel mengabaikannya saat render komponen. */
    public array $summary = [];

    public bool $compact = false;

    public function __construct(?string $compact = null)
    {
        $this->compact = filter_var($compact, FILTER_VALIDATE_BOOL);

        try {
            $this->summary = Cache::remember('general:widget', 25, fn () => app(SummaryService::class)->widget());
        } catch (\Throwable) {
            $this->summary = [];
        }
    }

    public function render(): View
    {
        return view('general.components.widget');
    }
}
