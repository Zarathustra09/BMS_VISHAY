@echo off
setlocal EnableDelayedExpansion
title LogXense Enterprise - send a reading to Demo Machine

rem ===========================================================================
rem  Sends sensor readings to a machine exactly the way the ESP32 does:
rem    POST <server>/api/machine-logs   header X-Device-Key   body {"log_type":"sensor_reading",...}
rem
rem    send-reading.bat                   menu: normal / warning / critical / your own / simulate
rem    send-reading.bat 25.4              one reading: temperature 25.4, humidity HUMIDITY below
rem    send-reading.bat 25.4 61           one reading: temperature 25.4, humidity 61
rem
rem  The readings show on the machine page at once (live chart), and a value past the machine's
rem  alert limits raises an alert - with an alert e-mail if SMTP is set up in Settings.
rem
rem  The device key below is this machine's password for the API: anyone who has it can post
rem  readings as this machine. Don't share or commit this file with a real key in it; if it
rem  leaks, regenerate the key on the machine's page.
rem ===========================================================================

rem ---- settings ----------------------------------------------------------------
set "DEVICE_KEY=b033a501acf5295e92dea9547a43a52a8df69c35"

rem Empty = the address in APP_URL (.env) of this PC. From another PC set it, for example:
rem set "SERVER=http://192.168.100.17"
set "SERVER="

rem The menu's values, matching Demo Machine's calibration: temperature warning below 20 or
rem above 40 C, critical below 10 or above 80 C; humidity has no limits.
set "NORMAL_TEMP=30"
set "WARNING_TEMP=45"
set "CRITICAL_TEMP=85"
set "HUMIDITY=60"

rem Simulation: one reading every SIM_SECONDS seconds, around NORMAL_TEMP and HUMIDITY.
set "SIM_SECONDS=2"
rem ------------------------------------------------------------------------------

where curl.exe >nul 2>&1
if errorlevel 1 (
    echo [xx] curl.exe not found - it comes with Windows 10 ^(1803^) and later.
    pause
    exit /b 1
)

if not defined SERVER (
    if not defined PHP for /f "delims=" %%P in ('where php 2^>nul') do if not defined PHP set "PHP=%%P"
    if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
    if defined PHP for /f "delims=" %%U in ('""!PHP!" "%~dp0installer.php" get APP_URL" 2^>nul') do set "SERVER=%%U"
)
if not defined SERVER set "SERVER=http://127.0.0.1"
if "%SERVER:~-1%"=="/" set "SERVER=%SERVER:~0,-1%"
set "URL=%SERVER%/api/machine-logs"
set "REPLY=%TEMP%\logxense-reading-reply.txt"

rem ---- one reading from the command line -----------------------------------------
if not "%~1"=="" (
    set "TEMP_VALUE=%~1"
    set "HUM_VALUE=%~2"
    if not defined HUM_VALUE set "HUM_VALUE=%HUMIDITY%"
    call :check_number "!TEMP_VALUE!"
    if errorlevel 1 exit /b 1
    call :check_number "!HUM_VALUE!"
    if errorlevel 1 exit /b 1
    echo Sending to %URL%
    call :send !TEMP_VALUE! !HUM_VALUE!
    exit /b !SEND_RESULT!
)

rem ---- menu --------------------------------------------------------------------------
:menu
echo.
echo ===========================================================================
echo  Send a reading to Demo Machine
echo  Server: %URL%
echo ===========================================================================
echo   1  Normal        %NORMAL_TEMP% C, humidity %HUMIDITY% %%
echo   2  Warning       %WARNING_TEMP% C   ^(above 40 - raises a warning alert^)
echo   3  Critical      %CRITICAL_TEMP% C   ^(above 80 - raises a critical alert, and e-mails if SMTP is set up^)
echo   4  Your own values
echo   5  Simulate the ESP32: a reading every %SIM_SECONDS% s around %NORMAL_TEMP% C ^(Ctrl+C to stop^)
echo   Q  Quit
echo.
choice /c 12345Q /n /m "Choose 1-5 or Q: "
set "PICK=%errorlevel%"
rem 0 or 255: no keyboard to read from (input piped in, or Ctrl+C) - stop instead of looping.
if %PICK% LSS 1 exit /b 1
if %PICK% GTR 6 exit /b 1
echo.
if "%PICK%"=="1" call :send %NORMAL_TEMP% %HUMIDITY%
if "%PICK%"=="2" call :send %WARNING_TEMP% %HUMIDITY%
if "%PICK%"=="3" call :send %CRITICAL_TEMP% %HUMIDITY%
if "%PICK%"=="4" call :own
if "%PICK%"=="5" goto :simulate
if "%PICK%"=="6" exit /b 0
goto :menu

:own
set "TEMP_VALUE="
set "HUM_VALUE="
set /p "TEMP_VALUE=Temperature in C (e.g. 25.4): "
if not defined TEMP_VALUE exit /b 0
call :check_number "!TEMP_VALUE!"
if errorlevel 1 exit /b 0
set /p "HUM_VALUE=Humidity in %% (Enter for %HUMIDITY%): "
if not defined HUM_VALUE set "HUM_VALUE=%HUMIDITY%"
call :check_number "!HUM_VALUE!"
if errorlevel 1 exit /b 0
call :send !TEMP_VALUE! !HUM_VALUE!
exit /b 0

:simulate
echo Sending a reading every %SIM_SECONDS% s - open the machine page to watch the live chart.
echo Press Ctrl+C to stop.
echo.
set /a "PINGS=SIM_SECONDS+1"
:simulate_loop
rem Small random changes, in tenths: temperature +/- 1.0 C, humidity +/- 3.0 %%.
set /a "T10=NORMAL_TEMP*10 + (!RANDOM! %% 21) - 10"
set /a "H10=HUMIDITY*10 + (!RANDOM! %% 61) - 30"
set /a "TW=T10/10, TF=T10%%10, HW=H10/10, HF=H10%%10"
call :send !TW!.!TF! !HW!.!HF! quiet
ping -n %PINGS% 127.0.0.1 >nul
goto :simulate_loop

rem ---- helpers -------------------------------------------------------------------------
:send
rem %1 = temperature, %2 = humidity, %3 = "quiet" for one line per reading.
set "BODY={\"log_type\":\"sensor_reading\",\"readings\":{\"temperature\":%~1,\"humidity\":%~2}}"
set "STATUS=000"
for /f %%C in ('curl.exe -s -o "%REPLY%" -w "%%{http_code}" --max-time 10 -X POST "%URL%" -H "X-Device-Key: %DEVICE_KEY%" -H "Content-Type: application/json" -H "Accept: application/json" -d "!BODY!" 2^>nul') do set "STATUS=%%C"
set "SEND_RESULT=1"
if "%STATUS%"=="201" set "SEND_RESULT=0"
if /i "%~3"=="quiet" (
    if "%STATUS%"=="201" (
        echo %TIME:~0,8%   %~1 C   %~2 %%   stored
    ) else (
        echo %TIME:~0,8%   %~1 C   %~2 %%   FAILED ^(HTTP %STATUS%^)
    )
    exit /b !SEND_RESULT!
)
echo Sent: temperature %~1 C, humidity %~2 %%
if "%STATUS%"=="201" echo [ok] Stored ^(201^). It shows on Demo Machine's page now.
if "%STATUS%"=="000" echo [xx] No answer from %SERVER% - is the website running, and is that this PC's address?
if "%STATUS%"=="401" echo [xx] 401: the device key was not accepted - check DEVICE_KEY at the top of this file.
if "%STATUS%"=="403" echo [xx] 403: the machine refuses readings - it may be switched off ^(inactive^).
if "%STATUS%"=="422" echo [xx] 422: the reading was rejected:
if "%STATUS%"=="429" echo [xx] 429: too many readings - wait a minute.
if not "%STATUS%"=="201" if not "%STATUS%"=="000" if not "%STATUS%"=="401" if not "%STATUS%"=="403" if not "%STATUS%"=="422" if not "%STATUS%"=="429" echo [xx] Unexpected answer: HTTP %STATUS%
if not "%STATUS%"=="201" if exist "%REPLY%" (
    type "%REPLY%"
    echo.
)
if exist "%REPLY%" del "%REPLY%" >nul 2>&1
exit /b !SEND_RESULT!

:check_number
rem %1 = a value; fails unless it is a plain number like 25, -3 or 25.4.
echo(%~1| findstr /r /x /c:"-*[0-9][0-9]*" /c:"-*[0-9][0-9]*\.[0-9][0-9]*" >nul
if errorlevel 1 (
    echo [xx] "%~1" is not a number - use digits and a dot, like 25.4
    exit /b 1
)
exit /b 0
