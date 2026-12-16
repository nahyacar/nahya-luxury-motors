@echo off
setlocal
cd /d "%~dp0"

set "PORT=8100"
if defined MARIA_HOME (
    set "MARIA=%MARIA_HOME%"
) else (
    set "MARIA=%LOCALAPPDATA%\LuxuryShowroom\mariadb"
)
set "PIDFILE=storage\framework\server.pid"

echo ============================================
echo   Luxury Showroom - Stop everything
echo ============================================
echo.

rem ---------- 1. Application server ----------
set "PID="
if exist "%PIDFILE%" set /p PID=<"%PIDFILE%"

if defined PID (
    tasklist /fi "PID eq %PID%" 2>nul | find "%PID%" >nul
    if errorlevel 1 (
        echo [INFO] The application server is not running.
    ) else (
        echo Stopping the application server ^(PID %PID%^) ...
        taskkill /PID %PID% /T /F >nul 2>&1
        echo [OK] Application server stopped.
    )
) else (
    echo [INFO] No server PID file found.
)

del "%PIDFILE%" >nul 2>&1

rem Fallback: stop any PHP process still listening on the app port.
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "$c = Get-NetTCPConnection -LocalPort %PORT% -State Listen -ErrorAction SilentlyContinue;" ^
  "if ($c) { $c | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }; Write-Host '[OK] Released port %PORT%.' }"

rem ---------- 2. Database ----------
tasklist /fi "imagename eq mariadbd.exe" 2>nul | find /i "mariadbd.exe" >nul
if errorlevel 1 (
    echo [INFO] MariaDB is not running.
) else (
    echo Stopping MariaDB ...
    "%MARIA%\bin\mariadb-admin.exe" --host=127.0.0.1 --port=3307 --user=root --password=root --connect-timeout=5 shutdown >nul 2>&1
    ping -n 3 127.0.0.1 >nul
    tasklist /fi "imagename eq mariadbd.exe" 2>nul | find /i "mariadbd.exe" >nul
    if not errorlevel 1 (
        taskkill /IM mariadbd.exe /F >nul 2>&1
    )
    echo [OK] Database stopped.
)

echo.
echo ============================================
echo   Everything is stopped
echo ============================================
echo.

endlocal
