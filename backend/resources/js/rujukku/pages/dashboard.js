import { startPolling } from '../core.js';

/**
 * Dashboard dirender server dari DashboardService. Agar tetap real-time,
 * halaman yang sama diambil ulang secara berkala lalu bagian bertanda
 * [data-live-region] diganti tanpa memuat ulang seluruh halaman.
 */
export function initDashboard() {
    const regions = () => document.querySelectorAll('[data-live-region]');
    if (!regions().length) return;

    startPolling(async ({ first }) => {
        if (first) return; // Render awal sudah berisi data terbaru.

        const response = await fetch(window.location.href, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });

        if (response.redirected && new URL(response.url).pathname === '/login') {
            window.location.href = '/login';
            return;
        }
        if (!response.ok) throw new Error('Gagal memperbarui dashboard.');

        const html = await response.text();
        const fresh = new DOMParser().parseFromString(html, 'text/html');

        regions().forEach((region) => {
            const next = fresh.querySelector(`[data-live-region="${region.dataset.liveRegion}"]`);
            if (next && next.innerHTML !== region.innerHTML) {
                region.innerHTML = next.innerHTML;
                if (next.getAttribute('style') !== null) {
                    region.setAttribute('style', next.getAttribute('style'));
                }
            }
        });

        document.dispatchEvent(new CustomEvent('rujukku:dashboard-updated'));
    });
}
