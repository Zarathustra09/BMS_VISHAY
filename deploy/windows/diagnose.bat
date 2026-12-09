@echo off
setlocal
title LogXense Enterprise - diagnostic

rem ===========================================================================
rem  Checks a Windows install of LogXense Enterprise from top to bottom and saves a report to
rem  storage\logs\diagnostic-<date>-<time>.txt that you can send to whoever supports you.
rem  No admin rights needed. It takes about half a minute.
rem
rem    1. prerequisites      PHP and its extensions, Composer, Node.js, Apache, NSSM, MySQL
rem    2. installation test  everything test-install.bat checks (without the test reading)
rem    3. settings           the .env values that matter - passwords and keys only as set/EMPTY
rem    4. network and ports  this PC's IPs (fixed or automatic), APP_URL, who holds which port
rem    5. services           state, start type and command of MySQL, Apache and the three
rem                          background services, and how long each has been running
rem    6. database           size, largest tables, queued and failed jobs, last sensor reading
rem    7. backups            the weekly task's last result, the newest backups, backup.log
rem    8. disk               free space, log file sizes
rem    9. recent errors      laravel.log errors of the last 24 hours, the services' and Apache's
rem                          last log lines
rem
rem  It changes nothing, except that it runs one empty job through the queue (to prove the
rem  worker runs) and writes the report file. The report has no passwords or keys, but does
rem  show this PC's name, IP addresses and recent error messages.
rem ===========================================================================

if not defined PHP for /f "delims=" %%P in ('where php 2^>nul') do if not defined PHP set "PHP=%%P"
if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
if not defined NSSM if exist "C:\tools\nssm\nssm.exe" set "NSSM=C:\tools\nssm\nssm.exe"
if not defined NSSM for /f "delims=" %%N in ('where nssm 2^>nul') do if not defined NSSM set "NSSM=%%N"
if not defined HTTPD if exist "C:\xampp\apache\bin\httpd.exe" set "HTTPD=C:\xampp\apache\bin\httpd.exe"

if not defined PHP (
    echo [xx] php.exe not found. Install XAMPP, or set PHP=C:\path\to\php.exe first.
    pause
    exit /b 1
)

"%PHP%" "%~dp0installer.php" diagnose --httpd="%HTTPD%" --nssm="%NSSM%"
set "RESULT=%errorlevel%"
echo.
pause
exit /b %RESULT%
