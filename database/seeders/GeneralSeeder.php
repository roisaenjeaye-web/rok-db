<?php

namespace Database\Seeders;

use App\Models\General\SysAiProvider;
use App\Models\General\SysEntity;
use App\Models\General\SysNode;
use App\Models\General\SysRank;
use Illuminate\Database\Seeder;

/**
 * Seed idempotent: aman dijalankan berulang di produksi.
 * Tidak membuat data metrik palsu — hanya referensi (rank, node, entity, provider).
 */
class GeneralSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedRanks();
        $this->seedNodes();
        $this->seedEntities();
        $this->seedAiProviders();
    }

    protected function seedRanks(): void
    {
        foreach (SysRank::DEFAULTS as $code => $row) {
            SysRank::updateOrCreate(
                ['code' => $code],
                [
                    'label' => $row['label'],
                    'weight' => $row['weight'],
                    'color' => $row['color'],
                    'notify' => $row['notify'],
                ]
            );
        }
    }

    protected function seedNodes(): void
    {
        $nodes = [
            [
                'code' => 'web1',
                'name' => 'Rok DB (web1)',
                'role' => 'web',
                'hostname' => 'vps',
                'os' => 'Linux',
            ],
            [
                'code' => 'web2',
                'name' => 'Rois OS (web2)',
                'role' => 'web',
                'hostname' => 'vps',
                'os' => 'Linux',
            ],
        ];

        foreach ($nodes as $node) {
            SysNode::updateOrCreate(
                ['code' => $node['code']],
                $node + ['is_active' => true]
            );
        }
    }

    protected function seedEntities(): void
    {
        $critical = SysRank::query()->where('code', 'critical')->value('id');
        $web1 = SysNode::query()->where('code', 'web1')->value('id');
        $web2 = SysNode::query()->where('code', 'web2')->value('id');

        $entities = [
            ['node_id' => $web1, 'type' => 'container', 'code' => 'web1-rok-db', 'name' => 'web1-rok-db'],
            ['node_id' => $web2, 'type' => 'container', 'code' => 'web2-rois-os', 'name' => 'web2-rois-os'],
            ['node_id' => $web1, 'type' => 'service', 'code' => 'nginx', 'name' => 'Nginx'],
            ['node_id' => $web2, 'type' => 'service', 'code' => 'nginx', 'name' => 'Nginx'],
            ['node_id' => null, 'type' => 'db', 'code' => 'tidb', 'name' => 'TiDB'],
        ];

        foreach ($entities as $entity) {
            SysEntity::updateOrCreate(
                ['type' => $entity['type'], 'code' => $entity['code']],
                $entity + ['rank_id' => $critical, 'check_interval_s' => 300, 'is_active' => true]
            );
        }
    }

    protected function seedAiProviders(): void
    {
        $providers = [
            ['code' => '9router', 'name' => '9Router', 'driver' => 'http', 'model' => env('NINE_ROUTER_MODEL', 'coding-heavy')],
            ['code' => 'openrouter', 'name' => 'OpenRouter', 'driver' => 'http'],
            ['code' => 'ollama', 'name' => 'Ollama (lokal)', 'driver' => 'local', 'endpoint' => 'http://127.0.0.1:11434'],
        ];

        foreach ($providers as $provider) {
            SysAiProvider::updateOrCreate(
                ['code' => $provider['code']],
                $provider + ['status' => 'unknown']
            );
        }
    }
}
