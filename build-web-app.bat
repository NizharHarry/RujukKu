@echo off
title RujukKu - Build aplikasi pasien versi web
rem Membangun aplikasi Flutter (mobile/) menjadi aplikasi web di
rem backend\public\app, sehingga bisa dibuka di Safari iPhone / Chrome
rem lewat http://<IP-laptop>:8000/app/ . Jalankan ulang setelah kode mobile berubah.
cd /d "%~dp0mobile"
call flutter build web --release --base-href /app/ --no-wasm-dry-run --output=..\backend\public\app
if errorlevel 1 (
    echo [GAGAL] Build web gagal.
) else (
    echo [OK] Aplikasi web siap di backend\public\app
)
pause
