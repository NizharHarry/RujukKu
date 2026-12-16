import { api, h, formatDateTime, startPolling, toast } from './core.js';

/** Lonceng notifikasi di topbar: daftar terbaru + jumlah belum dibaca. */
export function initNotifications() {
    const list = document.querySelector('[data-hc-notice-list]');
    const dot = document.querySelector('[data-hc-notice-dot]');
    const readAll = document.querySelector('[data-hc-notice-readall]');
    if (!list) return;

    let lastUnread = null;

    function render(items, unread) {
        dot.hidden = unread === 0;
        readAll.hidden = unread === 0;

        list.innerHTML = items.length
            ? items.map((item) => {
                const isUnread = !(item.read_at ?? item.is_read);
                return `
                    <div class="hc-notice-item ${isUnread ? 'is-unread' : ''}">
                        <b>${h(item.title)}</b>
                        ${h(item.message)}
                        <small>${formatDateTime(item.sent_at ?? item.created_at)}</small>
                    </div>`;
            }).join('')
            : '<div class="hc-notice-item">Belum ada notifikasi.</div>';
    }

    const poller = startPolling(async () => {
        const [page, count, pending, reviewing] = await Promise.all([
            api('/notifications', { query: { per_page: 6 } }),
            api('/notifications/unread-count'),
            api('/referrals/incoming', { query: { status: 'pending', per_page: 1 } }),
            api('/referrals/incoming', { query: { status: 'under_review', per_page: 1 } }),
        ]);

        // Badge menu Rujukan Masuk = rujukan yang menunggu tindakan.
        const badge = document.querySelector('[data-incoming-badge]');
        if (badge) {
            const actionable = (pending?.total ?? 0) + (reviewing?.total ?? 0);
            badge.textContent = actionable > 99 ? '99+' : String(actionable);
            badge.hidden = actionable === 0;
        }
        const unread = Number(count?.unread_count) || 0;

        if (lastUnread !== null && unread > lastUnread) {
            toast(`${unread - lastUnread} notifikasi baru: ${page?.data?.[0]?.title ?? ''}`);
        }
        lastUnread = unread;
        render(page?.data ?? [], unread);
    }, { interval: 15000 });

    readAll?.addEventListener('click', async (event) => {
        event.stopPropagation();
        try {
            await api('/notifications/read-all', { method: 'PATCH' });
            await poller.refresh();
        } catch (error) {
            toast(error.message, { error: true });
        }
    });
}
