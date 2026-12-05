@echo off
setlocal
cd /d "%~dp0"
title Paws and Stay

where php >nul 2>nul || (echo PHP was not found on your PATH. Install PHP 8.5 and try again. & goto :fail)
where bun >nul 2>nul || (echo Bun was not found on your PATH. Install Bun 1.4.3 or newer. & goto :fail)

rem --- Make sure PHP can talk to SQLite (and has the other extensions Laravel needs) ---
call :checkext
if defined MISSING (
    echo Enabling the missing extensions in php.ini...
    call :fixini
    call :checkext
)
if defined MISSING (
    echo.
    echo Could not enable the extensions listed above automatically.
    echo Open your php.ini and remove the semicolon in front of each one, e.g. extension=pdo_sqlite
    echo.
    echo Diagnostics:
    where php
    php --ini
    goto :fail
)

rem --- Dependencies ---
echo Installing frontend dependencies...
call bun install --frozen-lockfile || goto :fail

if not exist "vendor\autoload.php" (
    echo Installing PHP dependencies...
    call :composer install || goto :fail
)

rem --- First-run setup (skipped when already done) ---
if not exist ".env" (
    echo Creating .env...
    copy /y ".env.example" ".env" >nul || goto :fail
    call php artisan key:generate || goto :fail
)
if not exist "src\backend\database\database.sqlite" (
    echo Creating database...
    type nul > "src\backend\database\database.sqlite"
)

echo Running migrations...
call php artisan migrate --force || goto :fail

rem --- Build, start the server, and open the browser (scripts/start.ts) ---
echo Building and starting the server. Press Ctrl+C to stop.
call bun run start
if errorlevel 1 goto :fail
goto :eof

:composer
rem Uses Composer from PATH, or downloads a local composer.phar if it is not installed.
where composer >nul 2>nul
if errorlevel 1 goto :composer_phar
call composer %*
exit /b %errorlevel%
:composer_phar
if exist "composer.phar" goto :composer_run
echo Composer not found. Downloading composer.phar...
powershell -NoProfile -Command "[Net.ServicePointManager]::SecurityProtocol=[Net.SecurityProtocolType]::Tls12; Invoke-WebRequest https://getcomposer.org/download/latest-stable/composer.phar -OutFile composer.phar"
if errorlevel 1 goto :composer_fail
:composer_run
php composer.phar %*
exit /b %errorlevel%
:composer_fail
echo Could not download Composer. Install it from https://getcomposer.org and try again.
exit /b 1

:checkext
set "MISSING="
for %%E in (curl openssl fileinfo mbstring pdo_sqlite sqlite3 sockets zip) do (
    php -r "exit(extension_loaded('%%E') ? 0 : 1);" 2>nul || (echo Missing PHP extension: %%E & set "MISSING=1")
)
exit /b 0

:fixini
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\enable-php-extensions.ps1"
exit /b %errorlevel%

:fail
echo.
echo Something went wrong. See the messages above.
pause
exit /b 1
