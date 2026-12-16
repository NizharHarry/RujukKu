@echo off
setlocal
title RujukKu - Starter

rem ====================================================================
rem  Menyalakan database (MySQL XAMPP, port 3307) dan server Laravel
rem  (dashboard web + API mobile) di port 8000.
rem  Tutup jendela "RujukKu Server" dan "RujukKu MySQL" untuk mematikan.
rem ====================================================================

set "PHP=C:\laragon\bin\php\php-8.4.12-nts-Win32-vs17-x64\php.exe"
set "MYSQLD=C:\xampp\mysql\bin\mysqld.exe"
set "MYSQL_INI=C:\xampp\mysql\bin\my.ini"
set "BACKEND=%~dp0backend"

if not exist "%PHP%" (
    echo [GAGAL] PHP 8.4 Laragon tidak ditemukan di:
    echo         %PHP%
    pause
    exit /b 1
)

rem --- 1. MySQL -------------------------------------------------------
netstat -ano | findstr /r /c:":3307 .*LISTENING" >nul
if %errorlevel%==0 (
    echo [OK] MySQL sudah berjalan di port 3307.
) else (
    echo [..] Menyalakan MySQL XAMPP ^(port 3307^)...
    start "RujukKu MySQL" /min "%MYSQLD%" --defaults-file="%MYSQL_INI%" --standalone
    timeout /t 5 /nobreak >nul
)

rem --- 2. Server Laravel ----------------------------------------------
netstat -ano | findstr /r /c:":8000 .*LISTENING" >nul
if %errorlevel%==0 (
    echo [OK] Server RujukKu sudah berjalan di port 8000.
) else (
    echo [..] Menyalakan server RujukKu ^(port 8000^)...
    start "RujukKu Server" /d "%BACKEND%" "%PHP%" artisan serve --host=0.0.0.0 --port=8000
    timeout /t 3 /nobreak >nul
)

if not exist "%BACKEND%\public\app\index.html" (
    echo [!] Aplikasi pasien versi web belum di-build. Jalankan build-web-app.bat sekali.
)

rem --- 3. Alamat akses -------------------------------------------------
echo.
echo ================================================================
echo  Dashboard di laptop ini : http://localhost:8000/login
echo  Aplikasi pasien (web)  : http://localhost:8000/app/
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4"') do (
    for /f "tokens=* delims= " %%b in ("%%a") do (
        echo  Dari laptop/HP lain    : http://%%b:8000/login
        echo  Aplikasi pasien ^(iPhone/Safari, Android/Chrome^): http://%%b:8000/app/
        echo  API untuk HP fisik     : http://%%b:8000/api
    )
)
echo  API untuk emulator      : http://10.0.2.2:8000/api
echo ================================================================
echo  Perangkat lain harus terhubung ke Wi-Fi yang sama.
echo.

start "" "http://localhost:8000/login"
pause
