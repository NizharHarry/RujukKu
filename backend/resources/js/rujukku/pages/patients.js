import {
    api,
    apiList,
    h,
    formatDate,
    formatDateTime,
    formatNumber,
    initials,
    openModal,
    readForm,
    toast,
    startPolling,
    isAdmin,
    currentUser,
} from '../core.js';

const GENDERS = ['Laki-laki', 'Perempuan'];
const BLOOD_TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

function patientForm(patient = {}, facilities = []) {
    const value = (key) => h(patient[key] ?? '');
    const dob = patient.date_of_birth ? String(patient.date_of_birth).slice(0, 10) : '';
    const option = (list, selected) => list
        .map((item) => `<option value="${h(item)}" ${item === selected ? 'selected' : ''}>${h(item)}</option>`)
        .join('');

    const facilityField = isAdmin() && !patient.id
        ? `<label class="hc-field">Fasilitas Terdaftar *
                <select class="hc-select" name="facility_id" required>
                    <option value="">Pilih fasilitas</option>
                    ${facilities.map((item) => `<option value="${item.id}">${h(item.name)}</option>`).join('')}
                </select>
            </label>`
        : `<label class="hc-field">Fasilitas Terdaftar
                <input class="hc-input" value="${h(patient.facility?.name ?? currentUser?.facility_name ?? '-')}" disabled>
            </label>`;

    return `
        <div class="hc-modal-grid">
            <label class="hc-field">Nama Lengkap *<input class="hc-input" name="name" value="${value('name')}" required maxlength="255"></label>
            <label class="hc-field">NIK (16 digit) *<input class="hc-input" name="nik" value="${value('nik')}" required inputmode="numeric" pattern="[0-9]{16}" maxlength="16"></label>
            <label class="hc-field">Tanggal Lahir<input class="hc-input" type="date" name="date_of_birth" value="${dob}"></label>
            <label class="hc-field">Jenis Kelamin
                <select class="hc-select" name="gender"><option value="">-</option>${option(GENDERS, patient.gender)}</select>
            </label>
            <label class="hc-field">No. HP<input class="hc-input" name="phone" value="${value('phone')}" maxlength="30" inputmode="tel" placeholder="08xx-xxxx-xxxx"></label>
            <label class="hc-field">Golongan Darah
                <select class="hc-select" name="blood_type"><option value="">-</option>${option(BLOOD_TYPES, patient.blood_type)}</select>
            </label>
            <label class="hc-field">No. BPJS / Asuransi<input class="hc-input" name="insurance_number" value="${value('insurance_number')}" maxlength="50"></label>
            ${facilityField}
        </div>
        <label class="hc-field">Alamat<textarea class="hc-textarea" name="address" maxlength="1000">${value('address')}</textarea></label>
    `;
}

/**
 * Cetak slip kode aktivasi untuk diserahkan ke pasien.
 */
function printActivationSlip(patient, result) {
    const slip = window.open('', '_blank', 'width=420,height=560');
    if (!slip) {
        toast('Popup diblokir browser. Izinkan popup untuk mencetak.', { error: true });
        return;
    }
    slip.document.write(`<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">
        <title>Kode Aktivasi RujukKu - ${h(patient.name)}</title>
        <style>
            body{font-family:system-ui,sans-serif;margin:24px;color:#222}
            h1{font-size:18px;margin:0 0 4px}
            p{font-size:13px;line-height:1.5;margin:6px 0}
            .code{font:700 28px ui-monospace,Consolas,monospace;letter-spacing:.12em;text-align:center;
                  border:2px dashed #555;border-radius:10px;padding:14px;margin:14px 0}
            table{font-size:13px;border-collapse:collapse}
            td{padding:2px 10px 2px 0;vertical-align:top}
            ol{font-size:13px;padding-left:18px}
        </style></head><body>
        <h1>Kode Aktivasi Aplikasi RujukKu</h1>
        <table>
            <tr><td>Nama</td><td><b>${h(patient.name)}</b></td></tr>
            <tr><td>No. RM</td><td>${h(patient.medical_record_no ?? '-')}</td></tr>
            <tr><td>Faskes</td><td>${h(patient.facility?.name ?? currentUser?.facility_name ?? '-')}</td></tr>
        </table>
        <div class="code">${h(result.activation_code)}</div>
        <p>Berlaku sampai <b>${formatDateTime(result.expires_at)}</b> dan hanya dapat dipakai satu kali.</p>
        <ol>
            <li>Buka aplikasi RujukKu, pilih <b>Daftar Sekarang</b>.</li>
            <li>Masukkan kode di atas.</li>
            <li>Buat email dan password Anda.</li>
        </ol>
        <p><b>Jangan bagikan kode ini kepada orang lain.</b></p>
        <script>window.onload=()=>{window.print();}<\/script>
        </body></html>`);
    slip.document.close();
}

function validateForm(dialog) {
    const fields = [...dialog.querySelectorAll('input, select, textarea')];
    const invalid = fields.find((field) => !field.checkValidity());
    if (invalid) {
        invalid.reportValidity();
        throw new Error('Periksa kembali isian formulir.');
    }
}

export function initPatients(page) {
    const rowsEl = page.querySelector('[data-rows]');
    const searchEl = page.querySelector('[data-search]');
    const filterEl = page.querySelector('[data-filter]');
    const counterEl = page.querySelector('[data-counter]');
    const footerEl = page.querySelector('[data-footer-count]');
    let patients = [];
    let facilities = [];

    function renderStats() {
        const now = new Date();
        const stats = {
            total: patients.length,
            active: patients.filter((item) => item.status === 'active').length,
            app: patients.filter((item) => item.has_app_account).length,
            new: patients.filter((item) => {
                const created = new Date(item.created_at);
                return created.getFullYear() === now.getFullYear() && created.getMonth() === now.getMonth();
            }).length,
        };
        Object.entries(stats).forEach(([key, value]) => {
            const element = page.querySelector(`[data-stat="${key}"]`);
            if (element) element.textContent = formatNumber(value);
        });
    }

    function renderRows() {
        const keyword = (searchEl.value ?? '').trim().toLocaleLowerCase('id-ID');
        const filter = filterEl.value;

        const visible = patients.filter((item) => {
            const haystack = [item.name, item.nik, item.medical_record_no, item.facility?.name]
                .join(' ').toLocaleLowerCase('id-ID');
            const matchesFilter = !filter
                || (filter === 'app' && item.has_app_account)
                || (filter === 'no-app' && !item.has_app_account)
                || item.status === filter;
            return (!keyword || haystack.includes(keyword)) && matchesFilter;
        });

        rowsEl.innerHTML = visible.length
            ? visible.map((item) => `
                <tr>
                    <td>
                        <div class="hc-person">
                            <span class="hc-avatar">${h(initials(item.name))}</span>
                            <span><strong>${h(item.name)}</strong><small>${h(item.gender ?? '')}${item.phone ? ` · ${h(item.phone)}` : ''}</small></span>
                        </div>
                    </td>
                    <td><span class="hc-table__primary">${h(item.medical_record_no)}</span></td>
                    <td>${h(item.nik)}</td>
                    <td>${h(item.facility?.name ?? '-')}</td>
                    <td>${formatDate(item.created_at)}</td>
                    <td>${item.has_app_account
                        ? '<span class="hc-pill hc-pill--success">Aktif</span>'
                        : (item.status === 'active'
                            ? '<span class="hc-pill hc-pill--warning">Belum aktivasi</span>'
                            : '<span class="hc-pill hc-pill--neutral">Pasien nonaktif</span>')}</td>
                    <td><button type="button" class="hc-button hc-button--soft hc-button--small" data-detail="${item.id}">Lihat Detail</button></td>
                </tr>`).join('')
            : `<tr class="hc-table__empty"><td colspan="7">${patients.length ? 'Tidak ada pasien yang sesuai dengan pencarian atau filter.' : 'Belum ada pasien terdaftar. Klik "Tambah Pasien".'}</td></tr>`;

        const label = `${formatNumber(visible.length)} dari ${formatNumber(patients.length)} pasien`;
        counterEl.textContent = label;
        footerEl.textContent = `Menampilkan ${label}`;
    }

    const poller = startPolling(async ({ first }) => {
        if (first && isAdmin()) facilities = await apiList('/facilities');
        patients = await apiList('/patients');
        renderStats();
        renderRows();
    });

    searchEl.addEventListener('input', renderRows);
    filterEl.addEventListener('change', renderRows);

    page.querySelector('[data-primary-action]').addEventListener('click', () => {
        openModal({
            title: 'Tambah Pasien',
            subtitle: 'Nomor rekam medis dibuat otomatis.',
            body: patientForm({}, facilities),
            actions: [
                { label: 'Batal', tone: 'soft', onClick: () => true },
                {
                    label: 'Simpan Pasien',
                    tone: 'primary',
                    onClick: async (dialog) => {
                        validateForm(dialog);
                        const patient = await api('/patients', { method: 'POST', body: readForm(dialog) });
                        await poller.refresh();

                        // Kode aktivasi dibuat otomatis begitu data pasien tersimpan.
                        try {
                            await issueActivation(patient, { justRegistered: true });
                        } catch (error) {
                            toast(`Pasien tersimpan, tetapi kode aktivasi gagal dibuat: ${error.message}`, { error: true });
                            openPatientDetail(patient.id);
                        }
                        return true;
                    },
                },
            ],
        });
    });

    rowsEl.addEventListener('click', (event) => {
        const button = event.target.closest('[data-detail]');
        if (button) openPatientDetail(button.dataset.detail);
    });

    function confirmNewActivation(patient) {
        const active = patient.last_activation?.status === 'active';
        openModal({
            title: 'Buat Kode Aktivasi Baru',
            subtitle: `${patient.name} · ${patient.medical_record_no}`,
            body: `<p style="margin:0">${active
                ? 'Pasien masih memiliki kode aktif. Kode lama akan <b>dibatalkan</b> dan diganti kode baru.'
                : 'Kode baru berlaku 24 jam dan hanya bisa dipakai sekali.'}</p>`,
            actions: [
                { label: 'Batal', tone: 'soft', onClick: () => true },
                {
                    label: 'Buat Kode',
                    tone: 'primary',
                    onClick: async () => { await issueActivation(patient); return true; },
                },
            ],
        });
    }

    async function issueActivation(patient, { justRegistered = false } = {}) {
        const result = await api(`/patients/${patient.id}/activation`, { method: 'POST' });

        openModal({
            title: justRegistered ? 'Pasien Berhasil Didaftarkan' : 'Kode Aktivasi Aplikasi',
            subtitle: `${patient.name} · ${patient.medical_record_no ?? result.medical_record_no ?? ''}`,
            body: `
                ${justRegistered ? '<div class="hc-delivery hc-delivery--ok">✓ Data pasien tersimpan. Kode aktivasi akun aplikasi sudah dibuat.</div>' : ''}
                <p style="margin:0 0 4px">Berikan kode ini langsung kepada pasien (salin atau cetak). Kode hanya ditampilkan sekali.</p>
                <code class="hc-activation-code">${h(result.activation_code)}</code>
                <p class="hc-muted" style="margin:0;font-size:.84rem">
                    Di aplikasi RujukKu, pasien memilih <b>Daftar Sekarang</b>, memasukkan kode ini,
                    lalu membuat email dan password. Berlaku hingga ${formatDateTime(result.expires_at)}.
                    Jika kode hilang atau kedaluwarsa, buat kode baru dari detail pasien.
                </p>`,
            actions: [
                {
                    label: 'Salin Kode',
                    tone: 'soft',
                    onClick: async () => {
                        await navigator.clipboard?.writeText(result.activation_code);
                        toast('Kode aktivasi disalin.');
                        return false;
                    },
                },
                {
                    label: 'Cetak',
                    tone: 'soft',
                    onClick: () => { printActivationSlip(patient, result); return false; },
                },
                { label: 'Selesai', tone: 'primary', onClick: () => true },
            ],
        });

        toast(justRegistered
            ? `Pasien ${patient.name} berhasil ditambahkan.`
            : 'Kode aktivasi baru dibuat.');
    }

    function activationStatusText(activation) {
        if (!activation) return 'Belum pernah dibuat';
        const status = {
            active: `Aktif, berlaku s/d ${formatDateTime(activation.expires_at)}`,
            used: 'Sudah dipakai',
            expired: 'Kedaluwarsa — buat kode baru',
            revoked: 'Dibatalkan (diganti kode baru)',
        }[activation.status] ?? activation.status;
        return `${h(status)}<br><small>Dibuat ${formatDateTime(activation.created_at)}</small>`;
    }

    async function openPatientDetail(patientId) {
        let patient;
        try {
            patient = await api(`/patients/${patientId}`);
        } catch (error) {
            toast(error.message, { error: true });
            return;
        }

        const actions = [{ label: 'Tutup', tone: 'soft', onClick: () => true }];

        actions.push({
            label: 'Ubah Data',
            tone: 'soft',
            onClick: () => { openEdit(patient); return true; },
        });

        if (!patient.has_app_account && patient.status === 'active') {
            actions.push({
                label: 'Buat Kode Aktivasi Baru',
                tone: 'primary',
                onClick: () => { confirmNewActivation(patient); return true; },
            });
        }

        openModal({
            title: patient.name,
            subtitle: `${patient.medical_record_no} · ${patient.facility?.name ?? '-'}`,
            body: `
                <div class="hc-detail-grid">
                    <div><small>NIK</small><span>${h(patient.nik)}</span></div>
                    <div><small>Status Pasien</small><span>${patient.status === 'active' ? 'Aktif' : 'Tidak aktif'}</span></div>
                    <div><small>Tanggal Lahir</small><span>${patient.date_of_birth ? formatDate(patient.date_of_birth) : '-'}</span></div>
                    <div><small>Jenis Kelamin</small><span>${h(patient.gender ?? '-')}</span></div>
                    <div><small>No. HP</small><span>${h(patient.phone ?? '-')}</span></div>
                    <div><small>Golongan Darah</small><span>${h(patient.blood_type ?? '-')}</span></div>
                    <div><small>No. BPJS / Asuransi</small><span>${h(patient.insurance_number ?? '-')}</span></div>
                    <div><small>Akun Aplikasi</small><span>${patient.has_app_account ? 'Sudah aktif' : 'Belum aktivasi'}</span></div>
                </div>
                <div class="hc-detail-block"><h3>Alamat</h3><p>${h(patient.address ?? '-')}</p></div>
                <div class="hc-detail-block"><h3>Terdaftar</h3><p>${formatDateTime(patient.created_at)}</p></div>
                ${patient.has_app_account ? '' : `<div class="hc-detail-block"><h3>Kode Aktivasi Terakhir</h3><p>${activationStatusText(patient.last_activation)}</p></div>`}`,
            actions,
        });
    }

    function openEdit(patient) {
        openModal({
            title: `Ubah Data ${patient.name}`,
            subtitle: patient.medical_record_no,
            body: patientForm(patient, facilities),
            actions: [
                { label: 'Batal', tone: 'soft', onClick: () => true },
                {
                    label: 'Simpan Perubahan',
                    tone: 'primary',
                    onClick: async (dialog) => {
                        validateForm(dialog);
                        await api(`/patients/${patient.id}`, { method: 'PATCH', body: readForm(dialog) });
                        toast('Data pasien diperbarui.');
                        await poller.refresh();
                        return true;
                    },
                },
            ],
        });
    }
}
