<?php

namespace App\Console\Commands;

use App\Models\General\SysIncident;
use App\Services\General\NotifyService;
use Illuminate\Console\Command;

class GeneralNotifyTestCommand extends Command
{
    protected $signature = 'general:notify-test {--message= : Teks bebas} {--severity=critical}';

    protected $description = 'Uji kanal notifikasi (Telegram/WhatsApp) tanpa membuat insiden';

    /**
     * config/general.php dibaca lewat env() saat bootstrap, jadi `database_`-level
     * env hanya sampai ke config bila config belum di-cache. Override eksplisit
     * supaya opsi baris perintah selalu dihormati.
     */
    protected function applyRuntimeOverrides(): void
    {
        $map = [
            'GENERAL_NOTIFY_ENABLED' => 'general.notify.enabled',
            'GENERAL_NOTIFY_MIN_SEVERITY' => 'general.notify.min_severity',
            'GENERAL_TELEGRAM_ENABLED' => 'general.notify.telegram.enabled',
            'GENERAL_TELEGRAM_TOKEN' => 'general.notify.telegram.token',
            'GENERAL_TELEGRAM_CHAT_ID' => 'general.notify.telegram.chat_id',
            'GENERAL_TELEGRAM_API_BASE' => 'general.notify.telegram.api_base',
            'GENERAL_WHATSAPP_ENABLED' => 'general.notify.whatsapp.enabled',
        ];

        foreach ($map as $env => [$group, $key]) {
            $raw = $_SERVER[$env] ?? $_ENV[$env] ?? getenv($env);
            if ($raw === false || $raw === null || $raw === '') {
                continue;
            }
            $table = config($group);
            if (is_array($table)) {
                $table[$key] = in_array($raw, ['1', 'true', 'yes', 'on'], true) ? true : $raw;
                config([$group => $table]);
            }
        }
    }

    public function handle(NotifyService $notifier): int
    {
        $this->applyRuntimeOverrides();

        $this->line('Notifikasi aktif: '.($notifier->enabled() ? 'ya' : 'tidak'));
        $this->line('Telegram siap: '.($notifier->telegramReady() ? 'ya' : 'tidak'));
        $this->line('WhatsApp siap: '.($notifier->whatsappReady() ? 'ya' : 'tidak'));
        $this->line('Ambang minimal: '.config('general.notify.min_severity'));

        $message = (string) ($this->option('message') ?: sprintf(
            "🧪 Tes notifikasi Rois General\nWaktu: %s\nSeverity: %s\nIni pesan uji, bukan insiden nyata.",
            now()->format('Y-m-d H:i:s'),
            (string) $this->option('severity')
        ));

        $result = $notifier->sendRaw($message);

        $this->line('Hasil: '.json_encode($result, JSON_UNESCAPED_UNICODE));

        if (! $notifier->enabled()) {
            $this->warn('Set GENERAL_NOTIFY_ENABLED=true di .env untuk mengaktifkan.');

            return self::SUCCESS;
        }

        return in_array(true, $result, true) ? self::SUCCESS : self::FAILURE;
    }
}
