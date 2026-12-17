<?php

namespace App\Console\Commands;

use App\Http\Controllers\BotNotificationController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class BotAutoNotify extends Command
{
    /**
     * Nama command yang dijalankan via artisan
     */
    protected $signature = 'bot:notify';

    /**
     * Deskripsi command
     */
    protected $description = 'Evaluasi dan kirim notifikasi WhatsApp otomatis untuk semua KD yang siap panen';

    /**
     * Jalankan command
     */
    public function handle(): int
    {
        $this->info('['.now()->format('Y-m-d H:i:s').'] Mengecek status KD...');

        try {
            $result = BotNotificationController::evaluateAndNotifyKingdoms('Auto-Scheduler');
            BotNotificationController::recordCronHeartbeat('CLI Scheduler', $result, true);

            if (($result['auto_enabled'] ?? true) === false) {
                $this->line('  → Auto-notify dimatikan, skip.');

                return self::SUCCESS;
            }

            if (($result['success'] ?? true) === false) {
                $err = (string) ($result['message'] ?? 'Gagal mengirim notifikasi via Fonnte');
                $health = $result['device_health']['message'] ?? null;

                $this->error('  ❌ Gagal kirim: '.$err.($health ? " | device: {$health}" : ''));
                Log::warning('bot:notify gagal kirim: '.$err, [
                    'device_health' => $result['device_health'] ?? null,
                ]);

                return self::FAILURE;
            }

            $count = $result['notified_count'] ?? 0;

            if ($count > 0) {
                $this->info("  ✅ Terkirim {$count} notifikasi:");
                foreach ($result['notified_kds'] as $item) {
                    $this->line("     • KD #{$item['kd']} ({$item['type']}) — {$item['ready_count']} char siap");
                }
            } else {
                $this->line('  → Tidak ada notifikasi yang perlu dikirim.');
            }
        } catch (\Throwable $e) {
            $this->error('  ❌ Error: '.$e->getMessage());
            Log::error('bot:notify exception: '.$e->getMessage(), [
                'exception' => get_class($e),
                'at' => $e->getFile().':'.$e->getLine(),
            ]);

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
