@echo off
setlocal EnableExtensions
cd /d "%~dp0"
title BantayPass Pass Desk - setup
echo.
echo   BantayPass Pass Desk - one-time setup for XAMPP
echo   ================================================
echo.

set "PHP=php"
where php >nul 2>nul || set "PHP=C:\xampp\php\php.exe"
"%PHP%" -v >nul 2>nul || (echo [X] PHP not found. Install XAMPP or add C:\xampp\php to PATH. & goto :fail)

echo [1/7] Checking PHP version and extensions...
"%PHP%" scripts\check-requirements.php
if errorlevel 2 goto :fail
if errorlevel 1 (
  choice /M "    Enable the missing extensions in php.ini now (a backup is made first)"
  if errorlevel 2 goto :fail
  "%PHP%" scripts\check-requirements.php --fix
  if errorlevel 1 goto :fail
)

echo [2/7] Installing PHP packages with Composer (first time takes a few minutes)...
where composer >nul 2>nul || (echo [X] Composer not found. Install it from https://getcomposer.org/Composer-Setup.exe then run setup.bat again. & goto :fail)
call composer install --no-interaction --prefer-dist
if errorlevel 1 goto :fail

echo [3/7] Creating the .env settings file...
if not exist ".env" copy /Y ".env.example" ".env" >nul
findstr /R /C:"^APP_KEY=base64:" ".env" >nul || "%PHP%" artisan key:generate --force

echo [4/7] Creating the MySQL database "bantaypass"...
set "MYSQL=C:\xampp\mysql\bin\mysql.exe"
if exist "%MYSQL%" (
  "%MYSQL%" -u root -e "CREATE DATABASE IF NOT EXISTS bantaypass CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
  if errorlevel 1 (echo [X] Could not reach MySQL. Start MySQL in the XAMPP Control Panel, then run setup.bat again. & goto :fail)
) else (
  echo     mysql.exe not found. Make sure a database named bantaypass exists in phpMyAdmin.
)

echo [5/7] Linking the storage folder for images...
if not exist "public\storage" "%PHP%" artisan storage:link

echo [6/7] Creating tables and demo data...
"%PHP%" artisan migrate --force
if errorlevel 1 goto :fail
"%PHP%" artisan db:seed --force
if errorlevel 1 goto :fail

echo [7/7] Starting BantayPass at http://127.0.0.1:8000
echo.
echo     Sign in:  admin / BantayAdmin2026    or    guard / BantayGuard2026
echo     Keep this window open while you use the app. Close it to stop.
echo     Next time, just double-click start.bat
echo.
start "" cmd /c "timeout /t 3 >nul & start http://127.0.0.1:8000"
"%PHP%" artisan serve --host=127.0.0.1 --port=8000
goto :eof

:fail
echo.
echo Setup stopped. Fix the message above, then double-click setup.bat again.
pause
exit /b 1
