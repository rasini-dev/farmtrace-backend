#!/bin/sh
php artisan config:cache
php artisan migrate --force
if [ "$SEED" = "true" ]; then php artisan db:seed --force; fi
php artisan storage:link 2>/dev/null
php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"
