/*
|--------------------------------------------------------------------------
| DETAIL RUJUKAN + AKSI STATUS
|--------------------------------------------------------------------------
| Dipakai halaman Rujukan Masuk (aksi fasilitas tujuan) dan Rujukan
| Keluar (pembatalan oleh fasilitas asal). Setiap perubahan status
| tersimpan di database dan langsung muncul di aplikasi mobile pasien.
*/

import {
    api,
    h,
    formatDateTime,
    formatFileSize,
    openModal,
    readForm,
    toast,
    statusPill,
    priorityBadge,
    REFERRAL_STATUS,
    VERIFICATION_STATUS,
    DOCUMENT_CATEGORY,
} from './core.js';

function documentRows(documents = []) {
    if (!documents.length) {
        return '<p class="hc-muted">Tidak ada dokumen terlampir.</p>';
    }

    return `<div class="hc-doc-list">${documents.map((doc) => `
        <div class="hc-doc-row">
            <span>
                <strong>${h(doc.original_name)}</strong>
                <small>${h(DOCUMENT_CATEGORY[doc.category] ?? doc.category)} · ${formatFileSize(doc.file_size)}</small>
            </span>
            <span class="hc-doc-row__actions">
                ${statusPill(VERIFICATION_STATUS, doc.verification_status)}
                <a class="hc-link-button" href="/api/documents/referral/${doc.id}/${doc.mime_type === 'application/pdf' ? 'preview' : 'download'}" target="_blank" rel="noopener">Buka</a>
                ${doc.verification_status !== 'verified' ? `<button type="button" class="hc-link-button" style="border:0;cursor:pointer" data-verify-doc="${doc.id}" data-verify-status="verified">Verifikasi</button>` : ''}
                ${doc.verification_status === 'pending' ? `<button type="button" class="hc-link-button" style="border:0;cursor:pointer;background:var(--hc-pink);color:#9b3a62" data-verify-doc="${doc.id}" data-verify-status="rejected">Tolak</button>` : ''}
            </span>
        </div>`).join('')}</div>`;
}

function historyList(histories = []) {
    if (!histories.length) return '<p class="hc-muted">Belum ada riwayat.</p>';

    return `<ol class="hc-timeline">${histories.map((item) => `
        <li>
            <strong>${h(REFERRAL_STATUS[item.to_status]?.label ?? item.to_status)}</strong>
            ${item.notes ? ` — ${h(item.notes)}` : ''}
            <small>${formatDateTime(item.created_at)} · ${h(item.changed_by ?? 'Sistem')}</small>
        </li>`).join('')}</ol>`;
}

function detailBody(referral) {
    const patient = referral.patient ?? {};

    return `
        <div class="hc-detail-grid">
            <div><small>Pasien</small><strong>${h(patient.name ?? '-')}</strong></div>
            <div><small>NIK / No. RM</small><span>${h(patient.nik ?? '-')} · ${h(patient.medical_record_no ?? '-')}</span></div>
            <div><small>Fasilitas Asal</small><span>${h(referral.referring_facility?.name ?? '-')}</span></div>
            <div><small>Fasilitas Tujuan</small><span>${h(referral.destination_facility?.name ?? '-')}</span></div>
            <div><small>Poli / Spesialis</small><span>${h(referral.healthcare_service?.name ?? referral.specialty ?? '-')}</span></div>
            <div><small>Prioritas</small><span>${priorityBadge(referral.priority)}</span></div>
            <div><small>Status</small><span>${statusPill(REFERRAL_STATUS, referral.status)}</span></div>
            <div><small>Jadwal Pemeriksaan</small><span>${referral.scheduled_at ? formatDateTime(referral.scheduled_at) : '-'}</span></div>
            <div><small>Dibuat</small><span>${formatDateTime(referral.created_at)} · ${h(referral.created_by ?? '-')}</span></div>
            <div><small>Ditinjau oleh</small><span>${h(referral.reviewed_by ?? '-')}</span></div>
        </div>
        <div class="hc-detail-block"><h3>Alasan Rujukan</h3><p>${h(referral.reason ?? '-')}</p></div>
        ${referral.notes ? `<div class="hc-detail-block"><h3>Catatan Pengirim</h3><p>${h(referral.notes)}</p></div>` : ''}
        ${referral.review_notes ? `<div class="hc-detail-block"><h3>Catatan Peninjauan</h3><p>${h(referral.review_notes)}</p></div>` : ''}
        <div class="hc-detail-block"><h3>Dokumen Rujukan</h3>${documentRows(referral.documents)}</div>
        <div class="hc-detail-block"><h3>Riwayat Status</h3>${historyList(referral.status_histories)}</div>
    `;
}

/** Modal kecil untuk meminta input sebelum aksi status dijalankan. */
function askInput({ title, subtitle, fieldHtml, confirmLabel, tone = 'primary', submit }) {
    return new Promise((resolve) => {
        let done = false;
        const dialog = openModal({
            title,
            subtitle,
            body: fieldHtml,
            actions: [
                { label: 'Batal', tone: 'soft', onClick: () => true },
                {
                    label: confirmLabel,
                    tone,
                    onClick: async (modal) => {
                        await submit(readForm(modal));
                        done = true;
                        return true;
                    },
                },
            ],
        });
        dialog.addEventListener('close', () => resolve(done));
    });
}

function nowLocalInputValue(offsetMinutes = 60) {
    const date = new Date(Date.now() + offsetMinutes * 60000);
    date.setMinutes(date.getMinutes() - date.getTimezoneOffset());
    return date.toISOString().slice(0, 16);
}

function incomingActions(referral, run) {
    const id = referral.id;

    switch (referral.status) {
        case 'pending':
            return [{
                label: 'Mulai Tinjau',
                tone: 'primary',
                onClick: () => run(() => api(`/referrals/${id}/review`, { method: 'PATCH' }), 'Rujukan mulai ditinjau.'),
            }];
        case 'under_review':
            return [
                {
                    label: 'Tolak',
                    tone: 'danger',
                    onClick: () => run(() => askInput({
                        title: 'Tolak Rujukan',
                        subtitle: referral.code,
                        fieldHtml: '<label class="hc-field">Alasan penolakan (wajib, min. 5 karakter)<textarea class="hc-textarea" name="reason" required minlength="5"></textarea></label>',
                        confirmLabel: 'Tolak Rujukan',
                        tone: 'danger',
                        submit: (data) => api(`/referrals/${id}/reject`, { method: 'PATCH', body: data }),
                    }), 'Rujukan ditolak.'),
                },
                {
                    label: 'Terima',
                    tone: 'primary',
                    onClick: () => run(() => askInput({
                        title: 'Terima Rujukan',
                        subtitle: referral.code,
                        fieldHtml: '<label class="hc-field">Catatan untuk pasien / fasilitas asal (opsional)<textarea class="hc-textarea" name="notes"></textarea></label>',
                        confirmLabel: 'Terima Rujukan',
                        submit: (data) => api(`/referrals/${id}/accept`, { method: 'PATCH', body: data }),
                    }), 'Rujukan diterima.'),
                },
            ];
        case 'accepted':
            return [{
                label: 'Jadwalkan Pemeriksaan',
                tone: 'primary',
                onClick: () => run(() => askInput({
                    title: 'Jadwalkan Pemeriksaan',
                    subtitle: referral.code,
                    fieldHtml: `<label class="hc-field">Tanggal & jam pemeriksaan<input class="hc-input" type="datetime-local" name="scheduled_at" value="${nowLocalInputValue(24 * 60)}" required></label>`,
                    confirmLabel: 'Simpan Jadwal',
                    submit: (data) => api(`/referrals/${id}/schedule`, {
                        method: 'PATCH',
                        body: { scheduled_at: data.scheduled_at ? new Date(data.scheduled_at).toISOString() : '' },
                    }),
                }), 'Jadwal pemeriksaan disimpan.'),
            }];
        case 'scheduled':
            return [{
                label: 'Tandai Selesai',
                tone: 'primary',
                onClick: () => run(() => askInput({
                    title: 'Selesaikan Rujukan',
                    subtitle: referral.code,
                    fieldHtml: '<label class="hc-field">Catatan hasil pelayanan (opsional)<textarea class="hc-textarea" name="notes"></textarea></label>',
                    confirmLabel: 'Tandai Selesai',
                    submit: (data) => api(`/referrals/${id}/complete`, { method: 'PATCH', body: data }),
                }), 'Rujukan ditandai selesai.'),
            }];
        default:
            return [];
    }
}

function outgoingActions(referral, run) {
    if (!['pending', 'accepted'].includes(referral.status)) return [];

    return [{
        label: 'Batalkan Rujukan',
        tone: 'danger',
        onClick: () => run(() => askInput({
            title: 'Batalkan Rujukan',
            subtitle: referral.code,
            fieldHtml: '<label class="hc-field">Alasan pembatalan (opsional)<textarea class="hc-textarea" name="reason"></textarea></label>',
            confirmLabel: 'Batalkan Rujukan',
            tone: 'danger',
            submit: (data) => api(`/referrals/${referral.id}/cancel`, { method: 'PATCH', body: data }),
        }), 'Rujukan dibatalkan.'),
    }];
}

/**
 * Buka detail rujukan. `side` = 'incoming' | 'outgoing'.
 * `onChanged` dipanggil setelah status atau dokumen berubah.
 */
export async function openReferralDetail(referralId, { side, onChanged }) {
    let referral;

    try {
        referral = await api(`/referrals/${referralId}`);
    } catch (error) {
        toast(error.message, { error: true });
        return;
    }

    // `run` menutup detail, menjalankan aksi, lalu membuka detail terbaru.
    let detailDialog;
    const run = async (action, successMessage) => {
        detailDialog?.close();
        const performed = await action();
        if (performed === false) {
            openReferralDetail(referralId, { side, onChanged });
            return true;
        }
        toast(successMessage);
        await onChanged?.();
        openReferralDetail(referralId, { side, onChanged });
        return true;
    };

    const actions = side === 'incoming'
        ? incomingActions(referral, run)
        : outgoingActions(referral, run);

    detailDialog = openModal({
        title: `Rujukan ${referral.code}`,
        subtitle: side === 'incoming' ? 'Rujukan masuk' : 'Rujukan keluar',
        body: detailBody(referral),
        actions: [{ label: 'Tutup', tone: 'soft', onClick: () => true }, ...actions],
        onOpen: (dialog) => {
            dialog.querySelectorAll('[data-verify-doc]').forEach((button) => {
                button.addEventListener('click', async () => {
                    const status = button.dataset.verifyStatus;
                    let notes = null;
                    if (status === 'rejected') {
                        notes = window.prompt('Alasan dokumen ditolak:') ?? null;
                        if (notes === null) return;
                    }
                    button.disabled = true;
                    try {
                        await api(`/documents/referral/${button.dataset.verifyDoc}/verify`, {
                            method: 'PATCH',
                            body: { status, notes },
                        });
                        toast(status === 'verified' ? 'Dokumen diverifikasi.' : 'Dokumen ditolak.');
                        dialog.close();
                        await onChanged?.();
                        openReferralDetail(referralId, { side, onChanged });
                    } catch (error) {
                        button.disabled = false;
                        toast(error.message, { error: true });
                    }
                });
            });
        },
    });
}
