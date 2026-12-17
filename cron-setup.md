# Pemicu Bot WA (Cron) — Kenapa Spam Sering "Mati"

## Fakta hasil pengecekan (17 Des 2026)

| Jalur pemicu | Status | Catatan |
|---|---|---|
| GitHub Actions `bot-scheduler.yml` | ⚠️ Throttle | Dijadwalkan tiap 5 menit, tapi GitHub hanya menjalankan **~2× sehari** (run #156 jam 13:50 WIB, #157 jam 20:50 WIB). |
| Browser heartbeat (`public/js/satset.js`) | ✅ Jalan | `POST /bot/check-auto-notify` tiap 60 detik — **tapi hanya jika ada tab dashboard terbuka**. |
| HF Space (Docker `schedule:run`) | ❌ Mati | `roisaenjeaye-rok-rss-joki.hf.space` → 503 "space is paused". |
| Vercel Cron (`vercel.json` → `crons: []`) | ❌ Kosong | Plan Hobby cuma boleh 1×/hari. |
| Webhook Fonnte | ✅ Jalan | Setiap chat masuk ke grup, bot ikut "bangun" (probe throttled 2 menit). |

Kode bot sehat: token Fonnte valid, `is_auto_notify = 1`, `quiet_hours = 00:00–08:00 WIB`,
`spam_unreplied_interval = 30` menit, `spam_overdue_interval = 15` menit.

## Fix yang sudah dipasang: loop di GitHub Actions

`bot-scheduler.yml` sekarang tidak berhenti setelah 1x ping. Tiap trigger =
pembuka loop yang nge-ping `/api/bot/cron` **tiap 5 menit selama ~5j40m**
(limit job GitHub = 6 jam, jadi aman). `concurrency: cancel-in-progress: true`
memastikan cuma ada 1 loop aktif; trigger baru tinggal reset loop lama.

Jadi walau GitHub cuma ngasih 2-3 trigger sehari, bot tetap dicek tiap 5 menit.

## Opsional: cron-job.org (presisi lebih bagus)

Bikin cronjob gratis di https://cron-job.org :

- **URL**: `https://rok-db.vercel.app/api/bot/cron?source=cron-job-org&secret=<BOT_CRON_SECRET>`
- **Method**: `POST` (GET juga diterima)
- **Schedule**: every 5 minutes

## Alternatif lain

- **Docker / HF Space**: unpause space-nya lalu deploy ulang.
  `docker/start.sh` sudah menjalankan `php artisan schedule:run` tiap 60 detik di background
  (matikan dengan env `ENABLE_SCHEDULER=0`).
- **Tab browser**: biarkan `/jadwal` terbuka di satu device → heartbeat 60 detik.
