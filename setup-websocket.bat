@echo off
cd /d "%~dp0"
echo ============================================
echo   FarmLink real-time chat - Laravel Reverb
echo ============================================
if not exist "api\artisan" goto :norun
where composer >nul 2>nul || goto :nocomposer
pushd api
echo [1/3] Installing Laravel Reverb. Needs internet and takes a few minutes...
call composer require laravel/reverb --no-interaction || goto :fail
echo [2/3] Enabling broadcasting...
call php artisan reverb:install --no-interaction
popd
copy /Y "extras\channels.php" "api\routes\channels.php" >nul
echo [3/3] Saving the settings...
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0setup-ws-env.ps1" -EnvFile "%~dp0api\.env" -OutFile "%~dp0frontend-env-lines.txt" || goto :fail
pushd api
call php artisan config:clear >nul
popd
echo.
echo DONE.
echo 1. Open frontend-env-lines.txt and copy the 4 lines into the frontend .env.local, then restart npm run dev.
echo 2. Use start.bat. It now starts the API and the WebSocket server together.
echo If anything fails the chat still works. It just refreshes every few seconds instead.
pause
exit /b 0
:norun
echo Run setup.bat first.
pause
exit /b 1
:nocomposer
echo Composer was not found. Use the Laragon Terminal.
pause
exit /b 1
:fail
echo Something failed. Read the message above. The chat keeps working without WebSocket.
pause
exit /b 1
