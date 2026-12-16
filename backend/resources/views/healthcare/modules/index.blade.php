@extends('healthcare.layouts.app')

@php
    /*
    |--------------------------------------------------------------------------
    | RUJUKKU - SHARED HEALTHCARE MODULE VIEW
    |--------------------------------------------------------------------------
    | Dipakai bersama oleh halaman Data Pasien, Dokumen, Layanan, dan Laporan.
    | Seluruh isi dimuat langsung dari API RujukKu (resources/js/rujukku) dan
    | diperbarui otomatis; tidak ada data contoh di file ini.
    */

    $module = $module ?? 'patients';

    $modulePages = [
        'patients' => [
            'title' => 'Data Pasien',
            'eyebrow' => 'MANAJEMEN PASIEN',
            'description' => 'Kelola informasi pasien, aktivasi akun aplikasi, dan pantau status pelayanan.',
            'action' => 'Tambah Pasien',
            'action_icon' => '+',
            'stats' => [
                ['key' => 'total', 'label' => 'TOTAL PASIEN', 'note' => 'Pasien terdaftar', 'tone' => 'purple', 'icon' => 'P'],
                ['key' => 'active', 'label' => 'PASIEN AKTIF', 'note' => 'Berstatus aktif', 'tone' => 'green', 'icon' => 'A'],
                ['key' => 'app', 'label' => 'AKUN APLIKASI', 'note' => 'Sudah aktivasi aplikasi', 'tone' => 'blue', 'icon' => 'M'],
                ['key' => 'new', 'label' => 'PASIEN BARU', 'note' => 'Terdaftar bulan ini', 'tone' => 'pink', 'icon' => '＋'],
            ],
        ],
        'documents' => [
            'title' => 'Manajemen Dokumen',
            'eyebrow' => 'DOKUMEN KESEHATAN',
            'description' => 'Periksa dan verifikasi dokumen pasien serta berkas rujukan.',
            'action' => 'Unggah Dokumen',
            'action_icon' => '↑',
            'stats' => [
                ['key' => 'total', 'label' => 'TOTAL DOKUMEN', 'note' => 'Seluruh dokumen tersimpan', 'tone' => 'purple', 'icon' => 'D'],
                ['key' => 'verified', 'label' => 'TERVERIFIKASI', 'note' => 'Dokumen sudah diperiksa', 'tone' => 'green', 'icon' => '✓'],
                ['key' => 'pending', 'label' => 'MENUNGGU VERIFIKASI', 'note' => 'Perlu pemeriksaan', 'tone' => 'yellow', 'icon' => '…'],
                ['key' => 'rejected', 'label' => 'DITOLAK', 'note' => 'Perlu diunggah ulang', 'tone' => 'pink', 'icon' => '!'],
            ],
        ],
        'services' => [
            'title' => 'Manajemen Layanan',
            'eyebrow' => 'LAYANAN KESEHATAN',
            'description' => 'Kelola layanan, kapasitas, dan antrean pasien yang dipesan dari aplikasi.',
            'action' => 'Tambah Layanan',
            'action_icon' => '+',
            'stats' => [
                ['key' => 'total', 'label' => 'TOTAL LAYANAN', 'note' => 'Layanan terdaftar', 'tone' => 'purple', 'icon' => 'L'],
                ['key' => 'active', 'label' => 'LAYANAN AKTIF', 'note' => 'Siap menerima pasien', 'tone' => 'green', 'icon' => '✓'],
                ['key' => 'inactive', 'label' => 'NONAKTIF', 'note' => 'Sedang tidak tersedia', 'tone' => 'yellow', 'icon' => '…'],
                ['key' => 'today', 'label' => 'ANTREAN HARI INI', 'note' => 'Booking pasien hari ini', 'tone' => 'blue', 'icon' => 'A'],
            ],
        ],
        'reports' => [
            'title' => 'Laporan & Analitik',
            'eyebrow' => 'RINGKASAN AKTIVITAS',
            'description' => 'Ringkasan rujukan dan kinerja fasilitas dari data aktual.',
            'action' => 'Unduh Laporan',
            'action_icon' => '↓',
            'stats' => [
                ['key' => 'total', 'label' => 'TOTAL RUJUKAN', 'note' => 'Seluruh rujukan', 'tone' => 'purple', 'icon' => 'R'],
                ['key' => 'incoming', 'label' => 'RUJUKAN MASUK', 'note' => 'Diterima fasilitas', 'tone' => 'blue', 'icon' => '↓'],
                ['key' => 'outgoing', 'label' => 'RUJUKAN KELUAR', 'note' => 'Dikirim ke fasilitas lain', 'tone' => 'pink', 'icon' => '↑'],
                ['key' => 'completed', 'label' => 'SELESAI', 'note' => 'Persentase penyelesaian', 'tone' => 'green', 'icon' => '✓'],
            ],
        ],
    ];

    $page = $modulePages[$module] ?? $modulePages['patients'];
@endphp

@section('title', $page['title'])
@section('page-heading', $page['title'])

@section('content')
<div class="hc-module hc-live" data-page-module="{{ $module }}" data-live-page="{{ $module }}">

    {{-- PAGE HEADER --}}
    <div class="hc-module__top">
        <div>
            <p class="hc-module__eyebrow">{{ $page['eyebrow'] }}</p>
            <h1 class="hc-module__title">{{ $page['title'] }}</h1>
            <p class="hc-module__subtitle">{{ $page['description'] }}</p>
        </div>

        <div class="hc-module__actions">
            <button type="button" class="hc-button hc-button--primary" data-primary-action>
                <span aria-hidden="true">{{ $page['action_icon'] }}</span>
                {{ $page['action'] }}
            </button>
        </div>
    </div>

    {{-- SUMMARY CARDS --}}
    <div class="hc-stats-grid">
        @foreach ($page['stats'] as $stat)
            <article class="hc-stat-card hc-stat-card--{{ $stat['tone'] }}">
                <div class="hc-stat-card__top">
                    <span class="hc-stat-icon" aria-hidden="true">{{ $stat['icon'] }}</span>
                    <span>{{ $stat['label'] }}</span>
                </div>
                <strong data-stat="{{ $stat['key'] }}">–</strong>
                <small data-stat-note="{{ $stat['key'] }}">{{ $stat['note'] }}</small>
            </article>
        @endforeach
    </div>

    {{-- =====================================================
         PAGE: DATA PASIEN
    ====================================================== --}}
    @if ($module === 'patients')
        <section class="hc-panel">
            <div class="hc-panel__header">
                <div>
                    <h2>Daftar Pasien</h2>
                    <p>Pasien terdaftar beserta status akun aplikasi mobile RujukKu.</p>
                </div>
                <span class="hc-panel__counter" data-counter>Memuat...</span>
            </div>

            <div class="hc-toolbar">
                <label class="hc-search">
                    <svg class="hc-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5"></path></svg>
                    <input type="search" placeholder="Cari nama, NIK, atau No. RM..." aria-label="Cari pasien" data-search>
                </label>
                <select class="hc-select" aria-label="Filter pasien" data-filter>
                    <option value="">Semua Pasien</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Tidak Aktif</option>
                    <option value="app">Sudah punya akun aplikasi</option>
                    <option value="no-app">Belum punya akun aplikasi</option>
                </select>
            </div>

            <div class="hc-table-wrap">
                <table class="hc-table">
                    <thead>
                        <tr>
                            <th>Pasien</th>
                            <th>No. Rekam Medis</th>
                            <th>NIK</th>
                            <th>Fasilitas</th>
                            <th>Terdaftar</th>
                            <th>Akun Aplikasi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody data-rows>
                        <tr class="hc-table__loading"><td colspan="7">Memuat data pasien...</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="hc-panel__footer">
                <span data-footer-count>Menampilkan 0 pasien</span>
                <span class="hc-muted">Buat kode aktivasi agar pasien dapat masuk ke aplikasi mobile.</span>
            </div>
        </section>

    {{-- =====================================================
         PAGE: DOKUMEN
    ====================================================== --}}
    @elseif ($module === 'documents')
        <div class="hc-document-grid">
            <article class="hc-document-card">
                <span class="hc-document-card__icon hc-document-card__icon--purple">ID</span>
                <div><strong>Identitas &amp; Asuransi</strong><small data-category-count="identity">– dokumen</small></div>
                <span class="hc-document-card__arrow">›</span>
            </article>
            <article class="hc-document-card">
                <span class="hc-document-card__icon hc-document-card__icon--blue">↗</span>
                <div><strong>Surat Rujukan</strong><small data-category-count="referral_letter">– dokumen</small></div>
                <span class="hc-document-card__arrow">›</span>
            </article>
            <article class="hc-document-card">
                <span class="hc-document-card__icon hc-document-card__icon--green">✓</span>
                <div><strong>Hasil Pemeriksaan &amp; Rekam Medis</strong><small data-category-count="medical">– dokumen</small></div>
                <span class="hc-document-card__arrow">›</span>
            </article>
            <article class="hc-document-card">
                <span class="hc-document-card__icon hc-document-card__icon--pink">＋</span>
                <div><strong>Dokumen Pendukung &amp; Lainnya</strong><small data-category-count="support">– dokumen</small></div>
                <span class="hc-document-card__arrow">›</span>
            </article>
        </div>

        <section class="hc-panel">
            <div class="hc-panel__header">
                <div>
                    <h2>Daftar Dokumen</h2>
                    <p>Dokumen yang diunggah pasien dari aplikasi dan berkas yang dilampirkan pada rujukan.</p>
                </div>
                <span class="hc-panel__counter" data-counter>Memuat...</span>
            </div>

            <div class="hc-toolbar">
                <label class="hc-search">
                    <svg class="hc-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5"></path></svg>
                    <input type="search" placeholder="Cari nama dokumen, pasien, atau kode rujukan..." aria-label="Cari dokumen" data-search>
                </label>
                <select class="hc-select" aria-label="Filter status dokumen" data-filter>
                    <option value="">Semua Status</option>
                    <option value="pending">Menunggu</option>
                    <option value="verified">Terverifikasi</option>
                    <option value="rejected">Ditolak</option>
                </select>
            </div>

            <div class="hc-table-wrap">
                <table class="hc-table">
                    <thead>
                        <tr>
                            <th>Dokumen</th>
                            <th>Kategori</th>
                            <th>Nama Pasien</th>
                            <th>Sumber</th>
                            <th>Tanggal Unggah</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody data-rows>
                        <tr class="hc-table__loading"><td colspan="7">Memuat dokumen...</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="hc-panel__footer">
                <span data-footer-count>Menampilkan 0 dokumen</span>
                <span class="hc-muted">Hasil verifikasi langsung terlihat oleh pasien di aplikasi.</span>
            </div>
        </section>

    {{-- =====================================================
         PAGE: LAYANAN
    ====================================================== --}}
    @elseif ($module === 'services')
        <section class="hc-panel">
            <div class="hc-panel__header">
                <div>
                    <h2>Daftar Layanan Kesehatan</h2>
                    <p>Kapasitas harian dan antrean yang dipesan pasien melalui aplikasi.</p>
                </div>
                <span class="hc-panel__counter" data-counter>Memuat...</span>
            </div>

            <div class="hc-toolbar">
                <label class="hc-search">
                    <svg class="hc-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5"></path></svg>
                    <input type="search" placeholder="Cari layanan atau fasilitas..." aria-label="Cari layanan" data-search>
                </label>
                <select class="hc-select" aria-label="Filter status layanan" data-filter>
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>

            <div class="hc-service-list" data-rows>
                <div class="hc-loading-row">Memuat layanan...</div>
            </div>
            <div class="hc-panel__footer">
                <span data-footer-count>Menampilkan 0 layanan</span>
                <span class="hc-muted">Antrean dihitung dari jadwal praktik hari ini.</span>
            </div>
        </section>

    {{-- =====================================================
         PAGE: LAPORAN
    ====================================================== --}}
    @elseif ($module === 'reports')
        <section class="hc-panel">
            <div class="hc-report-filter">
                <div>
                    <strong>Tren Rujukan</strong>
                    <small data-chart-caption>Perbandingan rujukan masuk dan keluar.</small>
                </div>
                <div class="hc-report-filter__controls">
                    <select class="hc-select" aria-label="Pilih periode laporan" data-report-period>
                        <option value="6" selected>6 Bulan Terakhir</option>
                        <option value="12">12 Bulan Terakhir</option>
                    </select>
                </div>
            </div>

            <div class="hc-bar-chart" role="img" aria-label="Grafik perbandingan rujukan masuk dan keluar" data-report-chart></div>
            <div class="hc-chart-legend">
                <span><i style="display:inline-block;width:8px;height:8px;border-radius:3px;background:#9276cd;margin-right:5px"></i>Rujukan Masuk</span>
                <span><i style="display:inline-block;width:8px;height:8px;border-radius:3px;background:#df93b2;margin-right:5px"></i>Rujukan Keluar</span>
            </div>
        </section>

        <section class="hc-panel">
            <div class="hc-panel__header">
                <div>
                    <h2>Ringkasan Status Rujukan</h2>
                    <p>Jumlah rujukan per status dan prioritas.</p>
                </div>
            </div>
            <div class="hc-summary-list" data-report-summary></div>
        </section>

        <section class="hc-panel">
            <div class="hc-panel__header">
                <div>
                    <h2>Kinerja Fasilitas</h2>
                    <p>Rujukan yang diterima setiap fasilitas tujuan.</p>
                </div>
            </div>
            <div class="hc-table-wrap">
                <table class="hc-table hc-report-table">
                    <thead>
                        <tr>
                            <th>Fasilitas</th>
                            <th>Total</th>
                            <th>Menunggu</th>
                            <th>Diterima/Terjadwal</th>
                            <th>Selesai</th>
                            <th>Ditolak/Batal</th>
                            <th>Tingkat Selesai</th>
                        </tr>
                    </thead>
                    <tbody data-report-facilities>
                        <tr class="hc-table__loading"><td colspan="7">Memuat laporan...</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    @endif

</div>
@endsection
