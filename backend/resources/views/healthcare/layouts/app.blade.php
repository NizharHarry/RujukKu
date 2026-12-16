
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f7f3fc">
    @auth
        <meta name="rujukku-user" content="{{ json_encode([
            'id' => auth()->user()->id,
            'name' => auth()->user()->name,
            'role' => auth()->user()->role,
            'facility_id' => auth()->user()->facility_id,
            'facility_name' => auth()->user()->facility?->name,
        ]) }}">
    @endauth

    <title>@yield('title', 'Healthcare Dashboard') - RujukKu</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>

<body class="hc-body">

    {{-- SVG ICON LIBRARY --}}
    <svg xmlns="http://www.w3.org/2000/svg"
         class="hc-svg-sprite"
         aria-hidden="true"
         focusable="false">

        <symbol id="hc-i-dashboard" viewBox="0 0 24 24">
            <rect x="3" y="3" width="8" height="8" rx="2"/>
            <rect x="13" y="3" width="8" height="5" rx="2"/>
            <rect x="13" y="10" width="8" height="11" rx="2"/>
            <rect x="3" y="13" width="8" height="8" rx="2"/>
        </symbol>

        <symbol id="hc-i-inbox" viewBox="0 0 24 24">
            <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3h11A2.5 2.5 0 0 1 20 5.5v13a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 18.5v-13Z"/>
            <path d="M4 13h4l2 3h4l2-3h4"/>
        </symbol>

        <symbol id="hc-i-send" viewBox="0 0 24 24">
            <path d="m21.5 2.5-7 19-3.8-8.2-8.2-3.8 19-7Z"/>
            <path d="m21.5 2.5-10.8 10.8"/>
        </symbol>

        <symbol id="hc-i-users" viewBox="0 0 24 24">
            <circle cx="9" cy="8" r="3.5"/>
            <path d="M2.8 20v-1.2A4.8 4.8 0 0 1 7.6 14h2.8a4.8 4.8 0 0 1 4.8 4.8V20"/>
            <path d="M16 5.2a3.5 3.5 0 0 1 0 6.7M17 14.2a4.8 4.8 0 0 1 4.2 4.7V20"/>
        </symbol>

        <symbol id="hc-i-file" viewBox="0 0 24 24">
            <path d="M7 3h7l5 5v12a1.5 1.5 0 0 1-1.5 1.5h-10A1.5 1.5 0 0 1 6 20V4.5A1.5 1.5 0 0 1 7.5 3Z"/>
            <path d="M14 3v5h5M9 13h6M9 17h6"/>
        </symbol>

        <symbol id="hc-i-activity" viewBox="0 0 24 24">
            <path d="M3 12h4l2.3-6.5L14 19l2.3-7H21"/>
        </symbol>

        <symbol id="hc-i-chart" viewBox="0 0 24 24">
            <path d="M3.5 3v17.5H21"/>
            <path d="m7 14 4-4 3 2.5L19 7"/>
            <path d="M15.5 7H19v3.5"/>
        </symbol>

        <symbol id="hc-i-settings" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="3"/>
            <path d="m19.4 15 .1.1 1.4 1.1-1.5 2.5-1.7-.6a8 8 0 0 1-1.7 1l-.3 1.9h-3l-.3-1.9a8 8 0 0 1-1.7-1l-1.7.6-1.5-2.5 1.4-1.1a8 8 0 0 1 0-2L6 12l1.5-2.5 1.7.6a8 8 0 0 1 1.7-1l.3-1.9h3l.3 1.9a8 8 0 0 1 1.7 1l1.7-.6 1.5 2.5-1.4 1.1a8 8 0 0 1-.1 1.9Z"/>
        </symbol>

        <symbol id="hc-i-search" viewBox="0 0 24 24">
            <circle cx="10.8" cy="10.8" r="6.8"/>
            <path d="m16 16 4.5 4.5"/>
        </symbol>

        <symbol id="hc-i-bell" viewBox="0 0 24 24">
            <path d="M18 8.5a6 6 0 0 0-12 0c0 7-2.5 7.5-2.5 9h17c0-1.5-2.5-2-2.5-9Z"/>
            <path d="M10 21h4"/>
        </symbol>

        <symbol id="hc-i-building" viewBox="0 0 24 24">
            <path d="M3 21h18M5 21V5l7-3 7 3v16"/>
            <path d="M9 8h.01M15 8h.01M9 12h.01M15 12h.01M10 21v-4h4v4"/>
        </symbol>

        <symbol id="hc-i-menu" viewBox="0 0 24 24">
            <path d="M4 6h16M4 12h16M4 18h16"/>
        </symbol>

        <symbol id="hc-i-arrow" viewBox="0 0 24 24">
            <path d="M4 12h15M13 5l7 7-7 7"/>
        </symbol>

        <symbol id="hc-i-clock" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 7v5l3.5 2"/>
        </symbol>

        <symbol id="hc-i-check" viewBox="0 0 24 24">
            <path d="m5 12.5 4.2 4.2L19.5 6.5"/>
        </symbol>

        <symbol id="hc-i-hospital" viewBox="0 0 24 24">
            <path d="M3 21h18M5 21V5h14v16"/>
            <path d="M9 9h2m2 0h2M9 13h2m2 0h2m-5 8v-4h4v4"/>
            <path d="M12 2v5m-2.5-2.5h5"/>
        </symbol>

        <symbol id="hc-i-help" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9"/>
            <path d="M9.5 9a2.6 2.6 0 1 1 4.4 1.9c-1.2 1-1.9 1.4-1.9 2.8M12 17h.01"/>
        </symbol>

        <symbol id="hc-i-calendar" viewBox="0 0 24 24">
            <rect x="3" y="5" width="18" height="16" rx="2"/>
            <path d="M16 3v4M8 3v4M3 10h18"/>
        </symbol>

        <symbol id="hc-i-filter" viewBox="0 0 24 24">
            <path d="M4 6h16M7 12h10m-7 6h4"/>
        </symbol>

        <symbol id="hc-i-shield" viewBox="0 0 24 24">
            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/>
            <path d="m8.5 12 2.2 2.2 4.8-5"/>
        </symbol>

        <symbol id="hc-i-plus" viewBox="0 0 24 24">
            <path d="M12 5v14M5 12h14"/>
        </symbol>

    </svg>


    <div class="hc-app">

        <div class="hc-sidebar-overlay" data-hc-overlay></div>


        {{-- SIDEBAR --}}

        <aside class="hc-sidebar"
               data-hc-sidebar
               aria-label="Navigasi utama">

            {{-- BRAND LOGO --}}

            <a href="{{ route('healthcare.dashboard') }}"
               class="hc-brand"
               aria-label="RujukKu Healthcare Dashboard">

                <span class="hc-brand-mark">

                    <svg
                        class="hc-brand-ambulance"
                        viewBox="0 0 88 58"
                        xmlns="http://www.w3.org/2000/svg"
                        aria-hidden="true">

                        <g class="hc-logo-vehicle">

                            <path
                                d="M8 13Q8 8 14 8H52V42H8Z"
                                fill="#fff"
                                stroke="#7858b0"
                                stroke-width="2.5"
                                stroke-linejoin="round"/>

                            <path
                                d="M52 19H66L78 31V42H52Z"
                                fill="#fff"
                                stroke="#7858b0"
                                stroke-width="2.5"
                                stroke-linejoin="round"/>

                            <path
                                d="M57 23H65L73 32H57Z"
                                fill="#b9dcf7"
                                stroke="#8b71be"
                                stroke-width="1.5"
                                stroke-linejoin="round"/>

                            <rect
                                x="19" y="16" width="19" height="19"
                                rx="5" fill="#a48bd7"/>

                            <path
                                d="M28.5 20V31M23 25.5H34"
                                stroke="#fff"
                                stroke-width="3.5"
                                stroke-linecap="round"/>

                            <circle cx="23" cy="43" r="7" fill="#7556aa"/>
                            <circle cx="23" cy="43" r="3" fill="#fff"/>

                            <circle cx="65" cy="43" r="7" fill="#7556aa"/>
                            <circle cx="65" cy="43" r="3" fill="#fff"/>

                            <path
                                d="M8 36H78"
                                stroke="#cfb9ef"
                                stroke-width="2.5"
                                stroke-linecap="round"/>

                        </g>

                        <g class="hc-logo-beacon">
                            <rect x="37" y="3" width="13" height="7" rx="3.5"
                                  fill="#f4a5c0"/>
                            <path d="M40 1L37 0M47 1L50 0"
                                  stroke="#e895b5"
                                  stroke-width="2"
                                  stroke-linecap="round"/>
                        </g>

                    </svg>

                    <span class="hc-brand-signal"></span>

                </span>

                <span class="hc-brand-copy">

                    <span class="hc-brand-name">
                        <span>Rujuk</span><span class="hc-brand-name-accent">Ku</span>
                    </span>

                    <span class="hc-brand-sub">
                        Healthcare Portal
                    </span>

                </span>

            </a>


            {{-- MAIN MENU --}}

            <p class="hc-nav-label">MENU UTAMA</p>

            <nav class="hc-nav" data-hc-nav>

                <span
                    class="hc-nav-indicator"
                    data-hc-nav-indicator
                    aria-hidden="true">
                </span>


                {{-- DASHBOARD --}}

                <a href="{{ route('healthcare.dashboard') }}"
                   data-nav-link
                   class="hc-nav-link {{ request()->routeIs('healthcare.dashboard') ? 'is-active' : '' }}">

                    <span class="hc-nav-icon tone-violet">
                        <svg class="icon"><use href="#hc-i-dashboard"/></svg>
                    </span>

                    <span>Dashboard</span>

                </a>


                {{-- RUJUKAN MASUK --}}

                <a href="{{ route('healthcare.referrals.incoming') }}"
                   data-nav-link
                   class="hc-nav-link {{ request()->routeIs('healthcare.referrals.incoming') ? 'is-active' : '' }}">

                    <span class="hc-nav-icon tone-pink">
                        <svg class="icon"><use href="#hc-i-inbox"/></svg>
                    </span>

                    <span>Rujukan Masuk</span>
                    <span class="hc-nav-badge" data-incoming-badge hidden title="Rujukan masuk yang perlu ditindaklanjuti"></span>

                </a>


                {{-- RUJUKAN KELUAR --}}

                <a href="{{ route('healthcare.referrals.outgoing') }}"
                   data-nav-link
                   class="hc-nav-link {{ request()->routeIs('healthcare.referrals.outgoing') ? 'is-active' : '' }}">

                    <span class="hc-nav-icon tone-blue">
                        <svg class="icon"><use href="#hc-i-send"/></svg>
                    </span>

                    <span>Rujukan Keluar</span>

                </a>


                {{-- MANAJEMEN PASIEN --}}

                <a href="{{ route('healthcare.patients.index') }}"
                   data-nav-link
                   class="hc-nav-link {{ request()->routeIs('healthcare.patients.*') ? 'is-active' : '' }}">

                    <span class="hc-nav-icon tone-mint">
                        <svg class="icon"><use href="#hc-i-users"/></svg>
                    </span>

                    <span>Manajemen Pasien</span>

                </a>


                {{-- DOKUMEN RUJUKAN --}}

                <a href="{{ route('healthcare.documents.index') }}"
                   data-nav-link
                   class="hc-nav-link {{ request()->routeIs('healthcare.documents.*') ? 'is-active' : '' }}">

                    <span class="hc-nav-icon tone-yellow">
                        <svg class="icon"><use href="#hc-i-file"/></svg>
                    </span>

                    <span>Dokumen Rujukan</span>

                </a>


                {{-- STATUS PELAYANAN --}}

                <a href="{{ route('healthcare.services.index') }}"
                   data-nav-link
                   class="hc-nav-link {{ request()->routeIs('healthcare.services.*') ? 'is-active' : '' }}">

                    <span class="hc-nav-icon tone-rose">
                        <svg class="icon"><use href="#hc-i-activity"/></svg>
                    </span>

                    <span>Status Pelayanan</span>

                </a>


                {{-- LAPORAN --}}

                <a href="{{ route('healthcare.reports.index') }}"
                   data-nav-link
                   class="hc-nav-link {{ request()->routeIs('healthcare.reports.*') ? 'is-active' : '' }}">

                    <span class="hc-nav-icon tone-sky">
                        <svg class="icon"><use href="#hc-i-chart"/></svg>
                    </span>

                    <span>Laporan</span>

                </a>

            </nav>


            {{-- PREFERENCES --}}

            <div class="hc-sidebar-spacer"></div>

            <p class="hc-nav-label">PREFERENSI</p>

            <nav class="hc-nav" data-hc-nav>

                <span
                    class="hc-nav-indicator"
                    data-hc-nav-indicator
                    aria-hidden="true">
                </span>


                <a href="#"
                   data-nav-link
                   data-coming-soon
                   class="hc-nav-link">

                    <span class="hc-nav-icon tone-yellow">
                        <svg class="icon"><use href="#hc-i-settings"/></svg>
                    </span>

                    <span>Pengaturan</span>

                </a>


                <a href="#"
                   data-nav-link
                   data-coming-soon
                   class="hc-nav-link">

                    <span class="hc-nav-icon tone-blue">
                        <svg class="icon"><use href="#hc-i-help"/></svg>
                    </span>

                    <span>Pusat Bantuan</span>

                </a>

            </nav>


            {{-- SIDEBAR NOTE --}}

            <div class="hc-sidebar-note">

                <span class="hc-note-icon">
                    <svg class="icon"><use href="#hc-i-shield"/></svg>
                </span>

                <strong>RujukKu Healthcare</strong>

                <span>
                    Platform pendamping koordinasi dan pemantauan
                    proses rujukan pasien.
                </span>

            </div>


            <div class="hc-sidebar-footer">
                &copy; {{ date('Y') }} RujukKu
            </div>

        </aside>


        {{-- MAIN CONTENT --}}

        <main class="hc-main">


            {{-- TOPBAR --}}

            <header class="hc-topbar">

                <div class="hc-topbar-left">

                    <button
                        type="button"
                        class="hc-icon-button hc-menu-toggle"
                        data-hc-menu-toggle
                        aria-label="Buka menu"
                        aria-expanded="false">

                        <span class="hc-action-icon tone-violet">
                            <svg class="icon"><use href="#hc-i-menu"/></svg>
                        </span>

                    </button>


                    <div>

                        <p class="hc-page-kicker">
                            RujukKu / Healthcare Portal
                        </p>

                        <h1 class="hc-page-title">
                            @yield('page-heading', $__env->yieldContent('title', 'Dashboard'))
                        </h1>

                    </div>

                </div>


                <div class="hc-topbar-right">


                    <div class="hc-facility-chip">

                        <span class="hc-action-icon tone-mint">
                            <svg class="icon"><use href="#hc-i-building"/></svg>
                        </span>

                        <span class="hc-facility-label">
                            @auth
                                {{ auth()->user()->name }}
                                <small style="display:block; opacity:.7; font-size:.75em;">
                                    {{ auth()->user()->isAdmin()
                                        ? 'Administrator · Semua Fasilitas'
                                        : (auth()->user()->facility?->name ?? 'Dokter') }}
                                </small>
                            @else
                                Fasilitas Kesehatan
                            @endauth
                        </span>

                        <span class="hc-chip-chevron">⌄</span>

                    </div>


                    <div class="hc-notice-wrap">

                        <button
                            type="button"
                            class="hc-icon-button"
                            data-hc-notice-button
                            aria-label="Notifikasi"
                            aria-expanded="false">

                            <span class="hc-action-icon tone-pink">
                                <svg class="icon"><use href="#hc-i-bell"/></svg>
                            </span>

                            <span class="hc-notification-dot" data-hc-notice-dot hidden></span>

                        </button>


                        <div class="hc-notice-popover"
                             data-hc-notice-popover>

                            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px;">
                                <strong>Notifikasi</strong>
                                <button type="button" class="hc-notice-readall" data-hc-notice-readall hidden>
                                    Tandai dibaca
                                </button>
                            </div>

                            <div data-hc-notice-list>
                                <div class="hc-notice-item">Memuat notifikasi...</div>
                            </div>

                        </div>

                    </div>


                    <button
                        type="button"
                        class="hc-icon-button"
                        data-coming-soon
                        aria-label="Pusat bantuan">

                        <span class="hc-action-icon tone-sky">
                            <svg class="icon"><use href="#hc-i-help"/></svg>
                        </span>

                    </button>


                    @auth
                        <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                            @csrf
                            <button
                                type="submit"
                                class="hc-icon-button"
                                aria-label="Keluar"
                                title="Keluar">

                                <span class="hc-action-icon tone-pink">
                                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                                        <polyline points="16 17 21 12 16 7"/>
                                        <line x1="21" y1="12" x2="9" y2="12"/>
                                    </svg>
                                </span>

                            </button>
                        </form>
                    @endauth

                </div>

            </header>


            {{-- PAGE CONTENT --}}

            @yield('content')


            {{-- FOOTER --}}

            <footer class="hc-footer">
                RujukKu Healthcare Portal
                <span>·</span>
                Data langsung dari database RujukKu
                <span>·</span>
                <span data-live-status>Sinkron otomatis</span>
            </footer>

        </main>

    </div>


    {{-- TOAST --}}

    <div class="hc-toast"
         data-hc-toast
         role="status"
         aria-live="polite">
    </div>


</body>
</html>
