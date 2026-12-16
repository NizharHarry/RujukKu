import {
    api,
    apiList,
    h,
    formatNumber,
    openModal,
    readForm,
    toast,
    startPolling,
    isAdmin,
    currentUser,
} from '../core.js';

const QUEUE_STATUS = {
    waiting: { label: 'Menunggu', tone: 'warning' },
    called: { label: 'Dipanggil', tone: 'info' },
    serving: { label: 'Dilayani', tone: 'info' },
    completed: { label: 'Selesai', tone: 'success' },
    cancelled: { label: 'Dibatalkan', tone: 'neutral' },
};

const NEXT_QUEUE_ACTIONS = {
    waiting: [['called', 'Panggil'], ['cancelled', 'Batalkan']],
    called: [['serving', 'Layani'], ['cancelled', 'Batalkan']],
    serving: [['completed', 'Selesai']],
};

const todayIso = () => {
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    return now.toISOString().slice(0, 10);
};

function serviceForm(service = {}, facilities = []) {
    const value = (key) => h(service[key] ?? '');
    const facilityField = !service.id && isAdmin()
        ? `<label class="hc-field">Fasilitas *
                <select class="hc-select" name="facility_id" required>
                    <option value="">Pilih fasilitas</option>
                    ${facilities.map((item) => `<option value="${item.id}">${h(item.name)}</option>`).join('')}
                </select>
           </label>`
        : `<label class="hc-field">Fasilitas<input class="hc-input" value="${h(service.facility?.name ?? currentUser?.facility_name ?? '-')}" disabled></label>`;

    return `
        <div class="hc-modal-grid">
            <label class="hc-field">Nama Layanan *<input class="hc-input" name="name" value="${value('name')}" required maxlength="255" placeholder="mis. Poli Penyakit Dalam"></label>
            <label class="hc-field">Spesialisasi<input class="hc-input" name="specialty" value="${value('specialty')}" maxlength="150"></label>
            <label class="hc-field">Kapasitas Harian *<input class="hc-input" type="number" min="1" max="10000" name="daily_capacity" value="${value('daily_capacity') || 20}" required></label>
            ${facilityField}
        </div>
        <label class="hc-field">Deskripsi<textarea class="hc-textarea" name="description" maxlength="5000">${value('description')}</textarea></label>`;
}

export function initServices(page) {
    const listEl = page.querySelector('[data-rows]');
    const searchEl = page.querySelector('[data-search]');
    const filterEl = page.querySelector('[data-filter]');
    const counterEl = page.querySelector('[data-counter]');
    const footerEl = page.querySelector('[data-footer-count]');
    let services = [];
    let todaySchedules = [];
    let facilities = [];

    const schedulesFor = (serviceId) =>
        todaySchedules.filter((item) => item.healthcare_service?.id === serviceId);

    function renderStats() {
        const stats = {
            total: services.length,
            active: services.filter((item) => item.status === 'active').length,
            inactive: services.filter((item) => item.status !== 'active').length,
            today: todaySchedules.reduce((sum, item) => sum + (Number(item.booked_count) || 0), 0),
        };
        Object.entries(stats).forEach(([key, value]) => {
            const element = page.querySelector(`[data-stat="${key}"]`);
            if (element) element.textContent = formatNumber(value);
        });
    }

    function renderList() {
        const keyword = (searchEl.value ?? '').trim().toLocaleLowerCase('id-ID');
        const status = filterEl.value;

        const visible = services.filter((item) => {
            const haystack = [item.name, item.specialty, item.facility?.name].join(' ').toLocaleLowerCase('id-ID');
            return (!keyword || haystack.includes(keyword)) && (!status || item.status === status);
        });

        listEl.innerHTML = visible.length
            ? visible.map((item) => {
                const schedules = schedulesFor(item.id);
                const booked = schedules.reduce((sum, row) => sum + (Number(row.booked_count) || 0), 0);
                const capacity = schedules.reduce((sum, row) => sum + (Number(row.capacity) || 0), 0);
                const progress = capacity ? Math.min(100, Math.round((booked / capacity) * 100)) : 0;
                const active = item.status === 'active';

                return `
                <article class="hc-service-item">
                    <div class="hc-service-item__identity">
                        <span class="hc-service-item__icon">＋</span>
                        <div>
                            <strong>${h(item.name)}</strong>
                            <small>${h(item.facility?.name ?? '-')}${item.specialty ? ` · ${h(item.specialty)}` : ''}</small>
                        </div>
                    </div>
                    <div class="hc-service-item__queue">
                        <strong>${formatNumber(booked)} <small>/ ${formatNumber(capacity)}</small></strong>
                        <span>Antrean hari ini / kuota</span>
                    </div>
                    <div class="hc-service-item__progress">
                        <div class="hc-progress"><span style="width: ${progress}%"></span></div>
                        <small>${schedules.length ? `${progress}% kuota terpakai · ${schedules.length} sesi` : 'Tidak ada jadwal hari ini'}</small>
                    </div>
                    <div class="hc-service-item__status">
                        <span class="hc-pill hc-pill--${active ? 'success' : 'warning'}">${active ? 'Aktif' : 'Nonaktif'}</span>
                        <button type="button" class="hc-button hc-button--soft hc-button--small" data-detail="${item.id}">Detail</button>
                    </div>
                </article>`;
            }).join('')
            : `<div class="hc-loading-row">${services.length ? 'Tidak ada layanan yang sesuai dengan pencarian atau filter.' : 'Belum ada layanan. Klik "Tambah Layanan".'}</div>`;

        const label = `${formatNumber(visible.length)} dari ${formatNumber(services.length)} layanan`;
        counterEl.textContent = label;
        footerEl.textContent = `Menampilkan ${label}`;
    }

    const poller = startPolling(async ({ first }) => {
        if (first && isAdmin()) facilities = await apiList('/facilities');
        const today = todayIso();
        [services, todaySchedules] = await Promise.all([
            apiList('/services'),
            apiList('/service-schedules', { date_from: today, date_to: today }),
        ]);
        renderStats();
        renderList();
    });

    searchEl.addEventListener('input', renderList);
    filterEl.addEventListener('change', renderList);

    page.querySelector('[data-primary-action]').addEventListener('click', () => {
        openModal({
            title: 'Tambah Layanan',
            body: serviceForm({}, facilities),
            actions: [
                { label: 'Batal', tone: 'soft', onClick: () => true },
                {
                    label: 'Simpan Layanan',
                    tone: 'primary',
                    onClick: async (dialog) => {
                        const body = readForm(dialog);
                        if (!body.name || !body.daily_capacity) throw new Error('Nama dan kapasitas wajib diisi.');
                        await api('/services', { method: 'POST', body });
                        toast('Layanan ditambahkan.');
                        await poller.refresh();
                        return true;
                    },
                },
            ],
        });
    });

    listEl.addEventListener('click', (event) => {
        const button = event.target.closest('[data-detail]');
        if (button) openServiceDetail(Number(button.dataset.detail));
    });

    async function openServiceDetail(serviceId) {
        const service = services.find((item) => item.id === serviceId);
        if (!service) return;

        const schedules = schedulesFor(serviceId);
        let queueSections = '<p class="hc-muted">Tidak ada jadwal praktik hari ini.</p>';

        if (schedules.length) {
            try {
                const queueLists = await Promise.all(
                    schedules.map((schedule) => apiList(`/service-schedules/${schedule.id}/queues`))
                );
                queueSections = schedules.map((schedule, index) => {
                    const queues = queueLists[index];
                    return `
                        <div class="hc-detail-block">
                            <h3>${h(schedule.start_time?.slice(0, 5))}–${h(schedule.end_time?.slice(0, 5))} · ${h(schedule.doctor?.name ?? 'Dokter belum ditentukan')} · ${formatNumber(schedule.booked_count)}/${formatNumber(schedule.capacity)}</h3>
                            ${queues.length ? `<div class="hc-doc-list">${queues.map((queue) => `
                                <div class="hc-doc-row">
                                    <span>
                                        <strong>No. ${h(queue.queue_number)} · ${h(queue.patient?.name ?? '-')}</strong>
                                        <small>${h(queue.booking_code)} · <span class="hc-pill hc-pill--${QUEUE_STATUS[queue.status]?.tone ?? 'neutral'}">${h(QUEUE_STATUS[queue.status]?.label ?? queue.status)}</span></small>
                                    </span>
                                    <span class="hc-doc-row__actions">
                                        ${(NEXT_QUEUE_ACTIONS[queue.status] ?? []).map(([next, label]) => `
                                            <button type="button" class="hc-link-button" style="border:0;cursor:pointer" data-queue="${queue.id}" data-queue-status="${next}">${label}</button>`).join('')}
                                    </span>
                                </div>`).join('')}</div>` : '<p class="hc-muted">Belum ada pasien memesan antrean.</p>'}
                        </div>`;
                }).join('');
            } catch (error) {
                queueSections = `<p class="hc-form-error">${h(error.message)}</p>`;
            }
        }

        const active = service.status === 'active';

        openModal({
            title: service.name,
            subtitle: `${service.facility?.name ?? ''} · kapasitas harian ${formatNumber(service.daily_capacity)}`,
            body: `
                <div class="hc-detail-block"><h3>Deskripsi</h3><p>${h(service.description ?? '-')}</p></div>
                <div class="hc-detail-block"><h3>Antrean Hari Ini</h3></div>
                ${queueSections}`,
            actions: [
                { label: 'Tutup', tone: 'soft', onClick: () => true },
                {
                    label: active ? 'Nonaktifkan' : 'Aktifkan',
                    tone: active ? 'danger' : 'soft',
                    onClick: async () => {
                        if (active && !window.confirm('Nonaktifkan layanan ini? Jadwal yang masih terbuka akan ditutup.')) return false;
                        if (active) {
                            await api(`/services/${service.id}`, { method: 'DELETE' });
                        } else {
                            await api(`/services/${service.id}`, { method: 'PATCH', body: { status: 'active' } });
                        }
                        toast(active ? 'Layanan dinonaktifkan.' : 'Layanan diaktifkan.');
                        await poller.refresh();
                        return true;
                    },
                },
                {
                    label: 'Ubah',
                    tone: 'primary',
                    onClick: () => { openEdit(service); return true; },
                },
            ],
            onOpen: (dialog) => {
                dialog.querySelectorAll('[data-queue]').forEach((button) => {
                    button.addEventListener('click', async () => {
                        button.disabled = true;
                        try {
                            await api(`/queues/${button.dataset.queue}/status`, {
                                method: 'PATCH',
                                body: { status: button.dataset.queueStatus },
                            });
                            toast('Status antrean diperbarui.');
                            dialog.close();
                            await poller.refresh();
                            openServiceDetail(serviceId);
                        } catch (error) {
                            button.disabled = false;
                            toast(error.message, { error: true });
                        }
                    });
                });
            },
        });
    }

    function openEdit(service) {
        openModal({
            title: `Ubah ${service.name}`,
            body: serviceForm(service, facilities),
            actions: [
                { label: 'Batal', tone: 'soft', onClick: () => true },
                {
                    label: 'Simpan',
                    tone: 'primary',
                    onClick: async (dialog) => {
                        const body = readForm(dialog);
                        await api(`/services/${service.id}`, { method: 'PATCH', body });
                        toast('Layanan diperbarui.');
                        await poller.refresh();
                        return true;
                    },
                },
            ],
        });
    }
}
