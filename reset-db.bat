@echo off
cd /d "%~dp0api"
echo This deletes ALL data in the farmtrace database and loads the demo data again.
pause
php artisan migrate:fresh --seed --force
pause
