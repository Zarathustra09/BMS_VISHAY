@echo off
setlocal
title LogXense Enterprise - remove the Reverb, queue worker and scheduler services

rem Removes the services and firewall rule created by install-services.bat.
rem Run it by right-click -> "Run as administrator". Finds nssm.exe the same way the
rem installer does: NSSM=... if set, else C:\tools\nssm\nssm.exe, else "where nssm".
rem Apache and the website are left as they are. uninstall.bat runs it as
rem "uninstall-services.bat unattended", which skips the pauses.

set "PAUSE=pause"
if /i "%~1"=="unattended" set "PAUSE=rem"

if not defined NSSM if exist "C:\tools\nssm\nssm.exe" set "NSSM=C:\tools\nssm\nssm.exe"
if not defined NSSM for /f "delims=" %%N in ('where nssm 2^>nul') do if not defined NSSM set "NSSM=%%N"

net session >nul 2>&1
if errorlevel 1 (
    echo This script must be run as Administrator ^(right-click -^> Run as administrator^).
    %PAUSE%
    exit /b 1
)

if not defined NSSM (
    echo nssm.exe not found. Run: winget install NSSM.NSSM, then copy nssm.exe to C:\tools\nssm\
    %PAUSE%
    exit /b 1
)
if not exist "%NSSM%" (
    echo nssm.exe not found: %NSSM%
    %PAUSE%
    exit /b 1
)

for %%S in (BMS-Reverb BMS-Queue BMS-Scheduler) do call :remove_service %%S

netsh advfirewall firewall delete rule name="LogXense Reverb (LAN)" >nul 2>&1
netsh advfirewall firewall delete rule name="BMS Reverb (private network)" >nul 2>&1
echo [ok] Reverb firewall rule removed.

if /i "%~1"=="unattended" exit /b 0
echo.
echo The website keeps working without these - the machine page simply polls instead of
echo live-pushing - but offline detection and alert e-mails need the scheduler and queue worker.
%PAUSE%
exit /b 0

:remove_service
rem %1 = service name. Asks it to stop (sc stop returns at once), waits up to about 10 seconds,
rem then ends a service that is still stopping - otherwise Windows leaves it "marked for
rem deletion" and it can't be installed again - and removes it.
sc query %1 >nul 2>&1
if errorlevel 1 (
    echo [--] %1 was not installed
    exit /b 0
)
sc stop %1 >nul 2>&1
set /a "WAITED=0"
:remove_service_wait
sc query %1 | findstr /c:"STOPPED" >nul
if not errorlevel 1 goto :remove_service_delete
if %WAITED% GEQ 10 goto :remove_service_kill
ping -n 2 127.0.0.1 >nul
set /a "WAITED+=1"
goto :remove_service_wait
:remove_service_kill
echo [..] %1 did not stop on its own - ending its process.
for /f "tokens=3" %%P in ('sc queryex %1 ^| findstr /c:" PID "') do if not "%%P"=="0" taskkill /f /t /pid %%P >nul 2>&1
ping -n 3 127.0.0.1 >nul
:remove_service_delete
"%NSSM%" remove %1 confirm >nul 2>&1
echo [ok] Removed %1
exit /b 0
