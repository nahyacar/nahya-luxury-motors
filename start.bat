@echo off
setlocal
cd /d "%~dp0"

set "HOST=127.0.0.1"
set "PORT=8100"
if defined MARIA_HOME (
    set "MARIA=%MARIA_HOME%"
) else (
    set "MARIA=%LOCALAPPDATA%\LuxuryShowroom\mariadb"
)
set "PIDFILE=storage\framework\server.pid"

echo ============================================
echo   Luxury Showroom - Start everything
echo ============================================
echo.

if not exist "vendor\autoload.php" (
    echo [ERROR] Dependencies are missing. Run: composer install
    pause
    exit /b 1
)

if not exist ".env" (
    echo [ERROR] .env is missing. Copy .env.example to .env and configure it.
    pause
    exit /b 1
)

if not exist "%MARIA%\bin\mariadbd.exe" (
    echo [ERROR] Portable MariaDB was not found at %MARIA%.
    echo Set MARIA_HOME to the portable MariaDB folder, or see README.md.
    pause
    exit /b 1
)

set "PHP=php"
where php >nul 2>&1
if errorlevel 1 (
    echo [ERROR] PHP was not found in PATH.
    pause
    exit /b 1
)

if not exist "storage\framework" mkdir "storage\framework"
if not exist "storage\logs" mkdir "storage\logs"

rem ---------- 1. Database ----------
tasklist /fi "imagename eq mariadbd.exe" 2>nul | find /i "mariadbd.exe" >nul
if errorlevel 1 (
    echo Starting MariaDB on port 3307 ...
    powershell -NoProfile -ExecutionPolicy Bypass -Command ^
      "Start-Process -FilePath '%MARIA%\bin\mariadbd.exe' -ArgumentList '--no-defaults','--basedir=%MARIA%','--datadir=%MARIA%\data','--port=3307','--bind-address=127.0.0.1','--character-set-server=utf8mb4','--collation-server=utf8mb4_unicode_ci' -WindowStyle Hidden"
) else (
    echo [OK] MariaDB is already running.
)

set "DBREADY="
for /L %%i in (1,1,25) do (
    if not defined DBREADY (
        "%MARIA%\bin\mariadb-admin.exe" --host=127.0.0.1 --port=3307 --user=root --password=root ping >nul 2>&1
        if not errorlevel 1 set "DBREADY=1"
        if not defined DBREADY ping -n 2 127.0.0.1 >nul
    )
)

if not defined DBREADY (
    echo [ERROR] MariaDB did not start. Check the database data directory.
    pause
    exit /b 1
)
echo [OK] Database is ready on port 3307.

rem ---------- 2. Application server ----------
powershell -NoProfile -ExecutionPolicy Bypass -Command ^
  "$pidFile = Join-Path (Get-Location) 'storage\framework\server.pid';" ^
  "if (Test-Path $pidFile) { $old = Get-Content $pidFile -ErrorAction SilentlyContinue; if ($old -and (Get-Process -Id $old -ErrorAction SilentlyContinue)) { Write-Host ('[OK] Server is already running (PID ' + $old + ') on http://%HOST%:%PORT%'); exit 0 } }" ^
  "$out = Join-Path (Get-Location) 'storage\logs\server.log';" ^
  "$err = Join-Path (Get-Location) 'storage\logs\server.err.log';" ^
  "$p = Start-Process -FilePath '%PHP%' -ArgumentList '-S','%HOST%:%PORT%','-t','public' -WorkingDirectory (Get-Location) -WindowStyle Hidden -PassThru -RedirectStandardOutput $out -RedirectStandardError $err;" ^
  "$p.Id | Set-Content $pidFile;" ^
  "Start-Sleep -Seconds 2;" ^
  "if ($p.HasExited) { Write-Host '[ERROR] The server stopped immediately.'; Get-Content $err -ErrorAction SilentlyContinue; exit 1 }" ^
  "Write-Host ('[OK] Server started (PID ' + $p.Id + ').')"

if errorlevel 1 (
    echo [ERROR] The application server could not start.
    pause
    exit /b 1
)

echo.
echo ============================================
echo   Everything is running
echo ============================================
echo   Showroom:  http://%HOST%:%PORT%
echo   Dashboard: http://%HOST%:%PORT%/login
echo.
echo   To stop everything, run stop.bat
echo ============================================

start "" "http://%HOST%:%PORT%"

endlocal
