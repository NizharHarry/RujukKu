
(() => {
    'use strict';

    /* =====================================================
       ELEMENT REFERENCES
    ====================================================== */

    const sidebar = document.querySelector('[data-hc-sidebar]');
    const overlay = document.querySelector('[data-hc-overlay]');
    const menuToggle = document.querySelector('[data-hc-menu-toggle]');

    const noticeButton = document.querySelector('[data-hc-notice-button]');
    const noticePopover = document.querySelector('[data-hc-notice-popover]');

    const navLinks = Array.from(
        document.querySelectorAll('[data-nav-link]')
    );

    const searchInput = document.querySelector(
        '[data-referral-search]'
    );

    const statusFilter = document.querySelector(
        '[data-referral-status-filter]'
    );

    // Baris & kolom dibaca ulang setiap kali karena dashboard diperbarui otomatis.
    const getReferralRows = () => Array.from(
        document.querySelectorAll('[data-referral-row]')
    );

    const emptyState = document.querySelector(
        '[data-referral-empty]'
    );

    const referralCount = document.querySelector(
        '[data-referral-count]'
    );

    const chartPeriod = document.querySelector(
        '[data-chart-period]'
    );

    const getChartColumns = () => Array.from(
        document.querySelectorAll('[data-chart-column]')
    );


    /* =====================================================
       SIDEBAR
    ====================================================== */

    function closeSidebar() {
        sidebar?.classList.remove('is-open');
        overlay?.classList.remove('is-open');

        menuToggle?.setAttribute('aria-expanded', 'false');
    }

    function openSidebar() {
        sidebar?.classList.add('is-open');
        overlay?.classList.add('is-open');

        menuToggle?.setAttribute('aria-expanded', 'true');
    }

    menuToggle?.addEventListener('click', () => {
        const isOpen = sidebar?.classList.contains('is-open');

        if (isOpen) {
            closeSidebar();
        } else {
            openSidebar();
        }
    });

    overlay?.addEventListener('click', closeSidebar);


    
/* =====================================================
   SMOOTH GLASS NAVIGATION
   Transition: previous menu -> selected menu
====================================================== */

const NAV_ORIGIN_KEY = 'rujukku-nav-origin-path';

/**
 * Mengambil pathname dari link navigasi.
 * Digunakan untuk mencocokkan menu antarhalaman.
 */
function getNavPath(link) {
    if (!link) return '';

    try {
        return new URL(link.href, window.location.href).pathname;
    } catch (error) {
        return '';
    }
}

/**
 * Menggerakkan indikator kaca ke menu tujuan.
 *
 * fromLink digunakan ketika halaman berpindah melalui
 * navigasi Laravel, sehingga animasi dimulai dari menu lama.
 */
function moveNavIndicator(link, options = {}) {
    if (!link) return;

    const {
        fromLink = null,
        instant = false
    } = options;

    const nav = link.closest('[data-hc-nav]');
    if (!nav) return;

    const indicator = nav.querySelector(
        '[data-hc-nav-indicator]'
    );

    if (!indicator) return;

    // Perbarui menu yang sedang aktif.
    navLinks.forEach((item) => {
        item.classList.remove('is-active');
    });

    link.classList.add('is-active');

    const navRect = nav.getBoundingClientRect();
    const targetRect = link.getBoundingClientRect();

    const targetY = targetRect.top - navRect.top;

    /**
     * Transisi antarhalaman:
     * Tempatkan indikator pada menu sebelumnya terlebih dahulu,
     * kemudian gerakkan menuju menu yang aktif.
     */
    if (
        fromLink &&
        fromLink !== link &&
        fromLink.closest('[data-hc-nav]') === nav &&
        !instant
    ) {
        const fromRect = fromLink.getBoundingClientRect();
        const fromY = fromRect.top - navRect.top;

        // Matikan transisi sementara untuk menentukan titik awal.
        indicator.style.transition = 'none';

        indicator.style.height = `${fromRect.height}px`;

        indicator.style.transform =
            `translate3d(0, ${fromY}px, 0)`;

        indicator.classList.add('is-visible');

        // Paksa browser membaca posisi awal sebelum animasi.
        indicator.getBoundingClientRect();

        // Aktifkan transisi kembali, kemudian menuju target.
        requestAnimationFrame(() => {
            indicator.style.transition = '';

            requestAnimationFrame(() => {
                indicator.style.height = `${targetRect.height}px`;

                indicator.style.transform =
                    `translate3d(0, ${targetY}px, 0)`;
            });
        });

        return;
    }

    /**
     * Inisialisasi langsung:
     * Digunakan saat pertama kali membuka aplikasi
     * atau ketika ukuran layar berubah.
     */
    if (instant) {
        indicator.style.transition = 'none';

        indicator.style.height = `${targetRect.height}px`;

        indicator.style.transform =
            `translate3d(0, ${targetY}px, 0)`;

        indicator.classList.add('is-visible');

        indicator.getBoundingClientRect();

        requestAnimationFrame(() => {
            indicator.style.transition = '';
        });

        return;
    }

    // Transisi normal dalam halaman yang sama.
    indicator.style.height = `${targetRect.height}px`;

    indicator.style.transform =
        `translate3d(0, ${targetY}px, 0)`;

    indicator.classList.add('is-visible');
}


/**
 * Menyimpan posisi menu aktif sebelum Laravel
 * memuat halaman tujuan.
 */
function rememberNavOrigin(clickedLink) {
    const nav = clickedLink.closest('[data-hc-nav]');
    if (!nav) return;

    const currentActiveLink = nav.querySelector(
        '[data-nav-link].is-active'
    );

    if (!currentActiveLink) return;

    const originPath = getNavPath(currentActiveLink);
    const destinationPath = getNavPath(clickedLink);

    if (
        !originPath ||
        !destinationPath ||
        originPath === destinationPath
    ) {
        return;
    }

    try {
        sessionStorage.setItem(
            NAV_ORIGIN_KEY,
            originPath
        );
    } catch (error) {
        // Navigasi tetap berfungsi meskipun storage tidak tersedia.
    }
}


/* =====================================================
   INITIAL NAVIGATION
====================================================== */

// Menu aktif ditentukan oleh route Laravel.
const initialActiveLink = document.querySelector(
    '[data-nav-link].is-active'
);

// Ambil posisi menu yang diklik pada halaman sebelumnya.
let previousNavPath = '';

try {
    previousNavPath = sessionStorage.getItem(
        NAV_ORIGIN_KEY
    ) || '';

    sessionStorage.removeItem(NAV_ORIGIN_KEY);
} catch (error) {
    previousNavPath = '';
}

if (initialActiveLink) {
    const currentNav = initialActiveLink.closest(
        '[data-hc-nav]'
    );

    // Cari menu sebelumnya pada grup navigasi yang sama.
    const previousNavLink = navLinks.find((item) => {
        return (
            item.closest('[data-hc-nav]') === currentNav &&
            getNavPath(item) === previousNavPath
        );
    });

    requestAnimationFrame(() => {
        moveNavIndicator(initialActiveLink, {
            fromLink: previousNavLink || null,
            instant: !previousNavLink
        });
    });
}


/* =====================================================
   HANDLE SIDEBAR NAVIGATION
====================================================== */

navLinks.forEach((link) => {

    link.addEventListener('click', (event) => {

        // Menu yang belum tersedia tidak dapat diklik.
        if (link.hasAttribute('data-coming-soon')) {
            event.preventDefault();
            return;
        }

        // Navigasi ke bagian dalam halaman yang sama.
        const targetId = link.dataset.scrollTo;

        if (targetId) {
            event.preventDefault();

            moveNavIndicator(link);

            const target = document.getElementById(targetId);

            target?.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });

            closeSidebar();

            return;
        }

        // Abaikan penyimpanan untuk klik tab baru atau klik modifier.
        const modifiedClick =
            event.button !== 0 ||
            event.ctrlKey ||
            event.metaKey ||
            event.shiftKey ||
            event.altKey ||
            link.target === '_blank';

        if (!modifiedClick) {
            // Simpan posisi menu asal sebelum halaman berpindah.
            rememberNavOrigin(link);
        }

        // Navigasi Laravel tetap berjalan secara normal.
        closeSidebar();

    });

});


/* =====================================================
   RESPONSIVE NAVIGATION
====================================================== */

let resizeFrame = null;

window.addEventListener('resize', () => {

    if (resizeFrame) {
        cancelAnimationFrame(resizeFrame);
    }

    resizeFrame = requestAnimationFrame(() => {

        const activeLink = document.querySelector(
            '[data-nav-link].is-active'
        );

        if (activeLink) {
            moveNavIndicator(activeLink, {
                instant: true
            });
        }

    });

});



    /* =====================================================
       UNFINISHED MENU
    ====================================================== */

    document.querySelectorAll(
        '[data-coming-soon]:not([data-nav-link])'
    ).forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
        });
    });


    /* =====================================================
       QUICK SCROLL BUTTON
    ====================================================== */

    document.querySelectorAll(
        '[data-scroll-to]:not([data-nav-link])'
    ).forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();

            const target = document.getElementById(
                button.dataset.scrollTo
            );

            target?.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        });
    });


    /* =====================================================
       NOTIFICATION POPOVER
    ====================================================== */

    noticeButton?.addEventListener('click', (event) => {
        event.stopPropagation();

        const isOpen =
            noticePopover?.classList.toggle('is-open') ?? false;

        noticeButton.setAttribute(
            'aria-expanded',
            String(isOpen)
        );
    });


    document.addEventListener('click', (event) => {
        if (
            noticePopover &&
            !noticePopover.contains(event.target) &&
            !noticeButton?.contains(event.target)
        ) {
            noticePopover.classList.remove('is-open');

            noticeButton?.setAttribute(
                'aria-expanded',
                'false'
            );
        }
    });


    /* =====================================================
       CURRENT DATE
    ====================================================== */

    const dateLabel = document.querySelector(
        '[data-current-date]'
    );

    if (dateLabel) {
        dateLabel.textContent = new Intl.DateTimeFormat(
            'id-ID',
            {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
                timeZone: 'Asia/Jakarta'
            }
        ).format(new Date());
    }


    /* =====================================================
       CHART PERIOD FILTER
    ====================================================== */

    function updateChartPeriod() {
        const chartColumns = getChartColumns();
        if (!chartPeriod || chartColumns.length === 0) {
            return;
        }

        const selectedPeriod = Number(chartPeriod.value);
        const period = selectedPeriod === 12 ? 12 : 6;

        const startIndex = Math.max(
            0,
            chartColumns.length - period
        );

        chartColumns.forEach((column, index) => {
            column.hidden = index < startIndex;
        });
    }

    chartPeriod?.addEventListener(
        'change',
        updateChartPeriod
    );

    updateChartPeriod();


    /* =====================================================
       DASHBOARD REFERRAL TABLE SEARCH AND FILTER
    ====================================================== */

    function filterReferrals() {
        const referralRows = getReferralRows();
        const keyword = (
            searchInput?.value ?? ''
        ).trim().toLocaleLowerCase('id-ID');

        const selectedStatus =
            statusFilter?.value ?? 'all';

        let visibleCount = 0;

        referralRows.forEach((row) => {
            const rowText = row.textContent
                .toLocaleLowerCase('id-ID');

            const rowStatus = row.dataset.status;

            const matchesSearch =
                keyword === '' || rowText.includes(keyword);

            const matchesStatus =
                selectedStatus === 'all' ||
                rowStatus === selectedStatus;

            const isVisible =
                matchesSearch && matchesStatus;

            row.hidden = !isVisible;

            if (isVisible) {
                visibleCount++;
            }
        });

        if (emptyState) {
            emptyState.style.display =
                visibleCount === 0 ? 'block' : 'none';
        }

        if (referralCount) {
            referralCount.textContent =
                `Menampilkan ${visibleCount} dari ${referralRows.length} data rujukan`;
        }
    }

    searchInput?.addEventListener(
        'input',
        filterReferrals
    );

    statusFilter?.addEventListener(
        'change',
        filterReferrals
    );

    filterReferrals();

    // Dipicu oleh resources/js/rujukku/pages/dashboard.js setelah data diperbarui.
    document.addEventListener('rujukku:dashboard-updated', () => {
        updateChartPeriod();
        filterReferrals();
    });


    /* =====================================================
       HEALTHCARE MODULES
    ====================================================== */

    const modules = document.querySelectorAll(
        '[data-page-module]'
    );

    const toast = document.querySelector('[data-hc-toast]');
    let toastTimeout = null;


    function showToast(message) {
        if (!toast) {
            window.alert(message);
            return;
        }

        toast.textContent = message;
        toast.classList.add('is-visible');

        window.clearTimeout(toastTimeout);

        toastTimeout = window.setTimeout(() => {
            toast.classList.remove('is-visible');
        }, 3000);
    }


    /*
     * Module table search and filter.
     */

    modules.forEach((module) => {
        const moduleSearch = module.querySelector(
            '[data-page-search]'
        );

        const moduleFilter = module.querySelector(
            '[data-page-filter]'
        );

        const rows = Array.from(
            module.querySelectorAll('[data-page-row]')
        );

        const moduleEmptyState = module.querySelector(
            '[data-page-empty]'
        );

        function updateModuleRows() {
            const keyword = (
                moduleSearch?.value || ''
            ).trim().toLocaleLowerCase('id-ID');

            const selectedStatus = moduleFilter?.value || '';

            let visibleCount = 0;

            rows.forEach((row) => {
                const searchableText = (
                    row.dataset.search || row.textContent
                ).toLocaleLowerCase('id-ID');

                const rowStatus = row.dataset.status || '';

                const matchesSearch =
                    searchableText.includes(keyword);

                const matchesStatus =
                    selectedStatus === '' ||
                    rowStatus === selectedStatus;

                const visible =
                    matchesSearch && matchesStatus;

                row.hidden = !visible;

                if (visible) {
                    visibleCount++;
                }
            });

            if (moduleEmptyState) {
                moduleEmptyState.hidden = visibleCount > 0;
            }
        }

        moduleSearch?.addEventListener(
            'input',
            updateModuleRows
        );

        moduleFilter?.addEventListener(
            'change',
            updateModuleRows
        );

        updateModuleRows();
    });


    /*
     * Scroll controls.
     */

    document.addEventListener('click', (event) => {
        const scrollButton = event.target.closest(
            '[data-scroll-target]'
        );

        if (scrollButton) {
            const target = document.querySelector(
                scrollButton.dataset.scrollTarget
            );

            target?.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });


    /* =====================================================
       ESCAPE KEY
    ====================================================== */

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSidebar();

            noticePopover?.classList.remove('is-open');

            noticeButton?.setAttribute(
                'aria-expanded',
                'false'
            );
        }
    });

})();
