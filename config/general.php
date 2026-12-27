<?php

/*
|--------------------------------------------------------------------------
| Rois General — konfigurasi modul
|--------------------------------------------------------------------------
| Semua nilai bisa dioverride lewat .env produksi tanpa menyentuh kode.
| Modul ini 100% lokal: tidak memanggil LLM/token apa pun.
*/

return [

    'enabled' => (bool) env('GENERAL_ENABLED', true),

    /*
    | Token statis untuk ingest dari host (general-push.sh).
    | Wajib diisi di .env: GENERAL_INGEST_TOKEN=<random 48 hex>
    | Dibandingkan dengan hash_equals(), bukan ==.
    */
    'ingest_token' => env('GENERAL_INGEST_TOKEN'),

    /*
    | Layout master rois-os yang di-extend halaman /general.
    | Installer mendeteksi otomatis dan menulis nilai sebenarnya ke .env.
    */
    'layout' => env('GENERAL_LAYOUT', 'layouts.app'),

    'route_prefix' => env('GENERAL_ROUTE_PREFIX', 'general'),
    'api_prefix' => env('GENERAL_API_PREFIX', 'api/general'),

    /* Retensi storage: snapshot metrik & cron run dipangkas otomatis. */
    'retention' => [
        'metrics_days' => (int) env('GENERAL_RETENTION_METRICS_DAYS', 7),
        'cron_days' => (int) env('GENERAL_RETENTION_CRON_DAYS', 7),
        'audit_days' => (int) env('GENERAL_RETENTION_AUDIT_DAYS', 14),
        'resolved_incident_days' => (int) env('GENERAL_RETENTION_INCIDENT_DAYS', 30),
        'batch' => 5000,
        'max_batches' => 40,
    ],

    /* Prune oportunistik saat ingest, maksimal sekali per N menit. */
    'prune_interval_minutes' => (int) env('GENERAL_PRUNE_INTERVAL_MINUTES', 60),

    /* Auto-refresh UI (detik). */
    'refresh_seconds' => (int) env('GENERAL_REFRESH_SECONDS', 30),

    /* Ambang batas pemicu insiden. */
    'thresholds' => [
        'disk_percent' => (float) env('GENERAL_DISK_THRESHOLD', 80),
        'disk_recover_percent' => (float) env('GENERAL_DISK_RECOVER_THRESHOLD', 75),
        'mem_percent' => (float) env('GENERAL_MEM_THRESHOLD', 92),
        'mem_recover_percent' => (float) env('GENERAL_MEM_RECOVER_THRESHOLD', 88),
        'cpu_percent' => (float) env('GENERAL_CPU_THRESHOLD', 95),
        'load_per_core' => (float) env('GENERAL_LOAD_PER_CORE', 2.0),
        'ai_quota_percent' => (float) env('GENERAL_AI_QUOTA_THRESHOLD', 95),
        'node_stale_minutes' => (int) env('GENERAL_NODE_STALE_MINUTES', 15),
    ],

    /* Severity default per jenis insiden (harus ada di sys_ranks). */
    'severity' => [
        'disk_high' => 'critical',
        'container_down' => 'critical',
        'node_down' => 'critical',
        'service_down' => 'high',
        'cron_failed' => 'high',
        'ai_error' => 'high',
        'ai_quota' => 'medium',
        'mem_high' => 'medium',
    ],

    /* Notifikasi keluar (hanya severity >= min). */
    'notify' => [
        'enabled' => (bool) env('GENERAL_NOTIFY_ENABLED', false),
        'min_severity' => env('GENERAL_NOTIFY_MIN_SEVERITY', 'critical'),
        'cooldown_minutes' => (int) env('GENERAL_NOTIFY_COOLDOWN', 30),
        'timeout' => 6,
        'telegram' => [
            'enabled' => (bool) env('GENERAL_TELEGRAM_ENABLED', false),
            'token' => env('GENERAL_TELEGRAM_TOKEN', env('TELEGRAM_BOT_TOKEN')),
            'chat_id' => env('GENERAL_TELEGRAM_CHAT_ID', env('TELEGRAM_CHAT_ID')),
            /* bisa diarahkan ke Bot API self-hosted / server uji lokal */
            'api_base' => env('GENERAL_TELEGRAM_API_BASE', 'https://api.telegram.org'),
        ],
        'whatsapp' => [
            'enabled' => (bool) env('GENERAL_WA_ENABLED', false),
            /* Fonnte / Wablas / gateway apa pun: POST form {target, message} */
            'endpoint' => env('GENERAL_WA_ENDPOINT'),
            'token' => env('GENERAL_WA_TOKEN'),
            'target' => env('GENERAL_WA_TARGET'),
        ],
    ],

    /*
    | Integrasi AI Coach (StudentLifeService) — 0 token tambahan.
    | inject = sisipkan konteks server ke body request chat completion
    | (hanya untuk host di daftar, tidak menyentuh request lain).
    */
    'coach' => [
        'enabled' => (bool) env('GENERAL_COACH_ENABLED', true),
        'inject' => (bool) env('GENERAL_COACH_INJECT', true),
        'max_chars' => (int) env('GENERAL_COACH_MAX_CHARS', 900),
        'hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'GENERAL_COACH_HOSTS',
            'api.9router.com,9router.com,openrouter.ai,api.openrouter.ai,api.openai.com,generativelanguage.googleapis.com,127.0.0.1,localhost'
        ))))),
    ],

    /* Tampilan: warna aksen & jumlah item per panel. */
    'ui' => [
        'accent' => env('GENERAL_UI_ACCENT', '#6366f1'),
        'incident_limit' => 20,
        'cron_limit' => 10,
        'audit_limit' => 15,
    ],

    /*
    | Siapa yang boleh membuka /general.
    | Dipenuhi salah satu: email di daftar, id di daftar, atau user->is_owner/role owner.
    */
    'owner' => [
        'emails' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('GENERAL_OWNER_EMAILS', ''))
        ))),
        'ids' => array_values(array_filter(array_map(
            'intval',
            explode(',', (string) env('GENERAL_OWNER_IDS', '1'))
        ))),
    ],
];
