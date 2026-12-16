$ErrorActionPreference = 'Stop'

$phpDir = 'C:\laragon\bin\php\php-8.4.12-nts-Win32-vs17-x64'
$phpExe = Join-Path $phpDir 'php.exe'
$iniPath = Join-Path $phpDir 'php.ini'
$templatePath = Join-Path $phpDir 'php.ini-development'
$extDir = Join-Path $phpDir 'ext'

Write-Host '=== Persiapan PHP 8.4.12 untuk RujukKu ===' -ForegroundColor Cyan

if (!(Test-Path $phpExe)) {
    throw "php.exe tidak ditemukan: $phpExe"
}
if (!(Test-Path (Join-Path $extDir 'php_mbstring.dll'))) {
    throw 'php_mbstring.dll tidak ditemukan pada folder ext PHP 8.4.12.'
}
if (!(Test-Path (Join-Path $extDir 'php_pdo_mysql.dll'))) {
    throw 'php_pdo_mysql.dll tidak ditemukan pada folder ext PHP 8.4.12.'
}

if (!(Test-Path $iniPath)) {
    if (!(Test-Path $templatePath)) {
        throw "php.ini dan template php.ini-development tidak ditemukan di $phpDir"
    }
    Copy-Item $templatePath $iniPath
    Write-Host 'php.ini dibuat dari php.ini-development.' -ForegroundColor Green
} else {
    $stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
    $backupPath = "$iniPath.backup-$stamp"
    Copy-Item $iniPath $backupPath
    Write-Host "Backup konfigurasi lama: $backupPath" -ForegroundColor Yellow
}

$content = [System.IO.File]::ReadAllText($iniPath)

# Hapus deklarasi extension_dir (termasuk contoh yang dikomentari) agar hanya ada satu nilai aktif.
$content = [regex]::Replace($content, '(?im)^\s*;?\s*extension_dir\s*=.*(?:\r?\n|$)', '')

# Hindari pemuatan ganda untuk dua ekstensi wajib.
$content = [regex]::Replace($content, '(?im)^\s*;?\s*extension\s*=\s*["'']?(mbstring|pdo_mysql)["'']?\s*(?:;.*)?(?:\r?\n|$)', '')

$settings = @"

; ===== RujukKu PHP 8.4 settings =====
extension_dir = "$extDir"
extension=mbstring
extension=pdo_mysql
upload_max_filesize = 12M
post_max_size = 64M
max_file_uploads = 30
"@

$content = $content.TrimEnd() + $settings + "`r`n"
$utf8NoBom = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllText($iniPath, $content, $utf8NoBom)

# Aktifkan konfigurasi ini untuk proses PowerShell saat script berjalan.
$env:PHPRC = $phpDir
$env:Path = "$phpDir;$env:Path"

Write-Host "`n=== Konfigurasi yang dimuat ===" -ForegroundColor Cyan
& $phpExe --ini

Write-Host "`n=== Modul PHP yang wajib ===" -ForegroundColor Cyan
$modules = & $phpExe -m
$modules | Where-Object { $_ -match '^(mbstring|PDO|pdo_mysql)$' }

$required = @('mbstring', 'PDO', 'pdo_mysql')
$missing = @()
foreach ($module in $required) {
    if ($modules -notcontains $module) { $missing += $module }
}
if ($missing.Count -gt 0) {
    Write-Host "Masih ada modul yang gagal dimuat: $($missing -join ', ')" -ForegroundColor Red
    Write-Host 'Lihat pesan startup PHP di atas; jangan lanjut ke migration/seeder dulu.' -ForegroundColor Yellow
    exit 2
}

Write-Host "`nPHP 8.4.12 dan ekstensi mbstring + pdo_mysql sudah siap." -ForegroundColor Green
