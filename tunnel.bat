@echo off
setlocal
cd /d "%~dp0"
title Paws and Stay tunnel

set "PORT=8000"
set "CF="

where curl >nul 2>nul || (echo curl was not found. It ships with Windows 10 and 11. & goto :fail)

rem --- Find or download cloudflared (free, no account needed) ---
where cloudflared >nul 2>nul
if not errorlevel 1 set "CF=cloudflared"
if defined CF goto :have_cf
if exist ".runtime\cloudflared.exe" set "CF=.runtime\cloudflared.exe"
if defined CF goto :have_cf
echo cloudflared not found. Downloading it to .runtime ...
if not exist ".runtime" mkdir ".runtime"
powershell -NoProfile -Command "$ProgressPreference='SilentlyContinue'; [Net.ServicePointManager]::SecurityProtocol=[Net.SecurityProtocolType]::Tls12; Invoke-WebRequest https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-windows-amd64.exe -OutFile .runtime\cloudflared.exe"
if errorlevel 1 goto :download_fail
if not exist ".runtime\cloudflared.exe" goto :download_fail
set "CF=.runtime\cloudflared.exe"
:have_cf

rem --- Make sure the site is running, start it if not ---
curl -s -f -o nul http://127.0.0.1:%PORT%/up
if not errorlevel 1 goto :server_up
echo The site is not running. Starting it in a new window...
start "Paws and Stay server" cmd /c ""%~dp0start.bat""
set /a TRIES=0
:wait_server
timeout /t 2 /nobreak >nul
set /a TRIES+=1
curl -s -f -o nul http://127.0.0.1:%PORT%/up
if not errorlevel 1 goto :server_up
if %TRIES% GEQ 90 goto :server_fail
goto :wait_server
:server_up

rem --- Open the tunnel; the banner script picks the public URL out of the log ---
echo Starting the tunnel...
"%CF%" tunnel --url http://127.0.0.1:%PORT% 2>&1 | powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\tunnel-banner.ps1"
echo.
echo The tunnel has stopped.
pause
goto :eof

:download_fail
echo Could not download cloudflared. Install it with: winget install Cloudflare.cloudflared
goto :fail

:server_fail
echo The site did not start within 3 minutes. Check the server window for errors.
goto :fail

:fail
echo.
echo Something went wrong. See the messages above.
pause
exit /b 1
