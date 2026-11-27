@echo off
cd /d "%~dp0"
title BantayPass Pass Desk
set "PHP=php"
where php >nul 2>nul || set "PHP=C:\xampp\php\php.exe"
if not exist "vendor\autoload.php" (echo Run setup.bat first. & pause & exit /b 1)
echo BantayPass is running at http://127.0.0.1:8000  (close this window to stop)
echo Sign in: admin / BantayAdmin2026   or   guard / BantayGuard2026
start "" cmd /c "timeout /t 3 >nul & start http://127.0.0.1:8000"
"%PHP%" artisan serve --host=127.0.0.1 --port=8000
