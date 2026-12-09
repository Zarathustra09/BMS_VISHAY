@echo off
setlocal EnableDelayedExpansion
title LogXense Enterprise - restart

rem ===========================================================================
rem  Restarts LogXense Enterprise so it picks up a changed .env (or php.ini):
rem
rem    1. php artisan optimize   rebuilds the cached settings from .env
rem    2. restarts the services  Apache2.4, BMS-Reverb, BMS-Queue, BMS-Scheduler
rem    3. checks                 the website answers and Reverb listens again
rem
rem  Run it as administrator. The site is down for a few seconds.
rem
rem  Not covered - run these instead:
rem    a VITE_* value (or REVERB_PORT / REVERB_APP_KEY) changed   npm run build, then this
rem    APP_URL, the website port, the IP or the database login    install.bat
rem ===========================================================================

for %%I in ("%~dp0..\..") do set "APP=%%~fI"
set "HELPER=%~dp0installer.php"
set "PROBLEMS=0"

if not defined PHP for /f "delims=" %%P in ('where php 2^>nul') do if not defined PHP set "PHP=%%P"
if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"

net session >nul 2>&1
if errorlevel 1 (
    echo This must be run as Administrator ^(right-click restart.bat -^> Run as administrator^).
    pause
    exit /b 1
)
if not defined PHP (
    echo [xx] php.exe not found ^(XAMPP^). Set PHP=C:\path\to\php.exe first.
    pause
    exit /b 1
)

cd /d "%APP%"
echo LogXense Enterprise - restart
echo.

echo [1/3] Settings
"%PHP%" artisan optimize >nul 2>&1
if errorlevel 1 (
    echo [xx] php artisan optimize failed - a mistake in .env? The output:
    "%PHP%" artisan optimize
    set /a "PROBLEMS+=1"
) else (
    echo [ok] Settings re-read from .env and cached
)
echo.

echo [2/3] Services
for %%S in (BMS-Reverb BMS-Queue BMS-Scheduler Apache2.4) do call :stop_service %%S
for %%S in (Apache2.4 BMS-Reverb BMS-Queue BMS-Scheduler) do call :start_service %%S
echo.

echo [3/3] Checks
set "WEB_PORT="
set "REVERB_PORT="
for /f "delims=" %%W in ('""%PHP%" "%HELPER%" web-port" 2^>nul') do set "WEB_PORT=%%W"
for /f "delims=" %%R in ('""%PHP%" "%HELPER%" get REVERB_SERVER_PORT" 2^>nul') do set "REVERB_PORT=%%R"
if not defined WEB_PORT set "WEB_PORT=80"
if not defined REVERB_PORT set "REVERB_PORT=8080"

set "WEB_OK="
<nul set /p "=[..] Waiting for the website "
for /l %%T in (1,1,30) do (
    if not defined WEB_OK (
        for /f %%C in ('curl.exe -s -o nul -w "%%{http_code}" --max-time 5 http://127.0.0.1:%WEB_PORT%/up 2^>nul') do if "%%C"=="200" set "WEB_OK=1"
        if not defined WEB_OK (
            <nul set /p "=."
            ping -n 2 127.0.0.1 >nul
        )
    )
)
echo.
if defined WEB_OK (
    echo [ok] The website answers on port %WEB_PORT%
) else (
    echo [xx] http://127.0.0.1:%WEB_PORT%/up does not answer 200 - see storage\logs\laravel.log
    set /a "PROBLEMS+=1"
)

set "REVERB_OK="
<nul set /p "=[..] Waiting for Reverb "
for /l %%T in (1,1,60) do (
    if not defined REVERB_OK (
        netstat -ano | findstr /r /c:":%REVERB_PORT% .*LISTENING" >nul && set "REVERB_OK=1"
        if not defined REVERB_OK (
            <nul set /p "=."
            ping -n 2 127.0.0.1 >nul
        )
    )
)
echo.
if defined REVERB_OK (
    echo [ok] Reverb listens on port %REVERB_PORT% ^(live updates^)
) else (
    echo [xx] Reverb is not listening on port %REVERB_PORT% - see storage\logs\reverb-service.log
    set /a "PROBLEMS+=1"
)

echo.
if "%PROBLEMS%"=="0" (
    echo Restarted. For a full check run deploy\windows\test-install.bat.
) else (
    echo %PROBLEMS% problem^(s^) - see [xx] above. deploy\windows\diagnose.bat shows more.
)
pause
if "%PROBLEMS%"=="0" exit /b 0
exit /b 1

rem ---- helpers --------------------------------------------------------------------
:stop_service
rem %1 = service name. Asks it to stop (sc stop returns at once), waits up to about 10
rem seconds, then ends a service that is still stopping.
sc query %1 >nul 2>&1
if errorlevel 1 exit /b 0
sc stop %1 >nul 2>&1
set /a "WAITED=0"
:stop_service_wait
sc query %1 | findstr /c:"STOPPED" >nul
if not errorlevel 1 exit /b 0
if !WAITED! GEQ 10 goto :stop_service_kill
ping -n 2 127.0.0.1 >nul
set /a "WAITED+=1"
goto :stop_service_wait
:stop_service_kill
echo [..] %1 did not stop on its own - ending its process.
for /f "tokens=3" %%P in ('sc queryex %1 ^| findstr /c:" PID "') do if not "%%P"=="0" taskkill /f /t /pid %%P >nul 2>&1
ping -n 3 127.0.0.1 >nul
exit /b 0

:start_service
rem %1 = service name. Starts it and reports.
sc query %1 >nul 2>&1
if errorlevel 1 (
    echo [xx] %1 is not installed - run install.bat
    set /a "PROBLEMS+=1"
    exit /b 0
)
net start %1 >nul 2>&1
sc query %1 | findstr /c:"RUNNING" >nul
if errorlevel 1 (
    echo [xx] %1 did not start
    set /a "PROBLEMS+=1"
) else (
    echo [ok] %1 restarted
)
exit /b 0
