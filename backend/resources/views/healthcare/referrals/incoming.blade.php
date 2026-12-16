@extends('healthcare.layouts.app')

@section('title', 'Rujukan Masuk')

@section('content')


<section class="hc-module hc-live" data-page-module="incoming" data-live-page="incoming">

    {{-- PAGE HEADER --}}
    <div class="hc-module__top">
        <div>
            <div class="hc-module__eyebrow">MANAJEMEN RUJUKAN</div>
            <h1 class="hc-module__title">Rujukan Masuk</h1>
            <p class="hc-module__subtitle">
                Kelola, tinjau, dan pantau permintaan rujukan pasien dari fasilitas kesehatan lain.
            </p>
        </div>

        <div class="hc-module__actions">
            <button
                type="button"
                class="hc-button hc-button--soft"
                data-export
            >
                <svg class="hc-icon"><use href="#hc-i-chart"></use></svg>
                Ekspor Data
            </button>
        </div>
    </div>

    {{-- STATISTICS --}}
    <div class="hc-stats-grid">

        <article class="hc-stat-card hc-stat-card--purple">
            <div class="hc-stat-card__top">
                <span>Total Rujukan Masuk</span>
                <span class="hc-stat-icon">
                    <svg class="hc-icon"><use href="#hc-i-inbox"></use></svg>
                </span>
            </div>
            <strong data-stat="total">–</strong>
            <small>Seluruh rujukan yang diterima</small>
        </article>

        <article class="hc-stat-card hc-stat-card--yellow">
            <div class="hc-stat-card__top">
                <span>Menunggu</span>
                <span class="hc-stat-icon">
                    <svg class="hc-icon"><use href="#hc-i-clock"></use></svg>
                </span>
            </div>
            <strong data-stat="pending">–</strong>
            <small>Perlu segera ditindaklanjuti</small>
        </article>

        <article class="hc-stat-card hc-stat-card--blue">
            <div class="hc-stat-card__top">
                <span>Sedang Ditinjau</span>
                <span class="hc-stat-icon">
                    <svg class="hc-icon"><use href="#hc-i-activity"></use></svg>
                </span>
            </div>
            <strong data-stat="under_review">–</strong>
            <small>Dalam proses pemeriksaan</small>
        </article>

        <article class="hc-stat-card hc-stat-card--green">
            <div class="hc-stat-card__top">
                <span>Diterima</span>
                <span class="hc-stat-icon">
                    <svg class="hc-icon"><use href="#hc-i-check"></use></svg>
                </span>
            </div>
            <strong data-stat="accepted">–</strong>
            <small>Diterima &amp; terjadwal</small>
        </article>

    </div>

    {{-- WORKFLOW INFORMATION --}}
    <div class="hc-panel hc-incoming-workflow">
        <div class="hc-panel__header">
            <div>
                <h2>Alur Pengelolaan Rujukan</h2>
                <p>Tahapan penanganan rujukan masuk pada fasilitas kesehatan.</p>
            </div>
            <span class="hc-pill hc-pill--info">Alur Informasi</span>
        </div>

        <div class="hc-workflow-grid">

            <div class="hc-workflow-item">
                <span class="hc-workflow-number">01</span>
                <div>
                    <strong>Rujukan Diterima</strong>
                    <small>Permintaan masuk dari fasilitas pengirim.</small>
                </div>
            </div>

            <div class="hc-workflow-connector"></div>

            <div class="hc-workflow-item">
                <span class="hc-workflow-number">02</span>
                <div>
                    <strong>Verifikasi</strong>
                    <small>Periksa data pasien dan dokumen pendukung.</small>
                </div>
            </div>

            <div class="hc-workflow-connector"></div>

            <div class="hc-workflow-item">
                <span class="hc-workflow-number">03</span>
                <div>
                    <strong>Keputusan</strong>
                    <small>Terima atau berikan catatan perbaikan.</small>
                </div>
            </div>

        </div>
    </div>

    {{-- MAIN TABLE --}}
    <div class="hc-panel">

        <div class="hc-panel__header">
            <div>
                <h2>Daftar Rujukan Masuk</h2>
                <p>
                    Informasi permintaan rujukan pasien dari fasilitas kesehatan pengirim.
                </p>
            </div>

            <span class="hc-panel__counter" data-counter>Memuat...</span>
        </div>

        {{-- SEARCH AND FILTER --}}
        <div class="hc-toolbar">

            <label class="hc-search">
                <svg class="hc-icon">
                    <use href="#hc-i-search"></use>
                </svg>

                <input
                    type="search"
                    placeholder="Cari ID rujukan, nama pasien, atau fasilitas..."
                    data-search
                >
            </label>

            <select class="hc-select" data-filter aria-label="Filter status">
                <option value="">Semua Status</option>
                <option value="pending">Menunggu</option>
                <option value="under_review">Ditinjau</option>
                <option value="accepted">Diterima</option>
                <option value="scheduled">Terjadwal</option>
                <option value="completed">Selesai</option>
                <option value="rejected">Ditolak</option>
                <option value="cancelled">Dibatalkan</option>
            </select>

        </div>

        {{-- REFERRAL TABLE --}}
        <div class="hc-table-wrap">
            <table class="hc-table">

                <thead>
                    <tr>
                        <th>ID Rujukan</th>
                        <th>Informasi Pasien</th>
                        <th>Fasilitas Pengirim</th>
                        <th>Tanggal</th>
                        <th>Prioritas</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody data-rows>
                    <tr class="hc-table__loading"><td colspan="7">Memuat data rujukan masuk...</td></tr>
                </tbody>
            </table>
        </div>

        <div class="hc-panel__footer">
            <span data-footer-count>Menampilkan 0 rujukan</span>
            <span class="hc-muted">Klik Detail untuk meninjau, menerima, menolak, atau menjadwalkan.</span>
        </div>

    </div>

    {{-- ADDITIONAL INFORMATION --}}
    <div class="hc-incoming-bottom">

        <div class="hc-panel">
            <div class="hc-panel__header">
                <div>
                    <h2>Prioritas Penanganan</h2>
                    <p>Perhatikan tingkat prioritas pada setiap permintaan rujukan.</p>
                </div>
            </div>

            <div class="hc-priority-info">
                <div class="hc-priority-info__item">
                    <span class="hc-priority-dot hc-priority-dot--high"></span>
                    <div>
                        <strong>Prioritas Tinggi</strong>
                        <small>Perlu ditinjau dan ditindaklanjuti lebih dahulu.</small>
                    </div>
                </div>

                <div class="hc-priority-info__item">
                    <span class="hc-priority-dot hc-priority-dot--normal"></span>
                    <div>
                        <strong>Prioritas Normal</strong>
                        <small>Diproses sesuai antrean dan kebutuhan layanan.</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="hc-note">
            <span class="hc-note__icon">
                <svg class="hc-icon"><use href="#hc-i-shield"></use></svg>
            </span>
            <div>
                <strong>Informasi pengelolaan rujukan</strong>
                <p>
                    Pastikan informasi identitas pasien, fasilitas pengirim,
                    dan dokumen pendukung diperiksa sebelum keputusan rujukan dibuat.
                    Setiap keputusan langsung tersimpan dan terlihat oleh pasien di aplikasi RujukKu.
                </p>
            </div>
        </div>

    </div>

</section>
@endsection