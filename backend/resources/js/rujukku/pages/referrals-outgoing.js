import {
    api,
    apiList,
    h,
    formatDate,
    formatNumber,
    statusPill,
    startPolling,
    toast,
    currentUser,
    isAdmin,
    REFERRAL_STATUS,
    FACILITY_TYPE,
} from '../core.js';
import { openReferralDetail } from '../referral-detail.js';

export function initOutgoingReferrals(page) {
    const form = page.querySelector('[data-outgoing-form]');
    const feedback = form.querySelector('[data-outgoing-feedback]');
    const picker = form.querySelector('[data-patient-picker]');
    const sourceField = form.querySelector('[data-source-field]');
    const sourceSelect = form.querySelector('[data-source-select]');
    const sourceHelp = form.querySelector('[data-source-help]');
    const destinationSelect = form.querySelector('[data-destination-select]');
    const specialtySelect = form.querySelector('[data-specialty-select]');
    const nameInput = form.querySelector('[name="patient_name"]');
    const nikInput = form.querySelector('[name="patient_nik"]');

    const rowsEl = page.querySelector('[data-rows]');
    const searchEl = page.querySelector('[data-outgoing-search]');
    const filterEl = page.querySelector('[data-outgoing-filter]');
    const counterEl = page.querySelector('[data-counter]');
    const footerEl = page.querySelector('[data-outgoing-count]');

    let facilities = [];
    let patients = [];
    let referrals = [];

    /* ---------------- Form: data pilihan dari database ---------------- */

    const sourceFacilityId = () => (
        isAdmin() ? Number(sourceSelect.value) || null : currentUser?.facility_id ?? null
    );

    function renderSourceOptions() {
        if (!isAdmin()) {
            sourceSelect.disabled = true;
            sourceSelect.removeAttribute('name');
            sourceSelect.innerHTML = `<option>${h(currentUser?.facility_name ?? 'Fasilitas Anda')}</option>`;
            sourceHelp.textContent = 'Rujukan dikirim atas nama fasilitas tempat Anda bertugas.';
            return;
        }

        const previous = sourceSelect.value;
        sourceSelect.required = true;
        sourceSelect.innerHTML = '<option value="">Pilih fasilitas asal</option>'
            + facilities.map((item) => `<option value="${item.id}">${h(item.name)}</option>`).join('');
        if (previous) sourceSelect.value = previous;
        sourceHelp.textContent = 'Pasien harus terdaftar di fasilitas asal.';
    }

    function renderDestinationOptions() {
        const previous = destinationSelect.value;
        const source = sourceFacilityId();

        destinationSelect.innerHTML = '<option value="">Pilih fasilitas tujuan</option>'
            + facilities
                .filter((item) => item.id !== source)
                .map((item) => `<option value="${item.id}">${h(item.name)} · ${h(FACILITY_TYPE[item.type] ?? item.type)}</option>`)
                .join('');

        if (previous && destinationSelect.querySelector(`option[value="${previous}"]`)) {
            destinationSelect.value = previous;
        }
        renderSpecialtyOptions();
    }

    function renderSpecialtyOptions() {
        const facility = facilities.find((item) => String(item.id) === destinationSelect.value);
        const services = (facility?.services ?? []).filter((service) => service.status === 'active');

        if (!facility) {
            specialtySelect.innerHTML = '<option value="">Pilih fasilitas tujuan terlebih dahulu</option>';
            return;
        }

        specialtySelect.innerHTML = services.length
            ? '<option value="">Pilih poli atau spesialisasi</option>'
                + services.map((service) => `<option value="${h(service.name)}">${h(service.name)}${service.specialty ? ` (${h(service.specialty)})` : ''}</option>`).join('')
            : '<option value="">Fasilitas tujuan belum memiliki layanan aktif</option>';
    }

    function renderPatientOptions() {
        const source = sourceFacilityId();
        const options = patients.filter((item) =>
            item.status === 'active' && (!source || item.facility?.id === source)
        );

        picker.innerHTML = `<option value="">${options.length ? '— Pasien baru / isi manual —' : 'Belum ada pasien di fasilitas asal'}</option>`
            + options.map((item) => `<option value="${item.id}">${h(item.name)} · ${h(item.nik)} · ${h(item.medical_record_no)}</option>`).join('');
    }

    picker.addEventListener('change', () => {
        const patient = patients.find((item) => String(item.id) === picker.value);
        if (!patient) return;
        nameInput.value = patient.name;
        nikInput.value = patient.nik;
        nikInput.setCustomValidity('');
    });

    sourceSelect.addEventListener('change', () => {
        renderDestinationOptions();
        renderPatientOptions();
    });
    destinationSelect.addEventListener('change', renderSpecialtyOptions);

    async function loadFormOptions() {
        [facilities, patients] = await Promise.all([
            apiList('/facilities'),
            apiList('/patients'),
        ]);
        facilities.sort((a, b) => a.name.localeCompare(b.name, 'id'));
        renderSourceOptions();
        renderDestinationOptions();
        renderPatientOptions();
    }

    if (!isAdmin()) sourceField.querySelector('span').innerHTML = 'Fasilitas Asal';

    /* ---------------- Form: kirim rujukan ---------------- */

    function showFeedback(message, ok) {
        feedback.textContent = message;
        feedback.hidden = false;
        feedback.style.background = ok ? '' : 'var(--hc-pink)';
        feedback.style.color = ok ? '' : '#9b3a62';
        feedback.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        feedback.hidden = true;

        if (!form.reportValidity()) return;

        const submitButton = form.querySelector('button[type="submit"]');
        submitButton.disabled = true;

        try {
            const referral = await api('/referrals', { method: 'POST', body: new FormData(form) });
            showFeedback(`Rujukan ${referral?.code ?? ''} berhasil dikirim ke ${referral?.destination_facility?.name ?? 'fasilitas tujuan'}. Pasien dapat memantaunya di aplikasi RujukKu.`, true);
            toast('Rujukan berhasil dikirim.');
            form.reset();
            picker.value = '';
            await Promise.all([poller.refresh(), loadFormOptions()]);
        } catch (error) {
            showFeedback(error.message, false);
        } finally {
            submitButton.disabled = false;
        }
    });

    /* ---------------- Riwayat rujukan keluar ---------------- */

    function renderStats() {
        const count = (...statuses) => referrals.filter((item) => statuses.includes(item.status)).length;
        const stats = {
            total: referrals.length,
            waiting: count('pending', 'under_review'),
            accepted: count('accepted', 'scheduled'),
            completed: count('completed'),
        };
        Object.entries(stats).forEach(([key, value]) => {
            const element = page.querySelector(`[data-stat="${key}"]`);
            if (element) element.textContent = formatNumber(value);
        });
    }

    function renderRows() {
        const keyword = (searchEl?.value ?? '').trim().toLocaleLowerCase('id-ID');
        const status = filterEl?.value ?? '';

        const visible = referrals.filter((item) => {
            const haystack = [item.code, item.patient?.name, item.destination_facility?.name, item.reason]
                .join(' ').toLocaleLowerCase('id-ID');
            return (!keyword || haystack.includes(keyword)) && (!status || item.status === status);
        });

        rowsEl.innerHTML = visible.length
            ? visible.map((item) => `
                <tr>
                    <td><strong class="hc-table__primary">${h(item.code)}</strong></td>
                    <td>${h(item.patient?.name ?? '-')}</td>
                    <td>${h(item.destination_facility?.name ?? '-')}</td>
                    <td>${formatDate(item.created_at)}</td>
                    <td>${h((item.reason ?? '').slice(0, 80))}${(item.reason ?? '').length > 80 ? '…' : ''}</td>
                    <td>${statusPill(REFERRAL_STATUS, item.status)}</td>
                    <td><button type="button" class="hc-button hc-button--small hc-button--soft" data-detail="${item.id}">Detail</button></td>
                </tr>`).join('')
            : `<tr class="hc-table__empty"><td colspan="7">${referrals.length ? 'Tidak ada data yang sesuai dengan pencarian atau filter.' : 'Belum ada rujukan keluar.'}</td></tr>`;

        const label = `${formatNumber(visible.length)} dari ${formatNumber(referrals.length)} rujukan`;
        if (counterEl) counterEl.textContent = label;
        if (footerEl) footerEl.textContent = `Menampilkan ${label}`;
    }

    const poller = startPolling(async ({ first }) => {
        if (first) await loadFormOptions();
        referrals = await apiList('/referrals/outgoing');
        renderStats();
        renderRows();
    });

    searchEl?.addEventListener('input', renderRows);
    filterEl?.addEventListener('change', renderRows);

    rowsEl.addEventListener('click', (event) => {
        const button = event.target.closest('[data-detail]');
        if (!button) return;
        openReferralDetail(button.dataset.detail, {
            side: 'outgoing',
            onChanged: () => poller.refresh(),
        });
    });
}
