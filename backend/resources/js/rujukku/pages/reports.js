import {
    api,
    h,
    formatNumber,
    startPolling,
    downloadCsv,
    REFERRAL_STATUS,
    PRIORITY,
} from '../core.js';

const SHORT_MONTH = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function monthRange(months) {
    const end = new Date();
    const start = new Date(end.getFullYear(), end.getMonth() - (months - 1), 1);
    const iso = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    return { date_from: iso(start), date_to: iso(end) };
}

export function initReports(page) {
    const periodEl = page.querySelector('[data-report-period]');
    const chartEl = page.querySelector('[data-report-chart]');
    const captionEl = page.querySelector('[data-chart-caption]');
    const summaryEl = page.querySelector('[data-report-summary]');
    const facilitiesEl = page.querySelector('[data-report-facilities]');
    let summary = null;
    let monthly = [];
    let facilities = [];

    function renderStats() {
        const values = {
            total: summary.total_referrals,
            incoming: summary.incoming_referrals,
            outgoing: summary.outgoing_referrals,
            completed: summary.status_counts?.completed ?? 0,
        };
        Object.entries(values).forEach(([key, value]) => {
            const element = page.querySelector(`[data-stat="${key}"]`);
            if (element) element.textContent = formatNumber(value);
        });
        const note = page.querySelector('[data-stat-note="completed"]');
        if (note) note.textContent = `${summary.completed_rate ?? 0}% dari total rujukan`;
    }

    function renderChart() {
        const months = monthly.slice(-Number(periodEl.value || 6));
        const max = Math.max(1, ...months.flatMap((item) => [item.incoming, item.outgoing]));
        const scale = Math.max(4, Math.ceil(max * 1.15));

        chartEl.innerHTML = months.map((item) => {
            const [, month] = item.period.split('-');
            return `
                <div class="hc-bar-chart__group">
                    <div class="hc-bar-chart__bars">
                        <span class="hc-bar hc-bar--incoming" style="height: ${(item.incoming / scale) * 100}%"><i>${item.incoming}</i></span>
                        <span class="hc-bar hc-bar--outgoing" style="height: ${(item.outgoing / scale) * 100}%"><i>${item.outgoing}</i></span>
                    </div>
                    <small>${SHORT_MONTH[Number(month) - 1]}</small>
                </div>`;
        }).join('');

        const first = months[0];
        const last = months[months.length - 1];
        if (captionEl && first && last) {
            captionEl.textContent = `Rujukan masuk dan keluar ${first.month} ${first.year} – ${last.month} ${last.year}.`;
        }
    }

    function renderSummary() {
        const row = (label, value, note = '') => `
            <div style="display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:12px;padding:13px 2px;border-bottom:1px solid #f0eaf5">
                <span><strong style="display:block;color:#5d4b75;font-size:.85rem">${h(label)}</strong>${note ? `<small style="display:block;margin-top:4px;color:#a092b2;font-size:.75rem">${h(note)}</small>` : ''}</span>
                <strong style="color:#5d4b75;font-size:18px;font-weight:900">${formatNumber(value)}</strong>
            </div>`;

        summaryEl.innerHTML = Object.entries(REFERRAL_STATUS)
            .map(([key, item]) => row(item.label, summary.status_counts?.[key] ?? 0, 'Status rujukan'))
            .join('')
            + Object.entries(PRIORITY)
                .map(([key, item]) => row(`Prioritas ${item.label}`, summary.priority_counts?.[key] ?? 0, 'Tingkat prioritas'))
                .join('');
    }

    function renderFacilities() {
        facilitiesEl.innerHTML = facilities.length
            ? facilities.map((item) => `
                <tr>
                    <td><strong>${h(item.facility_name)}</strong><small class="hc-table-subtext">${h(item.facility_code)}</small></td>
                    <td>${formatNumber(item.total_referrals)}</td>
                    <td>${formatNumber(item.pending + item.under_review)}</td>
                    <td>${formatNumber(item.accepted + item.scheduled)}</td>
                    <td>${formatNumber(item.completed)}</td>
                    <td>${formatNumber(item.rejected + item.cancelled)}</td>
                    <td>${item.completed_rate ?? 0}%</td>
                </tr>`).join('')
            : '<tr class="hc-table__empty"><td colspan="7">Belum ada data fasilitas.</td></tr>';
    }

    startPolling(async () => {
        const range = monthRange(12);
        const [summaryData, monthlyData, facilityData] = await Promise.all([
            api('/reports/summary'),
            api('/reports/monthly', { query: range }),
            api('/reports/facility-performance'),
        ]);
        summary = summaryData.summary;
        monthly = monthlyData.monthly_statistics ?? [];
        facilities = facilityData.facilities ?? [];
        renderStats();
        renderChart();
        renderSummary();
        renderFacilities();
    }, { interval: 15000 });

    periodEl.addEventListener('change', () => monthly.length && renderChart());

    page.querySelector('[data-primary-action]').addEventListener('click', () => {
        if (!summary) return;
        const rows = [
            ['Ringkasan', 'Total rujukan', summary.total_referrals],
            ['Ringkasan', 'Rujukan masuk', summary.incoming_referrals],
            ['Ringkasan', 'Rujukan keluar', summary.outgoing_referrals],
            ...Object.entries(REFERRAL_STATUS).map(([key, item]) => ['Status', item.label, summary.status_counts?.[key] ?? 0]),
            ...monthly.map((item) => ['Bulanan', `${item.month} ${item.year} (masuk/keluar)`, `${item.incoming}/${item.outgoing}`]),
            ...facilities.map((item) => ['Fasilitas', item.facility_name, `${item.total_referrals} rujukan, ${item.completed_rate}% selesai`]),
        ];
        downloadCsv(`laporan-rujukku-${new Date().toISOString().slice(0, 10)}.csv`, ['Bagian', 'Keterangan', 'Nilai'], rows);
    });
}
