@echo off
cd /d "%~dp0api"
if exist "config\reverb.php" start "FarmLink WebSocket" cmd /k "php artisan reverb:start"
echo FarmLink API is starting on http://localhost:8000
echo Keep this window open while you use the website. Press Ctrl+C to stop.
php artisan serve
