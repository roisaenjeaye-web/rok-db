<?php

namespace App\Livewire\General;

use App\Models\General\SysCommandAudit;
use App\Models\General\SysIncident;
use App\Services\General\IncidentService;
use App\Services\General\SummaryService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('general.layout')]
#[Title('Rois General')]
class GeneralDashboard extends Component
{
    #[Url(as: 'days')]
    public int $days = 1;

    #[Url(as: 'node')]
    public ?string $node = null;

    public int $refreshSeconds = 30;

    public ?string $flash = null;

    public string $flashType = 'ok';

    public function mount(): void
    {
        $this->refreshSeconds = max(5, (int) config('general.refresh_seconds', 30));
        $this->days = max(1, min(30, $this->days));
    }

    /** Target wire:poll — render ulang, tidak ada state tambahan. */
    public function refresh(): void
    {
        $this->flash = null;
    }

    public function selectNode(string $code): void
    {
        $this->node = $code;
    }

    public function setDays(int $days): void
    {
        $this->days = max(1, min(30, $days));
    }

    public function ack(int $id, IncidentService $incidents): void
    {
        $incident = SysIncident::query()->find($id);

        if (! $incident) {
            return;
        }

        $incidents->ack($incident, $this->actor());
        $this->flash('Insiden di-ack: '.$incident->title);
    }

    public function resolve(int $id, IncidentService $incidents): void
    {
        $incident = SysIncident::query()->find($id);

        if (! $incident) {
            return;
        }

        $incidents->resolveIncident($incident, 'Diselesaikan dari dashboard', $this->actor());
        $this->flash('Insiden ditutup: '.$incident->title);
    }

    public function render(SummaryService $summary)
    {
        $data = $summary->build($this->days);

        $nodeCodes = array_column($data['nodes'], 'code');
        $selected = $this->node && in_array($this->node, $nodeCodes, true)
            ? $this->node
            : ($nodeCodes[0] ?? null);

        $hours = $this->days * 24;

        $series = $selected ? [
            'disk' => $summary->series($selected, 'disk.root.percent', $hours),
            'mem' => $summary->series($selected, 'mem.used.percent', $hours),
            'cpu' => $summary->series($selected, 'cpu.used.percent', $hours),
        ] : ['disk' => [], 'mem' => [], 'cpu' => []];

        return view('livewire.general.dashboard', [
            'summary' => $data,
            'selected' => $selected,
            'series' => $series,
            'trend' => $summary->incidentTrend(min(14, $this->days + 6)),
            'cron' => array_slice($data['cron'] ?? [], 0, (int) config('general.ui.cron_limit', 10)),
            'audits' => SysCommandAudit::query()->orderByDesc('executed_at')->limit((int) config('general.ui.audit_limit', 15))->get(),
            'refreshSeconds' => $this->refreshSeconds,
        ])->layout(config('general.layout', 'layouts.app'));
    }

    protected function flash(string $message, string $type = 'ok'): void
    {
        $this->flash = $message;
        $this->flashType = $type;
    }

    protected function actor(): string
    {
        return (string) (auth()->user()?->email ?? auth()->user()?->name ?? 'owner');
    }
}
