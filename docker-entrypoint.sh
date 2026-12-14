#!/usr/bin/env bash
set -e

# Sesuaikan port Apache dengan PORT dinamis dari Render jika tersedia
if [ -n "${PORT:-}" ]; then
  sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
  sed -ri "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf
fi

# Pastikan folder cache & storage siap
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Cache konfigurasi & route saat runtime (jika APP_KEY sudah di-set)
if [ -n "${APP_KEY:-}" ]; then
  php artisan config:clear || true
  php artisan config:cache || true
  php artisan route:cache || true
  php artisan view:cache || true
fi

exec "$@"