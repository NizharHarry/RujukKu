/*
|--------------------------------------------------------------------------
| RUJUKKU DASHBOARD - INTI DATA LANGSUNG
|--------------------------------------------------------------------------
| Klien /api/* memakai sesi login petugas (Sanctum stateful), format
| tanggal & status, modal, toast, dan polling berkala untuk sinkronisasi.
*/

export const POLL_INTERVAL_MS = 10000;

const csrfToken =
    document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export const currentUser = (() => {
    try {
        return JSON.parse(
            document.querySelector('meta[name="rujukku-user"]')?.content ?? 'null'
        );
    } catch {
        return null;
    }
})();

export const isAdmin = () => currentUser?.role === 'admin';

/* ---------------------------------------------------------------------
 | API
 --------------------------------------------------------------------- */

export class ApiError extends Error {
    constructor(message, status, errors = {}) {
        super(message);
        this.status = status;
        this.errors = errors;
    }
}

export async function api(path, { method = 'GET', body, query } = {}) {
    const url = new URL(`/api${path}`, window.location.origin);

    Object.entries(query ?? {}).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') {
            url.searchParams.set(key, value);
        }
    });

    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken,
    };

    let payload = body;

    if (body && !(body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
        payload = JSON.stringify(body);
    }

    const response = await fetch(url, {
        method,
        headers,
        body: payload,
        credentials: 'same-origin',
    });

    if (response.status === 401) {
        window.location.href = '/login';
        throw new ApiError('Sesi berakhir. Silakan login kembali.', 401);
    }

    if (response.status === 419) {
        window.location.reload();
        throw new ApiError('Sesi kedaluwarsa. Memuat ulang halaman.', 419);
    }

    const json = await response.json().catch(() => ({}));

    if (!response.ok) {
        const errors = json.errors ?? {};
        const firstError = Object.values(errors).flat()[0];
        throw new ApiError(
            firstError || json.message || `Permintaan gagal (${response.status}).`,
            response.status,
            errors
        );
    }

    return json.data;
}

/** Ambil semua item dari endpoint berpaginasi (maks. 100 per halaman). */
export async function apiList(path, query = {}) {
    const items = [];
    let page = 1;
    let lastPage = 1;

    do {
        const data = await api(path, {
            query: { per_page: 100, ...query, page },
        });
        items.push(...(data?.data ?? []));
        lastPage = data?.last_page ?? 1;
        page += 1;
    } while (page <= lastPage && page <= 20);

    return items;
}

/* ---------------------------------------------------------------------
 | FORMAT
 --------------------------------------------------------------------- */

const tz = 'Asia/Jakarta';

export function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

export const h = escapeHtml;

export function formatDate(value) {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '-';
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric', timeZone: tz,
    }).format(date);
}

export function formatTime(value) {
    if (!value) return '';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '';
    return new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit', minute: '2-digit', timeZone: tz,
    }).format(date);
}

export function formatDateTime(value) {
    if (!value) return '-';
    return `${formatDate(value)} ${formatTime(value)}`;
}

export function formatNumber(value) {
    return new Intl.NumberFormat('id-ID').format(Number(value) || 0);
}

export function formatFileSize(bytes) {
    const size = Number(bytes) || 0;
    if (size >= 1048576) return `${(size / 1048576).toFixed(1)} MB`;
    if (size >= 1024) return `${Math.round(size / 1024)} KB`;
    return `${size} B`;
}

export function initials(name) {
    return String(name ?? '?')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('') || '?';
}

/* ---------------------------------------------------------------------
 | STATUS & LABEL
 --------------------------------------------------------------------- */

export const REFERRAL_STATUS = {
    pending: { label: 'Menunggu', tone: 'warning' },
    under_review: { label: 'Ditinjau', tone: 'info' },
    accepted: { label: 'Diterima', tone: 'success' },
    scheduled: { label: 'Terjadwal', tone: 'info' },
    completed: { label: 'Selesai', tone: 'success' },
    rejected: { label: 'Ditolak', tone: 'danger' },
    cancelled: { label: 'Dibatalkan', tone: 'neutral' },
};

export const PRIORITY = {
    normal: { label: 'Normal', level: 'normal' },
    urgent: { label: 'Mendesak', level: 'high' },
    emergency: { label: 'Gawat Darurat', level: 'high' },
};

export const VERIFICATION_STATUS = {
    pending: { label: 'Menunggu', tone: 'warning' },
    verified: { label: 'Terverifikasi', tone: 'success' },
    rejected: { label: 'Ditolak', tone: 'danger' },
};

export const DOCUMENT_CATEGORY = {
    identity: 'Identitas',
    insurance: 'Asuransi / BPJS',
    medical_record: 'Rekam Medis',
    other: 'Lainnya',
    referral_letter: 'Surat Rujukan',
    examination_result: 'Hasil Pemeriksaan',
    supporting: 'Dokumen Pendukung',
};

export const FACILITY_TYPE = {
    hospital: 'Rumah Sakit',
    clinic: 'Klinik',
    puskesmas: 'Puskesmas',
};

export function statusPill(map, key) {
    const item = map[key] ?? { label: key ?? '-', tone: 'neutral' };
    return `<span class="hc-pill hc-pill--${item.tone}">${h(item.label)}</span>`;
}

export function priorityBadge(key) {
    const item = PRIORITY[key] ?? { label: key ?? '-', level: 'normal' };
    return `<span class="hc-priority hc-priority--${item.level}">${h(item.label)}</span>`;
}

/* ---------------------------------------------------------------------
 | TOAST
 --------------------------------------------------------------------- */

let toastTimer = null;

export function toast(message, { error = false } = {}) {
    let element = document.querySelector('body > [data-hc-toast]');

    if (!element) {
        element = document.createElement('div');
        element.className = 'hc-toast';
        element.setAttribute('data-hc-toast', '');
        element.setAttribute('role', 'status');
        element.setAttribute('aria-live', 'polite');
        document.body.append(element);
    }

    element.textContent = message;
    element.style.background = error ? '#b4436b' : '';
    element.classList.add('is-visible');
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => {
        element.classList.remove('is-visible');
    }, error ? 5000 : 3200);
}

/* ---------------------------------------------------------------------
 | MODAL
 --------------------------------------------------------------------- */

let openModalCount = 0;

export const isModalOpen = () => openModalCount > 0;

/**
 * Tampilkan modal. `body` berupa HTML. `actions` berupa daftar tombol
 * { label, tone: 'primary'|'soft'|'danger', onClick(dialog) }.
 * onClick boleh mengembalikan false untuk membiarkan modal tetap terbuka.
 */
export function openModal({ title, subtitle = '', body = '', actions = [], onOpen }) {
    const dialog = document.createElement('dialog');
    dialog.className = 'hc-modal';
    dialog.innerHTML = `
        <div class="hc-modal__header">
            <div>
                <h2>${h(title)}</h2>
                ${subtitle ? `<p>${h(subtitle)}</p>` : ''}
            </div>
            <button type="button" class="hc-modal__close" data-modal-close aria-label="Tutup">×</button>
        </div>
        <div class="hc-modal__body">${body}</div>
        ${actions.length ? '<div class="hc-modal__footer"></div>' : ''}
    `;

    const footer = dialog.querySelector('.hc-modal__footer');

    actions.forEach((action) => {
        const button = document.createElement('button');
        button.type = 'button';
        const tone = action.tone === 'danger'
            ? 'hc-button--soft hc-button--danger'
            : `hc-button--${action.tone ?? 'soft'}`;
        button.className = `hc-button ${tone}`;
        button.textContent = action.label;
        button.addEventListener('click', async () => {
            if (button.disabled) return;
            const buttons = footer.querySelectorAll('button');
            buttons.forEach((item) => { item.disabled = true; });
            try {
                const result = await action.onClick?.(dialog);
                if (result !== false) dialog.close();
            } catch (error) {
                showFormError(dialog, error.message);
            } finally {
                buttons.forEach((item) => { item.disabled = false; });
            }
        });
        footer.append(button);
    });

    dialog.querySelector('[data-modal-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        openModalCount = Math.max(0, openModalCount - 1);
        dialog.remove();
    });

    // Ditempatkan di dalam .hc-module agar gaya tombol, pill, dan field
    // halaman ikut berlaku (dialog tetap tampil di top layer).
    (document.querySelector('.hc-module') ?? document.body).append(dialog);
    openModalCount += 1;
    dialog.showModal();
    onOpen?.(dialog);
    return dialog;
}

export function showFormError(dialog, message) {
    const body = dialog.querySelector('.hc-modal__body');
    let box = body.querySelector('[data-form-error]');
    if (!box) {
        box = document.createElement('p');
        box.className = 'hc-form-error';
        box.setAttribute('data-form-error', '');
        box.setAttribute('role', 'alert');
        body.prepend(box);
    }
    box.textContent = message;
    body.scrollTop = 0;
}

/** Baca nilai form di dalam modal sebagai objek (mengabaikan string kosong). */
export function readForm(container) {
    const data = {};
    container.querySelectorAll('[name]').forEach((field) => {
        if (field.type === 'file') return;
        if (field.type === 'checkbox') {
            data[field.name] = field.checked;
            return;
        }
        if (field.type === 'radio') {
            if (field.checked) data[field.name] = field.value;
            return;
        }
        const value = field.value.trim();
        if (value !== '') data[field.name] = value;
    });
    return data;
}

/* ---------------------------------------------------------------------
 | POLLING REAL-TIME
 --------------------------------------------------------------------- */

const liveStatus = () => document.querySelector('[data-live-status]');

function setLiveStatus(ok) {
    const element = liveStatus();
    if (!element) return;
    element.classList.add('hc-live-indicator');
    element.classList.toggle('is-offline', !ok);
    element.textContent = ok
        ? `Sinkron ${formatTime(new Date())} · diperbarui tiap ${POLL_INTERVAL_MS / 1000} detik`
        : 'Gagal sinkron, mencoba lagi...';
}

/**
 * Jalankan `load` sekarang lalu setiap POLL_INTERVAL_MS. Polling dijeda
 * saat tab tidak terlihat atau ada modal terbuka, dan langsung berjalan
 * lagi saat tab kembali aktif.
 */
export function startPolling(load, { interval = POLL_INTERVAL_MS } = {}) {
    let running = false;
    let first = true;

    async function tick(force = false) {
        if (running) return;
        if (!force && (document.hidden || isModalOpen())) return;
        running = true;
        try {
            await load({ first });
            setLiveStatus(true);
        } catch (error) {
            setLiveStatus(false);
            if (first) toast(error.message, { error: true });
        } finally {
            first = false;
            running = false;
        }
    }

    tick(true);
    const timer = window.setInterval(tick, interval);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) tick();
    });

    return { refresh: () => tick(true), stop: () => window.clearInterval(timer) };
}

/* ---------------------------------------------------------------------
 | CSV
 --------------------------------------------------------------------- */

export function downloadCsv(filename, header, rows) {
    const escapeCell = (value) => {
        const text = String(value ?? '');
        return /[",\n;]/.test(text) ? `"${text.replaceAll('"', '""')}"` : text;
    };
    const csv = [header, ...rows]
        .map((row) => row.map(escapeCell).join(','))
        .join('\r\n');
    const blob = new Blob([`﻿${csv}`], { type: 'text/csv;charset=utf-8' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    link.click();
    URL.revokeObjectURL(link.href);
}
