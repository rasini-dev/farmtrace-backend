@echo off
cd /d "%~dp0"
echo ============================================
echo   FarmLink API setup
echo ============================================
where php >nul 2>nul || goto :nophp
where composer >nul 2>nul || goto :nocomposer
where mysql >nul 2>nul || goto :nomysql
if exist "api\artisan" goto :overlay
echo [1/5] Downloading Laravel 11 with Composer. Needs internet, takes a few minutes...
call composer create-project "laravel/laravel:^11.0" api --prefer-dist --no-interaction || goto :dlfail
echo [2/5] Adding Sanctum API support...
pushd api
call php artisan install:api --no-interaction
popd
:overlay
echo [3/5] Copying the FarmLink code into the project...
xcopy "overlay\*" "api\" /E /I /Y >nul || goto :copyfail
echo [4/5] Creating the farmtrace database and the .env settings...
mysql -u root -e "CREATE DATABASE IF NOT EXISTS farmtrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" || goto :dbfail
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0setup-env.ps1" -EnvFile "%~dp0api\.env" || goto :envfail
echo [5/5] Creating the tables and demo data...
pushd api
call php artisan config:clear >nul
call php artisan migrate:fresh --seed --force || goto :migfail
call php artisan storage:link >nul 2>nul
popd
echo.
echo DONE. Now double-click start.bat to run the API at http://localhost:8000
pause
exit /b 0
:nophp
echo PHP was not found. Open Laragon, click Terminal, go to this folder and run setup.bat there.
pause
exit /b 1
:nocomposer
echo Composer was not found. Use the Laragon Terminal.
pause
exit /b 1
:nomysql
echo MySQL was not found. In Laragon click Start All, then use the Laragon Terminal.
pause
exit /b 1
:dlfail
echo Laravel download failed. Check the internet connection and free disk space, then run setup.bat again.
pause
exit /b 1
:copyfail
echo Copying the FarmLink files failed.
pause
exit /b 1
:dbfail
echo Could not create the database. Is MySQL started in Laragon? If root has a password, create the farmtrace database by hand.
pause
exit /b 1
:envfail
echo Could not update the .env file.
pause
exit /b 1
:migfail
echo Creating the tables failed. Read the error above. Make sure MySQL is running.
pause
exit /b 1
