# RujukKu

Sistem Informasi Rujukan Kesehatan terpadu yang terdiri dari backend REST API & web dashboard faskes (Laravel 13) serta aplikasi pasien lintas platform (Flutter).

## Struktur Proyek

```text
RujukKu/
├── backend/                 # Laravel 13 API & Healthcare Web Dashboard (sebelumnya rujukku_api/)
│   ├── app/                 # Controllers, Middleware, Models, Providers, Repositories, Services
│   ├── config/
│   ├── database/            # Migrations, seeders, factories
│   ├── resources/           # Blade views (layouts, dashboard, referrals, modules), CSS, JS
│   ├── routes/              # api.php, web.php, console.php
│   └── tests/
├── mobile/                  # Aplikasi Flutter pasien
│   ├── assets/images/
│   ├── lib/
│   │   ├── config/          # Konfigurasi API (api_config.dart)
│   │   ├── data/            # Katalog faskes Surabaya & metadata filter
│   │   ├── screens/         # Splash, Auth, Dashboard (+ tabs/), Faskes booking
│   │   ├── services/        # Auth, Patient Portal, Notification, OpenStreetMap Overpass
│   │   ├── theme/           # Palet warna aplikasi
│   │   ├── utils/           # Formatter portal & helper penyaringan faskes
│   │   └── widgets/         # Komponen auth, background, common, dan dashboard
│   └── test/
├── scripts/                 # Script utilitas lingkungan lokal
│   └── siapkan_php84_rujukku.ps1
├── _archive/                # Arsip backup lama, zip snapshot, review dump, & view Blade legacy (di-ignore Git)
├── .gitignore
└── README.md
```

## Menjalankan Lokal

**Cara cepat:** klik dua kali `start-rujukku.bat` di folder utama. Skrip menyalakan MySQL XAMPP (port 3307) dan server Laravel (port 8000), lalu menampilkan alamat untuk laptop ini, laptop/HP lain di Wi-Fi yang sama, dan emulator. Tutup jendela "RujukKu Server" dan "RujukKu MySQL" untuk mematikan.

Akses dari perangkat lain di Wi-Fi yang sama: buka `http://<IP-laptop>:8000/login`. Jika tidak bisa terbuka, izinkan port 8000 di Windows Firewall (PowerShell sebagai Administrator):
`New-NetFirewallRule -DisplayName "RujukKu 8000" -Direction Inbound -Protocol TCP -LocalPort 8000 -Action Allow -Profile Private`
dan pastikan jaringan Wi-Fi diset sebagai *Private network*.

### Database
- `.env` memakai MySQL/MariaDB **XAMPP di port 3307** (database `rujukku_db`). Nyalakan MySQL dari XAMPP Control Panel sebelum backend.
- MySQL lain di mesin ini (port 3306 servis Windows, 3308 Laragon) **tidak** berisi `rujukku_db`.

### Backend (`backend/`)
`php` di PATH adalah PHP 8.0 (XAMPP), sedangkan Laravel 13 butuh PHP ≥ 8.3. Gunakan PHP 8.4 Laragon:
```powershell
.\scripts\siapkan_php84_rujukku.ps1        # sekali saja, menyiapkan php.ini
$php = 'C:\laragon\bin\php\php-8.4.12-nts-Win32-vs17-x64\php.exe'
cd backend
composer install
& $php artisan migrate --seed
npm install
npm run build
& $php artisan serve --host=0.0.0.0 --port=8000
```

### Dashboard web (admin & dokter)
- Buka `http://127.0.0.1:8000` → diarahkan ke `/login`.
- Masuk dengan akun dari `.env` (`RJK_ADMIN_EMAIL` / `RJK_ADMIN_PASSWORD`, atau akun dokter).
- Akun pasien ditolak di dashboard; pasien memakai aplikasi mobile.
- Semua halaman dashboard (Dashboard, Rujukan Masuk/Keluar, Pasien, Dokumen, Layanan, Laporan) memakai data asli database dan diperbarui otomatis tiap 10 detik (polling; berhenti sementara saat tab tersembunyi atau modal terbuka). Notifikasi & badge rujukan masuk diperbarui tiap 15 detik.
- Dashboard memanggil `/api/*` memakai sesi login web (Sanctum stateful). Jika membuka dashboard dari host selain `localhost`/`127.0.0.1`, tambahkan host tersebut ke `SANCTUM_STATEFUL_DOMAINS` di `.env`.
- Alur rujukan di menu Rujukan Masuk: Mulai Tinjau → Terima/Tolak → Jadwalkan → Tandai Selesai. Rujukan Keluar dapat dibatalkan dari detailnya.
- Aplikasi mobile menyinkronkan rujukan, antrean, dokumen, dan notifikasi pasien tiap 15 detik dan saat aplikasi kembali dibuka.

### Akun aplikasi pasien (aktivasi)

1. Petugas mendaftarkan pasien di **Pasien → Tambah Pasien** setelah mencocokkan identitas (KTP/BPJS). Begitu data tersimpan, kode aktivasi (format `XXXXX-XXXXX`, berlaku 24 jam, sekali pakai) langsung tampil di dashboard dan bisa **disalin** atau **dicetak** untuk diserahkan ke pasien.
2. Jika kode hilang/kedaluwarsa: detail pasien → **Buat Kode Aktivasi Baru** (kode lama otomatis dibatalkan). Status kode terakhir terlihat di detail pasien.
3. Pasien membuka aplikasi → **Daftar Sekarang** → isi kode aktivasi, email, dan password → akun langsung aktif dan masuk ke beranda.

### Aplikasi pasien di iPhone / browser (`/app`)

Aplikasi Flutter juga tersedia sebagai aplikasi web yang disajikan server RujukKu:

1. Build sekali (dan setiap kali kode `mobile/` berubah): klik dua kali `build-web-app.bat`
   (atau `flutter build web --release --base-href /app/ --output=../backend/public/app` dari folder `mobile`).
2. Jalankan `start-rujukku.bat`, lalu di iPhone (Wi-Fi yang sama) buka Safari ke `http://<IP-laptop>:8000/app/`.
3. Ketuk **Bagikan → Add to Home Screen / Tambahkan ke Layar Utama**. Ikon RujukKu muncul dan aplikasi terbuka layar penuh.

Catatan: alamat API mengikuti alamat halaman, jadi tidak perlu build ulang saat IP laptop berubah. Versi web menyimpan token login di `localStorage` browser (penyimpanan aman berbasis WebCrypto hanya tersedia di HTTPS). Permintaan dari `/app` memakai Bearer token dan tidak diperlakukan sebagai sesi dashboard (lihat `EnsureDashboardRequestsAreStateful`).

### Mobile (`mobile/`)
```powershell
cd mobile
flutter pub get
flutter analyze
# Android emulator (10.0.2.2 = localhost komputer host)
flutter run --dart-define=RUJUKKU_API_BASE_URL=http://10.0.2.2:8000/api
# HP fisik: ganti dengan IP LAN komputer, mis. http://192.168.1.10:8000/api
```
`flutter test` di Windows membutuhkan Visual Studio + workload "Desktop development with C++" karena paket `pdfrx` membangun pdfium secara native.
