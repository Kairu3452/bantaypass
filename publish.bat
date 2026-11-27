@echo off
setlocal EnableExtensions
cd /d "%~dp0"
title BantayPass - publish to GitHub
echo.
echo   Publishing BantayPass to https://github.com/Kairu3452/bantaypass
echo   ===============================================================
echo.
where git >nul 2>nul || (echo [X] Git is not installed. Install Git for Windows from https://git-scm.com/download/win then double-click publish.bat again. & goto :fail)

if not exist ".git" git init -b main
git config user.name >nul 2>nul || git config user.name "Kairu3452"
git config user.email >nul 2>nul || git config user.email "Kairu3452@users.noreply.github.com"

echo [1/3] Saving the project files (secrets like .env and keys are excluded)...
git add -A
git commit -q -m "BantayPass Pass Desk - IT0049 midterm (Laravel)" -m "Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>" -m "Claude-Session: https://claude.ai/code/session_01VxSKXba41HmP6Q6KJVM2i3" || echo     Nothing new to save.
git branch -M main

echo [2/3] Linking to GitHub...
git remote get-url origin >nul 2>nul || git remote add origin https://github.com/Kairu3452/bantaypass.git

echo [3/3] Uploading. If a GitHub sign-in window opens, sign in as Kairu3452.
git push -u origin main
if errorlevel 1 (echo [X] Upload failed. Finish the GitHub sign-in if it opened, then double-click publish.bat again. & goto :fail)

echo.
echo   Done: https://github.com/Kairu3452/bantaypass
start "" https://github.com/Kairu3452/bantaypass
pause
exit /b 0

:fail
pause
exit /b 1
