import {
    apiList,
    h,
    formatDate,
    formatTime,
    formatNumber,
    initials,
    statusPill,
    priorityBadge,
    startPolling,
    downloadCsv,
    REFERRAL_STATUS,
    PRIORITY,
} from '../core.js';
import { openReferralDetail } from '../referral-detail.js';

export function initIncomingReferrals(page) {
    const rowsEl = page.querySelector('[data-rows]');
    const searchEl = page.querySelector('[data-search]');
    const filterEl = page.querySelector('[data-filter]');
    const counterEl = page.querySelector('[data-counter]');
    const footerEl = page.querySelector('[data-footer-count]');
    let referrals = [];

    function renderStats() {
        const count = (...statuses) =>
            referrals.filter((item) => statuses.includes(item.status)).length;

        const stats = {
            total: referrals.length,
            pending: count('pending'),
            under_review: count('under_review'),
            accepted: count('accepted', 'scheduled'),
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
            const haystack = [
                item.code,
                item.patient?.name,
                item.patient?.nik,
                item.referring_facility?.name,
                item.specialty,
            ].join(' ').toLocaleLowerCase('id-ID');

            return (!keyword || haystack.includes(keyword))
                && (!status || item.status === status);
        });

        rowsEl.innerHTML = visible.length
            ? visible.map((item) => `
                <tr>
                    <td>
                        <strong class="hc-table__primary">${h(item.code)}</strong>
                        <small class="hc-table-subtext">${h(item.healthcare_service?.name ?? item.specialty ?? '-')}</small>
                    </td>
                    <td>
                        <div class="hc-person">
                            <span class="hc-avatar">${h(initials(item.patient?.name))}</span>
                            <span>
                                <strong>${h(item.patient?.name ?? '-')}</strong>
                                <small>${h(item.patient?.nik ?? '')}</small>
                            </span>
                        </div>
                    </td>
                    <td>${h(item.referring_facility?.name ?? '-')}</td>
                    <td>
                        <div class="hc-table-date">
                            <strong>${formatDate(item.created_at)}</strong>
                            <small>${formatTime(item.created_at)}</small>
                        </div>
                    </td>
                    <td>${priorityBadge(item.priority)}</td>
                    <td>${statusPill(REFERRAL_STATUS, item.status)}</td>
                    <td>
                        <button type="button" class="hc-button hc-button--small ${['pending', 'under_review', 'accepted', 'scheduled'].includes(item.status) ? 'hc-button--primary' : 'hc-button--soft'}" data-detail="${item.id}">
                            ${item.status === 'pending' ? 'Tinjau' : 'Detail'}
                        </button>
                    </td>
                </tr>`).join('')
            : `<tr class="hc-table__empty"><td colspan="7">${referrals.length ? 'Tidak ada rujukan yang sesuai dengan pencarian atau filter.' : 'Belum ada rujukan masuk.'}</td></tr>`;

        const label = `${formatNumber(visible.length)} dari ${formatNumber(referrals.length)} rujukan`;
        if (counterEl) counterEl.textContent = label;
        if (footerEl) footerEl.textContent = `Menampilkan ${label}`;
    }

    const poller = startPolling(async () => {
        referrals = await apiList('/referrals/incoming');
        renderStats();
        renderRows();
    });

    searchEl?.addEventListener('input', renderRows);
    filterEl?.addEventListener('change', renderRows);

    rowsEl.addEventListener('click', (event) => {
        const button = event.target.closest('[data-detail]');
        if (!button) return;
        openReferralDetail(button.dataset.detail, {
            side: 'incoming',
            onChanged: () => poller.refresh(),
        });
    });

    page.querySelector('[data-export]')?.addEventListener('click', () => {
        downloadCsv(
            `rujukan-masuk-${new Date().toISOString().slice(0, 10)}.csv`,
            ['Kode', 'Pasien', 'NIK', 'Fasilitas Asal', 'Poli/Spesialis', 'Prioritas', 'Status', 'Tanggal Dibuat', 'Jadwal'],
            referrals.map((item) => [
                item.code,
                item.patient?.name,
                item.patient?.nik,
                item.referring_facility?.name,
                item.healthcare_service?.name ?? item.specialty,
                PRIORITY[item.priority]?.label ?? item.priority,
                REFERRAL_STATUS[item.status]?.label ?? item.status,
                item.created_at,
                item.scheduled_at ?? '',
            ])
        );
    });
}
