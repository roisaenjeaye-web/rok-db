# ROK-DB (Rise of Kingdoms Business Management)

Sistem manajemen bisnis joki Rise of Kingdoms berbasis Laravel 13 + Livewire.

## Fitur Utama
- **Order Queue (FIFO)**: Manajemen antrean order otomatis.
- **Tax Calculator**: Perhitungan kotor/bersih dengan pajak Trading Post 19%.
- **WhatsApp Integration**: Notifikasi via Fonnte.
- **TiDB Cloud**: Database skalabel.

## Development & CI/CD
Proyek ini menggunakan GitHub Actions untuk:
- `bot-scheduler.yml`: Menjaga bot tetap aktif dengan loop ping tiap 5 menit.
- `tests.yml`: Validasi sintaks dan unit testing.

### GitHub Secrets yang Dibutuhkan:
- `APP_URL`: URL produksi aplikasi.
- `BOT_CRON_SECRET`: Token otorisasi untuk endpoint `/api/bot/cron`.

## Deployment
Deployment dilakukan secara manual atau melalui manual approval pada branch `main`.
