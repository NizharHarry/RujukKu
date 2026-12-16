@extends('healthcare.layouts.app')

@section('title', 'Rujukan Keluar')
@section('page-heading', 'Rujukan Keluar')


@push('head')
<style>
    /* Seluruh aturan hanya berlaku di halaman Rujukan Keluar. */
    .hc-outgoing-page .hc-outgoing-section {
        padding-top: 19px;
        margin-top: 19px;
        border-top: 1px solid #f0eaf5;
    }

    .hc-outgoing-page .hc-outgoing-section:first-of-type {
        padding-top: 0;
        margin-top: 0;
        border-top: 0;
    }

    .hc-outgoing-page .hc-outgoing-section__heading {
        display: flex;
        align-items: center;
        gap: 11px;
        margin-bottom: 14px;
    }

    .hc-outgoing-page .hc-outgoing-section__number {
        display: grid;
        width: 29px;
        height: 29px;
        flex: 0 0 29px;
        place-items: center;
        border: 1px solid #fff;
        border-radius: 10px;
        background: linear-gradient(145deg, #f1eafa, #e8def7);
        box-shadow: 2px 3px 7px rgba(143, 121, 177, .10), inset 1px 1px 2px #fff;
        color: #8067b3;
        font-size: 9px;
        font-weight: 900;
    }

    .hc-outgoing-page .hc-outgoing-section__heading h3 {
        margin: 0;
        color: #57446f;
        font-size: 10px;
        font-weight: 900;
    }

    .hc-outgoing-page .hc-outgoing-help {
        display: block;
        margin-top: 5px;
        color: #a092b2;
        font-size: 8px;
        line-height: 1.55;
        font-weight: 500;
    }

    .hc-outgoing-page .hc-required-note {
        margin: 0 0 12px;
        color: #a092b2;
        font-size: 8px;
    }

    .hc-outgoing-page .hc-required-note b,
    .hc-outgoing-page .hc-field > span b {
        color: #d77b8d;
    }

    .hc-outgoing-page .hc-upload-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }

    .hc-outgoing-page .hc-upload-card {
        display: flex;
        min-width: 0;
        min-height: 148px;
        flex-direction: column;
        align-items: flex-start;
        gap: 11px;
        padding: 14px;
        border: 1px solid #eee7f4;
        border-radius: 16px;
        background: linear-gradient(145deg, #fff, #faf7fd);
        box-shadow: 4px 5px 11px rgba(143, 121, 177, .07), inset 1px 1px 2px #fff;
        transition: border-color .2s ease, transform .2s ease, box-shadow .2s ease;
    }

    .hc-outgoing-page .hc-upload-card:focus-within,
    .hc-outgoing-page .hc-upload-card:hover {
        border-color: #d8c9ed;
        box-shadow: 5px 7px 13px rgba(143, 121, 177, .10), inset 1px 1px 2px #fff;
    }

    .hc-outgoing-page .hc-upload-card__top {
        display: flex;
        width: 100%;
        align-items: flex-start;
        justify-content: space-between;
        gap: 8px;
    }

    .hc-outgoing-page .hc-upload-card__icon {
        display: grid;
        width: 35px;
        height: 35px;
        flex: 0 0 35px;
        place-items: center;
        border-radius: 11px;
        background: #eee5fa;
        color: #8260bd;
    }

    .hc-outgoing-page .hc-upload-card:nth-child(2) .hc-upload-card__icon {
        background: #eaf3fc;
        color: #568dbb;
    }

    .hc-outgoing-page .hc-upload-card:nth-child(3) .hc-upload-card__icon {
        background: #e9f8ef;
        color: #559775;
    }

    .hc-outgoing-page .hc-upload-card__icon svg {
        width: 17px;
        height: 17px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .hc-outgoing-page .hc-upload-card__title {
        margin: 0;
        color: #5d4b75;
        font-size: 9px;
        font-weight: 900;
    }

    .hc-outgoing-page .hc-upload-card__description {
        margin: 5px 0 0;
        color: #a092b2;
        font-size: 8px;
        line-height: 1.55;
    }

    .hc-outgoing-page .hc-upload-badge {
        display: inline-flex;
        min-height: 21px;
        align-items: center;
        padding: 3px 8px;
        border-radius: 20px;
        background: #f0ebf8;
        color: #8873b1;
        font-size: 7px;
        font-weight: 900;
        white-space: nowrap;
    }

    .hc-outgoing-page .hc-upload-badge--required {
        background: #fbeaf0;
        color: #b76f8c;
    }

    .hc-outgoing-page .hc-upload-action {
        position: relative;
        display: inline-flex;
        min-height: 30px;
        align-items: center;
        justify-content: center;
        gap: 7px;
        overflow: hidden;
        padding: 0 11px;
        border: 1px solid #e9e0f2;
        border-radius: 10px;
        background: linear-gradient(145deg, #fff, #f3edf9);
        box-shadow: 2px 3px 7px rgba(143, 121, 177, .08), inset 1px 1px 2px #fff;
        color: #8069ad;
        font-family: inherit;
        font-size: 8px;
        font-weight: 850;
        cursor: pointer;
        transition: transform .2s ease, border-color .2s ease;
    }

    .hc-outgoing-page .hc-upload-action:hover {
        transform: translateY(-1px);
        border-color: #cfbde7;
    }

    .hc-outgoing-page .hc-upload-action:focus-within {
        outline: 3px solid rgba(150, 125, 204, .20);
        outline-offset: 2px;
    }

    .hc-outgoing-page .hc-upload-action input[type="file"] {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
    }

    .hc-outgoing-page .hc-upload-list {
        display: flex;
        width: 100%;
        flex-direction: column;
        gap: 6px;
        margin-top: auto;
    }

    .hc-outgoing-page .hc-upload-file {
        display: flex;
        min-width: 0;
        align-items: center;
        gap: 7px;
        padding: 7px 8px;
        border: 1px solid #eee8f4;
        border-radius: 9px;
        background: #fff;
    }

    .hc-outgoing-page .hc-upload-file__name {
        min-width: 0;
        flex: 1;
        overflow: hidden;
        color: #6e5b85;
        font-size: 8px;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .hc-outgoing-page .hc-upload-file__size {
        flex: 0 0 auto;
        color: #a092b2;
        font-size: 7px;
    }

    .hc-outgoing-page .hc-upload-file__remove {
        display: grid;
        width: 21px;
        height: 21px;
        flex: 0 0 21px;
        place-items: center;
        border: 0;
        border-radius: 7px;
        background: #fbeaf0;
        color: #b76f8c;
        font-size: 12px;
        cursor: pointer;
    }

    .hc-outgoing-page .hc-upload-feedback {
        min-height: 12px;
        margin: 0;
        color: #a092b2;
        font-size: 7px;
        line-height: 1.45;
    }

    .hc-outgoing-page .hc-upload-feedback.is-error {
        color: #b76f8c;
        font-weight: 800;
    }

    .hc-outgoing-page .hc-upload-feedback.is-success {
        color: #559775;
    }

    .hc-outgoing-page .hc-upload-note {
        display: flex;
        align-items: flex-start;
        gap: 8px;
        padding: 10px 12px;
        margin-top: 12px;
        border: 1px solid #e8e0f2;
        border-radius: 11px;
        background: #f8f4fc;
        color: #8e7da5;
        font-size: 8px;
        line-height: 1.6;
    }

    .hc-outgoing-page .hc-upload-note strong {
        color: #715b96;
    }

    .hc-outgoing-page .hc-outgoing-feedback {
        padding: 10px 12px;
        margin-top: 13px;
        border: 1px solid #cfe8d8;
        border-radius: 11px;
        background: #eff8f2;
        color: #4f8b68;
        font-size: 8px;
        line-height: 1.6;
    }

    .hc-outgoing-page .hc-outgoing-feedback[hidden] {
        display: none;
    }

    @media (max-width: 900px) {
        .hc-outgoing-page .hc-upload-grid {
            grid-template-columns: 1fr;
        }

        .hc-outgoing-page .hc-upload-card {
            min-height: 0;
        }
    }

    @media (max-width: 650px) {
        .hc-outgoing-page .hc-form-grid {
            grid-template-columns: 1fr;
        }

        .hc-outgoing-page .hc-field--full {
            grid-column: auto;
        }
    }
</style>
@endpush

@section('content')
<section class="hc-module hc-outgoing-page hc-live" data-page-module="outgoing" data-live-page="outgoing">

    {{-- PAGE HEADER --}}
    <div class="hc-module__top">
        <div>
            <p class="hc-module__eyebrow">MANAJEMEN RUJUKAN</p>
            <h1 class="hc-module__title">Rujukan Keluar</h1>
            <p class="hc-module__subtitle">
                Buat dan pantau pengiriman rujukan pasien ke fasilitas kesehatan tujuan.
            </p>
        </div>
        <div class="hc-module__actions">
            <button
                class="hc-button hc-button--primary"
                type="button"
                data-scroll-to="form-rujukan"
            >
                <span aria-hidden="true">＋</span>
                Buat Rujukan
            </button>
        </div>
    </div>

    {{-- SUMMARY CARDS --}}
    <div class="hc-stats-grid">
        <article class="hc-stat-card hc-stat-card--purple">
            <div class="hc-stat-card__top">
                <span>Total Rujukan</span>
                <span class="hc-stat-icon"><svg class="hc-icon"><use href="#hc-i-send"></use></svg></span>
            </div>
            <strong data-stat="total">–</strong>
            <small>Seluruh rujukan keluar</small>
        </article>

        <article class="hc-stat-card hc-stat-card--yellow">
            <div class="hc-stat-card__top">
                <span>Menunggu</span>
                <span class="hc-stat-icon"><svg class="hc-icon"><use href="#hc-i-clock"></use></svg></span>
            </div>
            <strong data-stat="waiting">–</strong>
            <small>Belum diputuskan fasilitas tujuan</small>
        </article>

        <article class="hc-stat-card hc-stat-card--blue">
            <div class="hc-stat-card__top">
                <span>Diterima / Terjadwal</span>
                <span class="hc-stat-icon"><svg class="hc-icon"><use href="#hc-i-activity"></use></svg></span>
            </div>
            <strong data-stat="accepted">–</strong>
            <small>Disetujui fasilitas tujuan</small>
        </article>

        <article class="hc-stat-card hc-stat-card--green">
            <div class="hc-stat-card__top">
                <span>Selesai</span>
                <span class="hc-stat-icon"><svg class="hc-icon"><use href="#hc-i-check"></use></svg></span>
            </div>
            <strong data-stat="completed">–</strong>
            <small>Pelayanan rujukan tuntas</small>
        </article>
    </div>

    {{-- REFERRAL FORM --}}
    <div class="hc-panel" id="form-rujukan">
        <div class="hc-panel__header">
            <div>
                <h2>Buat Rujukan Baru</h2>
                <p>Isi identitas pasien, tentukan fasilitas tujuan, lalu lampirkan dokumen rujukan.</p>
            </div>
            <span class="hc-pill hc-pill--success">Terhubung ke database</span>
        </div>

        <form
            class="hc-form hc-outgoing-form"
            data-outgoing-form
            method="POST"
            enctype="multipart/form-data"
            novalidate
        >
            {{-- 01: PATIENT IDENTITY --}}
            <section class="hc-outgoing-section">
                <div class="hc-outgoing-section__heading">
                    <span class="hc-outgoing-section__number">01</span>
                    <div>
                        <h3>Identitas Pasien</h3>
                    </div>
                </div>

                <p class="hc-required-note"><b>*</b> Wajib diisi. Pilih pasien terdaftar atau isi identitas pasien baru (otomatis didaftarkan).</p>

                <div class="hc-form-grid">
                    <label class="hc-field hc-field--full">
                        <span>Pasien Terdaftar</span>
                        <select class="hc-select" data-patient-picker>
                            <option value="">Memuat daftar pasien...</option>
                        </select>
                    </label>

                    <label class="hc-field">
                        <span>Nama Pasien <b>*</b></span>
                        <input
                            class="hc-input"
                            name="patient_name"
                            type="text"
                            placeholder="Masukkan nama lengkap pasien"
                            autocomplete="name"
                            maxlength="120"
                            required
                        >
                    </label>

                    <label class="hc-field">
                        <span>NIK Pasien <b>*</b></span>
                        <input
                            class="hc-input"
                            name="patient_nik"
                            type="text"
                            inputmode="numeric"
                            minlength="16"
                            maxlength="16"
                            pattern="[0-9]{16}"
                            placeholder="Masukkan 16 digit NIK"
                            autocomplete="off"
                            required
                        >
                        <small class="hc-outgoing-help">NIK harus terdiri dari tepat 16 angka.</small>
                    </label>
                </div>
            </section>

            {{-- 02: REFERRAL DESTINATION --}}
            <section class="hc-outgoing-section">
                <div class="hc-outgoing-section__heading">
                    <span class="hc-outgoing-section__number">02</span>
                    <div>
                        <h3>Informasi Tujuan Rujukan</h3>
                    </div>
                </div>

                <div class="hc-form-grid">
                    <label class="hc-field" data-source-field>
                        <span>Fasilitas Asal <b>*</b></span>
                        <select class="hc-select" name="referring_facility_id" data-source-select>
                            <option value="">Memuat fasilitas...</option>
                        </select>
                        <small class="hc-outgoing-help" data-source-help></small>
                    </label>

                    <label class="hc-field">
                        <span>Fasilitas Tujuan <b>*</b></span>
                        <select class="hc-select" name="destination" required data-destination-select>
                            <option value="">Memuat fasilitas...</option>
                        </select>
                    </label>

                    <label class="hc-field">
                        <span>Poli / Spesialis Tujuan <b>*</b></span>
                        <select class="hc-select" name="specialty" required data-specialty-select>
                            <option value="">Pilih fasilitas tujuan terlebih dahulu</option>
                        </select>
                    </label>

                    <label class="hc-field">
                        <span>Prioritas Rujukan <b>*</b></span>
                        <select class="hc-select" name="priority" required>
                            <option value="">Pilih prioritas</option>
                            <option value="Normal">Normal</option>
                            <option value="Urgent">Urgent</option>
                            <option value="Emergency">Emergency</option>
                        </select>
                        <small class="hc-outgoing-help">Pilih sesuai penilaian klinis dokter. Kondisi gawat darurat tetap mengikuti prosedur kegawatdaruratan.</small>
                    </label>

                    <label class="hc-field hc-field--full">
                        <span>Alasan Rujukan <b>*</b></span>
                        <textarea class="hc-textarea" name="reason" rows="3" minlength="5" maxlength="5000" required placeholder="Diagnosis kerja, kondisi klinis, dan alasan pasien perlu dirujuk"></textarea>
                    </label>

                    <label class="hc-field hc-field--full">
                        <span>Catatan Tambahan</span>
                        <textarea class="hc-textarea" name="notes" rows="2" maxlength="5000" placeholder="Opsional: terapi yang sudah diberikan, alergi, dsb."></textarea>
                    </label>
                </div>
            </section>

            {{-- 03: DOCUMENT UPLOADS --}}
            <section class="hc-outgoing-section">
                <div class="hc-outgoing-section__heading">
                    <span class="hc-outgoing-section__number">03</span>
                    <div>
                        <h3>Dokumen Rujukan</h3>
                    </div>
                </div>

                <p class="hc-required-note"><b>*</b> Surat rujukan wajib dilampirkan. Hasil pemeriksaan dan dokumen pendukung bersifat sesuai ketersediaan serta kebutuhan klinis.</p>

                <div class="hc-upload-grid">
                    {{-- REFERRAL LETTER --}}
                    <article class="hc-upload-card">
                        <div class="hc-upload-card__top">
                            <span class="hc-upload-card__icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M7 3h7l5 5v12a1.5 1.5 0 0 1-1.5 1.5h-10A1.5 1.5 0 0 1 6 20V4.5A1.5 1.5 0 0 1 7.5 3Z"/>
                                    <path d="M14 3v5h5M9 13h6M9 17h6"/>
                                </svg>
                            </span>
                            <span class="hc-upload-badge hc-upload-badge--required">Wajib</span>
                        </div>
                        <div>
                            <h4 class="hc-upload-card__title">Surat Rujukan <b>*</b></h4>
                            <p class="hc-upload-card__description">Surat rujukan resmi yang memuat alasan dan tujuan rujukan.</p>
                        </div>
                        <label class="hc-upload-action">
                            <span aria-hidden="true">＋</span> Pilih File
                            <input
                                type="file"
                                name="referral_letter"
                                accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                data-upload-input
                                data-max-files="1"
                                required
                            >
                        </label>
                        <div class="hc-upload-list" data-file-list></div>
                        <p class="hc-upload-feedback" data-upload-feedback aria-live="polite">PDF atau Word · 1 file</p>
                    </article>

                    {{-- EXAMINATION RESULTS --}}
                    <article class="hc-upload-card">
                        <div class="hc-upload-card__top">
                            <span class="hc-upload-card__icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M4 4h16v16H4z"/>
                                    <path d="M7 15h2l2-6 3 8 2-4h2"/>
                                </svg>
                            </span>
                            <span class="hc-upload-badge">Opsional</span>
                        </div>
                        <div>
                            <h4 class="hc-upload-card__title">Hasil Pemeriksaan</h4>
                            <p class="hc-upload-card__description">Lampirkan hasil laboratorium, radiologi, atau pemeriksaan penunjang yang relevan.</p>
                        </div>
                        <label class="hc-upload-action">
                            <span aria-hidden="true">＋</span> Pilih File
                            <input
                                type="file"
                                name="examination_results[]"
                                accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                data-upload-input
                                multiple
                            >
                        </label>
                        <div class="hc-upload-list" data-file-list></div>
                        <p class="hc-upload-feedback" data-upload-feedback aria-live="polite">PDF atau Word · Bisa lebih dari 1 file</p>
                    </article>

                    {{-- SUPPORTING DOCUMENTS --}}
                    <article class="hc-upload-card">
                        <div class="hc-upload-card__top">
                            <span class="hc-upload-card__icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M5 3.5h9l5 5v12H5z"/>
                                    <path d="M14 3.5v5h5M8 13h8M8 17h6"/>
                                </svg>
                            </span>
                            <span class="hc-upload-badge">Maks. 3 file</span>
                        </div>
                        <div>
                            <h4 class="hc-upload-card__title">Dokumen Pendukung</h4>
                            <p class="hc-upload-card__description">Contohnya resume medis, resep, atau dokumen pendukung lain.</p>
                        </div>
                        <label class="hc-upload-action">
                            <span aria-hidden="true">＋</span> Pilih File
                            <input
                                type="file"
                                name="supporting_documents[]"
                                accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                                data-upload-input
                                data-max-files="3"
                                multiple
                            >
                        </label>
                        <div class="hc-upload-list" data-file-list></div>
                        <p class="hc-upload-feedback" data-upload-feedback aria-live="polite">PDF atau Word · Maksimal 3 file</p>
                    </article>
                </div>

                <div class="hc-upload-note">
                    <span aria-hidden="true">ⓘ</span>
                    <span><strong>Periksa dokumen sebelum menyiapkan rujukan.</strong> Pastikan file dapat dibuka, tidak rusak, dan sesuai dengan pasien yang dirujuk. Batas maksimal 3 file hanya berlaku untuk kategori Dokumen Pendukung.</span>
                </div>
            </section>

            <div class="hc-outgoing-feedback" data-outgoing-feedback role="status" aria-live="polite" hidden>

            </div>

            <div class="hc-form__actions">
                <button type="reset" class="hc-button hc-button--soft">Reset</button>
                <button type="submit" class="hc-button hc-button--primary">
                    <svg class="hc-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m21.5 2.5-7 19-3.8-8.2-8.2-3.8 19-7Z"/><path d="m21.5 2.5-10.8 10.8"/></svg>
                    Kirim Rujukan
                </button>
            </div>
        </form>
    </div>

    {{-- OUTGOING REFERRAL HISTORY --}}
    <div class="hc-panel">
        <div class="hc-panel__header">
            <div>
                <h2>Riwayat Rujukan Keluar</h2>
                <p>Pantau status permintaan rujukan yang telah dibuat.</p>
            </div>
            <span class="hc-panel__counter" data-counter>Memuat...</span>
        </div>

        <div class="hc-toolbar">
            <label class="hc-search">
                <svg class="hc-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 4.5 4.5"></path></svg>
                <input type="search" placeholder="Cari pasien atau ID rujukan..." data-outgoing-search>
            </label>
            <select class="hc-select" data-outgoing-filter aria-label="Filter status rujukan">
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

        <div class="hc-table-wrap">
            <table class="hc-table">
                <thead>
                    <tr>
                        <th>ID Rujukan</th>
                        <th>Pasien</th>
                        <th>Fasilitas Tujuan</th>
                        <th>Tanggal</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody data-rows>
                    <tr class="hc-table__loading"><td colspan="7">Memuat riwayat rujukan keluar...</td></tr>
                </tbody>
            </table>
        </div>
        <div class="hc-panel__footer">
            <span data-outgoing-count>Menampilkan 0 rujukan</span>
            <span class="hc-muted">Status diperbarui otomatis saat fasilitas tujuan memproses rujukan.</span>
        </div>
    </div>
</section>

<script>
(() => {
    'use strict';

    const page = document.querySelector('.hc-outgoing-page');
    if (!page) return;

    const form = page.querySelector('[data-outgoing-form]');
    const nikInput = form?.querySelector('[name="patient_nik"]');
    const feedback = form?.querySelector('[data-outgoing-feedback]');
    const fileInputs = Array.from(form?.querySelectorAll('[data-upload-input]') ?? []);

    const allowedExtensions = new Set(['pdf', 'doc', 'docx']);

    function extensionOf(file) {
        return file.name.split('.').pop().toLowerCase();
    }

    function formatSize(bytes) {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
    }

    function setInputFiles(input, files) {
        const transfer = new DataTransfer();
        files.forEach((file) => transfer.items.add(file));
        input.files = transfer.files;
    }

    function renderFiles(input, files) {
        const card = input.closest('.hc-upload-card');
        const list = card?.querySelector('[data-file-list]');
        if (!list) return;

        list.replaceChildren();

        files.forEach((file, index) => {
            const row = document.createElement('div');
            row.className = 'hc-upload-file';

            const name = document.createElement('span');
            name.className = 'hc-upload-file__name';
            name.textContent = file.name;
            name.title = file.name;

            const size = document.createElement('span');
            size.className = 'hc-upload-file__size';
            size.textContent = formatSize(file.size);

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'hc-upload-file__remove';
            remove.textContent = '×';
            remove.setAttribute('aria-label', `Hapus file ${file.name}`);
            remove.addEventListener('click', () => {
                const currentFiles = Array.from(input.files);
                currentFiles.splice(index, 1);
                setInputFiles(input, currentFiles);
                renderFiles(input, currentFiles);
                setUploadMessage(input, currentFiles.length ? `${currentFiles.length} file dipilih.` : 'Belum ada file dipilih.', currentFiles.length ? 'success' : '');
            });

            row.append(name, size, remove);
            list.append(row);
        });
    }

    function setUploadMessage(input, message, state = '') {
        const card = input.closest('.hc-upload-card');
        const element = card?.querySelector('[data-upload-feedback]');
        if (!element) return;

        element.textContent = message;
        element.classList.toggle('is-error', state === 'error');
        element.classList.toggle('is-success', state === 'success');
    }

    fileInputs.forEach((input) => {
        input.addEventListener('change', () => {
            const selected = Array.from(input.files);
            const maxFiles = Number(input.dataset.maxFiles || 0);
            const validFiles = selected.filter((file) => allowedExtensions.has(extensionOf(file)));
            const invalidCount = selected.length - validFiles.length;
            let acceptedFiles = validFiles;
            let limitExceeded = false;

            if (maxFiles > 0 && acceptedFiles.length > maxFiles) {
                acceptedFiles = acceptedFiles.slice(0, maxFiles);
                limitExceeded = true;
            }

            setInputFiles(input, acceptedFiles);
            renderFiles(input, acceptedFiles);

            if (invalidCount > 0) {
                setUploadMessage(input, `${invalidCount} file tidak diterima. Gunakan format PDF atau Word (.doc/.docx).`, 'error');
            } else if (limitExceeded) {
                setUploadMessage(input, `Maksimal ${maxFiles} file. Hanya ${maxFiles} file pertama yang dipilih.`, 'error');
            } else if (acceptedFiles.length > 0) {
                setUploadMessage(input, `${acceptedFiles.length} file berhasil dipilih.`, 'success');
            } else {
                setUploadMessage(input, 'Belum ada file dipilih.');
            }
        });
    });

    // NIK hanya menerima angka dan maksimal 16 digit.
    nikInput?.addEventListener('input', () => {
        nikInput.value = nikInput.value.replace(/\D/g, '').slice(0, 16);
        nikInput.setCustomValidity(
            nikInput.value.length === 16 ? '' : 'NIK harus terdiri dari tepat 16 digit angka.'
        );
    });

    form?.addEventListener('reset', () => {
        window.setTimeout(() => {
            fileInputs.forEach((input) => {
                renderFiles(input, []);
                const card = input.closest('.hc-upload-card');
                const element = card?.querySelector('[data-upload-feedback]');
                if (element) {
                    element.classList.remove('is-error', 'is-success');
                    element.textContent = input.dataset.maxFiles === '3'
                        ? 'PDF atau Word · Maksimal 3 file'
                        : (input.multiple ? 'PDF atau Word · Bisa lebih dari 1 file' : 'PDF atau Word · 1 file');
                }
            });
            if (feedback) feedback.hidden = true;
            if (nikInput) nikInput.setCustomValidity('');
        }, 0);
    });

})();
</script>
@endsection
