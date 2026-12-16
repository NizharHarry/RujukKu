/*
|--------------------------------------------------------------------------
| RUJUKKU DASHBOARD - PEMUAT HALAMAN DATA LANGSUNG
|--------------------------------------------------------------------------
*/

import { currentUser } from './core.js';
import { initNotifications } from './notifications.js';
import { initDashboard } from './pages/dashboard.js';
import { initIncomingReferrals } from './pages/referrals-incoming.js';
import { initOutgoingReferrals } from './pages/referrals-outgoing.js';
import { initPatients } from './pages/patients.js';
import { initDocuments } from './pages/documents.js';
import { initServices } from './pages/services.js';
import { initReports } from './pages/reports.js';

const pages = {
    incoming: initIncomingReferrals,
    outgoing: initOutgoingReferrals,
    patients: initPatients,
    documents: initDocuments,
    services: initServices,
    reports: initReports,
};

function boot() {
    if (!currentUser) return; // Halaman login tidak memuat data.

    initNotifications();

    const page = document.querySelector('[data-live-page]');
    if (page) {
        pages[page.dataset.livePage]?.(page);
    } else {
        initDashboard();
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
