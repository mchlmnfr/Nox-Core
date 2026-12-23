@echo off
rem NOX Core
rem Purpose: Sets up a local trial on first use, then starts it at http://localhost:8080. Never use it on a server.
setlocal
cd /d "%~dp0"
title NOX Core

rem To find PHP 8.1 in WampServer
set "PHPDIR="
for %%R in ("C:\wamp64" "C:\wamp" "D:\wamp64" "D:\wamp") do (
    if not defined PHPDIR for /d %%D in ("%%~R\bin\php\php8.1.*") do set "PHPDIR=%%D"
    if exist "%%~R\bin\php\php8.1.26\php.exe" set "PHPDIR=%%~R\bin\php\php8.1.26"
)
if not defined PHPDIR set /p "PHPDIR=PHP 8.1 was not found. Type the folder that holds php.exe: "
if not exist "%PHPDIR%\php.exe" (
    echo There is no php.exe in "%PHPDIR%".
    goto failed
)
echo Using %PHPDIR%

rem To load only the needed extensions, whatever php.ini says
set PHP="%PHPDIR%\php.exe" -n -d extension_dir="%PHPDIR%\ext" -d extension=openssl -d extension=curl -d extension=mbstring -d extension=intl -d extension=pgsql -d extension=sodium -d extension=fileinfo

%PHP% tools\CheckPatches.php || goto failed
if exist "writable\setup-complete.txt" goto start
if not exist ".env" (
    %PHP% tools\SetupLocal.php || goto failed
)
%PHP% spark nox:migrate --no-header || goto failed
%PHP% spark nox:modules install --no-header || goto failed
echo Setup finished.> "writable\setup-complete.txt"

:start
echo.
echo NOX Core runs at http://localhost:8080
echo Keep this window open. Close it to stop.
start "" http://localhost:8080/
%PHP% -S localhost:8080 -t public vendor\codeigniter4\framework\system\rewrite.php

:failed
echo.
echo NOX Core stopped. Read the message above.
pause
exit /b 1
