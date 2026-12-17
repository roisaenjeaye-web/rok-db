#!/bin/sh
set -e

echo "=== [1/4] Menjalankan Migrasi Database ==="
php artisan migrate --force || true

echo "=== [2/4] Menjalankan Seeder Data Awal (Jika Perlu) ==="
php artisan db:seed --force || true

echo "=== [3/4] Mengoptimasi Cache Konfigurasi ==="
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "=== [4/5] Menjalankan RoK Joki Server di Port ${PORT:-7860} ==="

# Scheduler loop: bot:notify tiap menit di background, biar spam WA tidak bergantung
# pada GitHub Actions (sering di-throttle) atau tab browser yang harus kebuka.
if [ "${ENABLE_SCHEDULER:-1}" = "1" ]; then
  echo "=== [5/5] Scheduler bot:notify aktif (tiap 60 detik) ==="
  ( while true; do php artisan schedule:run --no-interaction >> storage/logs/scheduler.log 2>&1; sleep 60; done ) &
fi

exec php artisan serve --host=0.0.0.0 --port="${PORT:-7860}"
