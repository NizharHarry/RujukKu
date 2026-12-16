import {
    api,
    apiList,
    h,
    formatDate,
    formatTime,
    formatNumber,
    formatFileSize,
    openModal,
    toast,
    startPolling,
    statusPill,
    VERIFICATION_STATUS,
    DOCUMENT_CATEGORY,
} from '../core.js';

const CATEGORY_GROUP = {
    identity: 'identity',
    insurance: 'identity',
    referral_letter: 'referral_letter',
    examination_result: 'medical',
    medical_record: 'medical',
    supporting: 'support',
    other: 'support',
};

export function initDocuments(page) {
    const rowsEl = page.querySelector('[data-rows]');
    const searchEl = page.querySelector('[data-search]');
    const filterEl = page.querySelector('[data-filter]');
    const counterEl = page.querySelector('[data-counter]');
    const footerEl = page.querySelector('[data-footer-count]');
    let documents = [];

    function renderStats() {
        const count = (status) => documents.filter((doc) => doc.verification_status === status).length;
        const stats = {
            total: documents.length,
            verified: count('verified'),
            pending: count('pending'),
            rejected: count('rejected'),
        };
        Object.entries(stats).forEach(([key, value]) => {
            const element = page.querySelector(`[data-stat="${key}"]`);
            if (element) element.textContent = formatNumber(value);
        });

        const groups = { identity: 0, referral_letter: 0, medical: 0, support: 0 };
        documents.forEach((doc) => {
            groups[CATEGORY_GROUP[doc.category] ?? 'support'] += 1;
        });
        Object.entries(groups).forEach(([key, value]) => {
            const element = page.querySelector(`[data-category-count="${key}"]`);
            if (element) element.textContent = `${formatNumber(value)} dokumen`;
        });
    }

    function renderRows() {
        const keyword = (searchEl.value ?? '').trim().toLocaleLowerCase('id-ID');
        const status = filterEl.value;

        const visible = documents.filter((doc) => {
            const haystack = [doc.original_name, doc.patient_name, doc.referral_code, DOCUMENT_CATEGORY[doc.category]]
                .join(' ').toLocaleLowerCase('id-ID');
            return (!keyword || haystack.includes(keyword)) && (!status || doc.verification_status === status);
        });

        rowsEl.innerHTML = visible.length
            ? visible.map((doc) => {
                const type = doc.source === 'referral' ? 'referral' : 'patient';
                const ext = (doc.original_name?.split('.').pop() ?? 'DOC').toUpperCase().slice(0, 4);
                return `
                <tr>
                    <td>
                        <div class="hc-person">
                            <span class="hc-file-icon">${h(ext)}</span>
                            <span><strong>${h(doc.original_name)}</strong><small>${formatFileSize(doc.file_size)}</small></span>
                        </div>
                    </td>
                    <td>${h(DOCUMENT_CATEGORY[doc.category] ?? doc.category)}</td>
                    <td>${h(doc.patient_name ?? '-')}</td>
                    <td>${doc.source === 'referral' ? `Rujukan <b>${h(doc.referral_code ?? '')}</b>` : 'Unggahan pasien'}</td>
                    <td><div class="hc-table-date"><strong>${formatDate(doc.created_at)}</strong><small>${formatTime(doc.created_at)}</small></div></td>
                    <td>${statusPill(VERIFICATION_STATUS, doc.verification_status)}</td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                            <a class="hc-button hc-button--soft hc-button--small" href="/api/documents/${type}/${doc.id}/${doc.mime_type === 'application/pdf' ? 'preview' : 'download'}" target="_blank" rel="noopener">Lihat</a>
                            ${doc.verification_status === 'pending' ? `<button type="button" class="hc-button hc-button--primary hc-button--small" data-review="${type}:${doc.id}">Periksa</button>` : ''}
                        </div>
                    </td>
                </tr>`;
            }).join('')
            : `<tr class="hc-table__empty"><td colspan="7">${documents.length ? 'Tidak ada dokumen yang sesuai dengan pencarian atau filter.' : 'Belum ada dokumen.'}</td></tr>`;

        const label = `${formatNumber(visible.length)} dari ${formatNumber(documents.length)} dokumen`;
        counterEl.textContent = label;
        footerEl.textContent = `Menampilkan ${label}`;
    }

    const poller = startPolling(async () => {
        const data = await api('/documents', { query: { per_page: 100 } });
        documents = data?.documents ?? [];
        renderStats();
        renderRows();
    });

    searchEl.addEventListener('input', renderRows);
    filterEl.addEventListener('change', renderRows);

    rowsEl.addEventListener('click', (event) => {
        const button = event.target.closest('[data-review]');
        if (!button) return;

        const [type, id] = button.dataset.review.split(':');
        const doc = documents.find((item) => String(item.id) === id && (item.source === 'referral' ? 'referral' : 'patient') === type);
        if (!doc) return;

        const verify = (status) => async (dialog) => {
            const notes = dialog.querySelector('[name="notes"]').value.trim();
            if (status === 'rejected' && notes.length < 3) {
                throw new Error('Tuliskan alasan penolakan agar pasien dapat memperbaikinya.');
            }
            await api(`/documents/${type}/${id}/verify`, { method: 'PATCH', body: { status, notes: notes || null } });
            toast(status === 'verified' ? 'Dokumen diverifikasi.' : 'Dokumen ditolak.');
            await poller.refresh();
            return true;
        };

        openModal({
            title: 'Periksa Dokumen',
            subtitle: `${doc.original_name} · ${doc.patient_name ?? '-'}`,
            body: `
                <p style="margin:0 0 12px">
                    <a class="hc-link-button" href="/api/documents/${type}/${id}/${doc.mime_type === 'application/pdf' ? 'preview' : 'download'}" target="_blank" rel="noopener">Buka dokumen di tab baru</a>
                </p>
                <label class="hc-field">Catatan verifikasi (wajib bila ditolak)
                    <textarea class="hc-textarea" name="notes" maxlength="1000"></textarea>
                </label>`,
            actions: [
                { label: 'Batal', tone: 'soft', onClick: () => true },
                { label: 'Tolak', tone: 'danger', onClick: verify('rejected') },
                { label: 'Verifikasi', tone: 'primary', onClick: verify('verified') },
            ],
        });
    });

    page.querySelector('[data-primary-action]').addEventListener('click', async () => {
        let patients;
        try {
            patients = (await apiList('/patients')).filter((item) => item.status === 'active');
        } catch (error) {
            toast(error.message, { error: true });
            return;
        }

        openModal({
            title: 'Unggah Dokumen Pasien',
            subtitle: 'PDF, JPG, atau PNG.',
            body: `
                <label class="hc-field">Pasien *
                    <select class="hc-select" name="patient_id" required>
                        <option value="">Pilih pasien</option>
                        ${patients.map((item) => `<option value="${item.id}">${h(item.name)} · ${h(item.medical_record_no)}</option>`).join('')}
                    </select>
                </label>
                <label class="hc-field">Kategori *
                    <select class="hc-select" name="category" required>
                        <option value="identity">Identitas</option>
                        <option value="insurance">Asuransi / BPJS</option>
                        <option value="medical_record">Rekam Medis</option>
                        <option value="other">Lainnya</option>
                    </select>
                </label>
                <label class="hc-field">Berkas *<input class="hc-input" type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png"></label>`,
            actions: [
                { label: 'Batal', tone: 'soft', onClick: () => true },
                {
                    label: 'Unggah',
                    tone: 'primary',
                    onClick: async (dialog) => {
                        const patientId = dialog.querySelector('[name="patient_id"]').value;
                        const file = dialog.querySelector('[name="file"]').files[0];
                        if (!patientId || !file) throw new Error('Pilih pasien dan berkas terlebih dahulu.');
                        const body = new FormData();
                        body.append('category', dialog.querySelector('[name="category"]').value);
                        body.append('file', file);
                        await api(`/patients/${patientId}/documents`, { method: 'POST', body });
                        toast('Dokumen berhasil diunggah.');
                        await poller.refresh();
                        return true;
                    },
                },
            ],
        });
    });
}
