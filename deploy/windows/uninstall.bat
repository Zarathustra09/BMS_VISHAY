@echo off
setlocal EnableDelayedExpansion
title LogXense Enterprise - uninstaller

rem ===========================================================================
rem  Removes what install.bat set up on this PC, in this order:
rem
rem    1. background services   BMS-Reverb, BMS-Queue, BMS-Scheduler and the Reverb firewall rule
rem    2. website               the Apache2.4 Windows service, the website firewall rule, and
rem                             XAMPP's httpd.conf back to its own (Listen 80, HTTPS on 443)
rem    3. weekly backup task    "LogXense\Weekly database backup" in Task Scheduler
rem    4. final backup          one last backup-database.bat into storage\app\backups
rem    5. database              asks before deleting it (default: keep), and only when step 4
rem                             made a complete backup
rem
rem  Kept: the project folder with .env, vendor, node_modules, public\build, the backups and
rem  the logs; XAMPP, MySQL, NSSM, Node.js and Composer; OPcache and intl in php.ini. Run as
rem  administrator. Safe to run again. install.bat puts everything back.
rem ===========================================================================

for %%I in ("%~dp0..\..") do set "APP=%%~fI"
set "HELPER=%~dp0installer.php"
set "PROBLEMS=0"

if not defined PHP for /f "delims=" %%P in ('where php 2^>nul') do if not defined PHP set "PHP=%%P"
if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
if not defined NSSM if exist "C:\tools\nssm\nssm.exe" set "NSSM=C:\tools\nssm\nssm.exe"
if not defined NSSM for /f "delims=" %%N in ('where nssm 2^>nul') do if not defined NSSM set "NSSM=%%N"
if not defined HTTPD if exist "C:\xampp\apache\bin\httpd.exe" set "HTTPD=C:\xampp\apache\bin\httpd.exe"

echo ===========================================================================
echo  LogXense Enterprise - uninstaller
echo  Project: %APP%
echo ===========================================================================
echo.

net session >nul 2>&1
if errorlevel 1 (
    echo This uninstaller must be run as Administrator ^(right-click uninstall.bat -^> Run as administrator^).
    pause
    exit /b 1
)

if not defined PHP (
    echo [xx] php.exe not found ^(XAMPP^). Set PHP=C:\path\to\php.exe first.
    pause
    exit /b 1
)

echo This stops and removes the LogXense website, its background services and the weekly
echo backup. The database is backed up first, and only deleted if you say so.
echo.
choice /c YN /n /m "Uninstall LogXense Enterprise from this PC? [Y/N] "
if errorlevel 2 (
    echo Nothing was changed.
    pause
    exit /b 0
)
echo.

echo [1/5] Background services
if defined NSSM (
    call "%~dp0uninstall-services.bat" unattended
    if errorlevel 1 set /a "PROBLEMS+=1"
) else (
    set "LEFT="
    for %%S in (BMS-Reverb BMS-Queue BMS-Scheduler) do (
        sc query %%S >nul 2>&1
        if not errorlevel 1 set "LEFT=!LEFT! %%S"
    )
    if defined LEFT (
        echo [xx] nssm.exe not found, so these services could not be removed:!LEFT!
        set /a "PROBLEMS+=1"
    ) else (
        echo [--] No background services installed
    )
)
echo.

echo [2/5] Website ^(XAMPP Apache^)
sc query Apache2.4 >nul 2>&1
if errorlevel 1 (
    echo [--] No Apache2.4 service installed
) else (
    net stop Apache2.4 >nul 2>&1
    if defined HTTPD (
        "%HTTPD%" -k uninstall -n Apache2.4 >nul 2>&1
    ) else (
        sc delete Apache2.4 >nul 2>&1
    )
    sc query Apache2.4 >nul 2>&1
    if errorlevel 1 (
        echo [ok] Apache2.4 service stopped and removed
    ) else (
        echo [xx] Could not remove the Apache2.4 service - see "sc qc Apache2.4"
        set /a "PROBLEMS+=1"
    )
)
netsh advfirewall firewall delete rule name="LogXense website (LAN)" >nul 2>&1
echo [ok] Website firewall rule removed
if defined HTTPD (
    "%PHP%" "%HELPER%" apache-restore --httpd="%HTTPD%"
    if errorlevel 1 set /a "PROBLEMS+=1"
) else (
    echo [--] XAMPP Apache not found - its configuration was left as it is
)
echo.

echo [3/5] Weekly backup task
"%PHP%" "%HELPER%" unschedule-backup
if errorlevel 1 set /a "PROBLEMS+=1"
echo.

echo [4/5] Final database backup
set "BACKUP_OK="
"%PHP%" "%HELPER%" backup --log
if not errorlevel 1 set "BACKUP_OK=1"
if not defined BACKUP_OK set /a "PROBLEMS+=1"
echo.

echo [5/5] Database
if defined BACKUP_OK (
    "%PHP%" "%HELPER%" drop-database
    if errorlevel 1 set /a "PROBLEMS+=1"
) else (
    echo [--] Kept: there is no fresh backup to fall back on, so it is not offered for deletion.
)
echo.

echo ===========================================================================
if "%PROBLEMS%"=="0" (
    echo  LogXense Enterprise is uninstalled.
) else (
    echo  Uninstalled, with %PROBLEMS% problem^(s^) - see [xx] above. Fix them and run this again.
)
echo.
echo    Kept:  %APP%
echo           ^(.env with the passwords, the code, storage\app\backups, storage\logs^)
echo           XAMPP, MySQL, NSSM, Node.js and Composer - remove them in Windows Settings
echo           ^> Apps if nothing else uses them.
echo.
echo    To install again: deploy\windows\install.bat ^(as administrator^).
echo ===========================================================================
pause
if "%PROBLEMS%"=="0" exit /b 0
exit /b 1
