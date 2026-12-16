
@extends('healthcare.layouts.app')

@section('title', 'Dashboard')
@section('page-heading', 'Dashboard')

@section('content')

@php
    /*
     * Seluruh data dikirim DashboardController (DashboardService) dari database.
     * Nilai di bawah hanya pengaman bila suatu variabel tidak tersedia.
     */
    $monthlyActivity ??= [];
    $recentReferrals ??= [];
    $referralTotal ??= 0;
    $waitingCount ??= 0;
    $reviewCount ??= 0;
    $acceptedCount ??= 0;
    $completedCount ??= 0;
    $waitingPercent ??= 0;
    $reviewPercent ??= 0;
    $acceptedPercent ??= 0;
    $reviewEnd ??= 0;
    $acceptedEnd ??= 0;
    $totalPatients ??= 0;
    $incomingReferrals ??= 0;
    $outgoingReferrals ??= 0;
    $activeServices ??= 0;
    $nf = fn ($n) => number_format((int) $n, 0, ',', '.');
@endphp


{{-- =========================================================
     WELCOME HERO
========================================================= --}}

<section class="hc-hero">

    <div class="hc-hero-copy">

        <div class="hc-eyebrow">
            <span class="hc-eyebrow-dot"></span>
            SELAMAT DATANG DI RUJUKKU
        </div>

        <h2>
            Layanan kesehatan lebih terhubung,
            rujukan pasien lebih terarah.
        </h2>

        <p>
            Pantau proses rujukan pasien, kelola informasi fasilitas
            kesehatan, dan koordinasikan pelayanan dengan lebih mudah
            melalui RujukKu Healthcare Portal.
        </p>

        <a
            href="{{ route('healthcare.referrals.incoming') }}"
            class="hc-primary-button"
        >
            Lihat Rujukan Masuk

            <svg class="icon" aria-hidden="true">
                <use href="#hc-i-arrow"></use>
            </svg>
        </a>

    </div>


    {{-- ANIMATED HEALTHCARE ILLUSTRATION --}}

    <div class="hc-hero-art">

        <span class="hc-art-orbit orbit-one"></span>
        <span class="hc-art-orbit orbit-two"></span>


        <svg
            class="hc-clay-scene"
            viewBox="0 0 360 210"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            role="img"
            aria-label="Ilustrasi rumah sakit dan ambulans RujukKu"
        >

            <defs>

                <linearGradient id="hcHospitalFront" x1="190" y1="50" x2="290" y2="180">
                    <stop offset="0%" stop-color="#FFFFFF"/>
                    <stop offset="100%" stop-color="#E9DFF8"/>
                </linearGradient>

                <linearGradient id="hcHospitalSide" x1="275" y1="75" x2="310" y2="170">
                    <stop offset="0%" stop-color="#D9C9F0"/>
                    <stop offset="100%" stop-color="#C4B0E7"/>
                </linearGradient>

                <linearGradient id="hcAmbulanceBody" x1="40" y1="130" x2="160" y2="168">
                    <stop offset="0%" stop-color="#FFFFFF"/>
                    <stop offset="100%" stop-color="#EAE3F8"/>
                </linearGradient>

                <linearGradient id="hcWindow" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#D9EDFC"/>
                    <stop offset="100%" stop-color="#A9D0ED"/>
                </linearGradient>

            </defs>


            {{-- Ground shadow --}}

            <ellipse
                cx="190"
                cy="184"
                rx="153"
                ry="12"
                fill="#B7A3D6"
                opacity=".18"
            />


            {{-- Curved road --}}

            <path
                d="M15 175C75 155 123 190 183 174C237 160 291 154 345 174"
                stroke="#D7C9EE"
                stroke-width="18"
                stroke-linecap="round"
            />

            <path
                class="hc-scene-route"
                d="M15 175C75 155 123 190 183 174C237 160 291 154 345 174"
                stroke="#FFFFFF"
                stroke-width="2"
                stroke-linecap="round"
            />


            {{-- Small decorative elements --}}

            <circle cx="55" cy="49" r="5" fill="#F3A9C3"/>
            <circle cx="68" cy="38" r="3" fill="#FFFFFF"/>
            <circle cx="320" cy="52" r="5" fill="#EAC47C"/>
            <path d="M48 73L52 65L56 73L64 77L56 81L52 89L48 81L40 77Z"
                  fill="#FFFFFF"
                  opacity=".8"/>


            {{-- Hospital building --}}

            <rect
                x="182"
                y="64"
                width="112"
                height="105"
                rx="12"
                fill="#B7A4D7"
                opacity=".18"
            />

            <path
                d="M190 67C190 59.8 195.8 54 203 54H276C283.2 54 289 59.8 289 67V169H190V67Z"
                fill="url(#hcHospitalFront)"
                stroke="#BBA8DC"
                stroke-width="2"
            />

            {{-- Hospital side --}}

            <path
                d="M289 70L307 81V169H289V70Z"
                fill="url(#hcHospitalSide)"
                stroke="#BBA8DC"
                stroke-width="1.5"
            />

            {{-- Hospital roof --}}

            <rect
                x="216"
                y="31"
                width="49"
                height="29"
                rx="9"
                fill="#FFFFFF"
                stroke="#CDBCE7"
                stroke-width="1.5"
            />

            <path
                d="M240.5 37V54M232 45.5H249"
                stroke="#9278C7"
                stroke-width="5"
                stroke-linecap="round"
            />

            {{-- Hospital windows --}}

            <rect x="203" y="77" width="23" height="24" rx="5"
                  fill="url(#hcWindow)" stroke="#C7B8E3"/>

            <rect x="235" y="77" width="23" height="24" rx="5"
                  fill="url(#hcWindow)" stroke="#C7B8E3"/>

            <rect x="267" y="77" width="12" height="24" rx="4"
                  fill="#D5EAF9"/>

            <rect x="203" y="111" width="23" height="24" rx="5"
                  fill="url(#hcWindow)" stroke="#C7B8E3"/>

            <rect x="267" y="111" width="12" height="24" rx="4"
                  fill="#D5EAF9"/>

            {{-- Hospital entrance --}}

            <rect
                x="232"
                y="123"
                width="29"
                height="46"
                rx="7"
                fill="#B49BDE"
            />

            <rect
                x="238"
                y="131"
                width="17"
                height="38"
                rx="4"
                fill="#E8DFF8"
            />

            <circle cx="250" cy="150" r="2" fill="#8C72C5"/>


            {{-- Ambulance shadow --}}

            <ellipse
                cx="98"
                cy="174"
                rx="62"
                ry="7"
                fill="#856CB6"
                opacity=".18"
            />


            {{-- Ambulance vehicle --}}

            <g class="hc-scene-ambulance">

                {{-- Main body --}}

                <path
                    d="M35 132C35 127 39 123 44 123H111V165H35V132Z"
                    fill="url(#hcAmbulanceBody)"
                    stroke="#937ABD"
                    stroke-width="2"
                />

                {{-- Front cabin --}}

                <path
                    d="M111 133H132C136 133 139 135 142 139L153 151V165H111V133Z"
                    fill="#FFFFFF"
                    stroke="#937ABD"
                    stroke-width="2"
                    stroke-linejoin="round"
                />

                {{-- Cabin window --}}

                <path
                    d="M116 138H131L140 151H116V138Z"
                    fill="url(#hcWindow)"
                    stroke="#A8C8E5"
                    stroke-width="1.2"
                />

                {{-- Medical cross --}}

                <rect
                    x="58"
                    y="132"
                    width="27"
                    height="25"
                    rx="7"
                    fill="#B8A4E3"
                />

                <path
                    d="M71.5 137V152M64 144.5H79"
                    stroke="#FFFFFF"
                    stroke-width="4"
                    stroke-linecap="round"
                />

                {{-- Red stripe --}}

                <path
                    d="M35 158H153"
                    stroke="#F2A9C1"
                    stroke-width="4"
                    stroke-linecap="round"
                />

                {{-- Siren --}}

                <g class="hc-scene-siren">
                    <rect
                        x="76"
                        y="115"
                        width="17"
                        height="8"
                        rx="3"
                        fill="#F08EAA"
                    />

                    <path
                        d="M80 112L77 108M89 112L92 108"
                        stroke="#E78AA8"
                        stroke-width="2"
                        stroke-linecap="round"
                    />
                </g>

                {{-- Wheels --}}

                <circle cx="57" cy="165" r="10" fill="#7961A9"/>
                <circle cx="57" cy="165" r="4" fill="#F5F0FC"/>

                <circle cx="128" cy="165" r="10" fill="#7961A9"/>
                <circle cx="128" cy="165" r="4" fill="#F5F0FC"/>

            </g>


            {{-- Floating medical symbol --}}

            <g transform="translate(316 106)">
                <circle cx="0" cy="0" r="15" fill="#FFFFFF" opacity=".9"/>
                <circle cx="0" cy="0" r="11" fill="#E6DDF7"/>
                <path
                    d="M0 -6V6M-6 0H6"
                    stroke="#8D72C7"
                    stroke-width="3"
                    stroke-linecap="round"
                />
            </g>

        </svg>

    </div>

</section>


{{-- =========================================================
     FACILITY STATISTICS
========================================================= --}}

<div class="hc-section-heading">

    <div>
        <h3>Ringkasan Fasilitas</h3>
        <p>Gambaran aktivitas fasilitas kesehatan Anda.</p>
    </div>

    <div class="hc-data-note">
        <span data-current-date>
            {{ now('Asia/Jakarta')->translatedFormat('d F Y') }}
        </span>

        <span class="hc-data-separator">·</span>

        Data langsung dari database
    </div>

</div>


<div class="hc-stats-grid" data-live-region="stats">

    {{-- TOTAL PATIENTS --}}

    <article class="hc-stat-card lavender">

        <div class="hc-stat-top">

            <span class="hc-stat-icon">
                <svg class="icon">
                    <use href="#hc-i-users"></use>
                </svg>
            </span>

            <span class="hc-stat-trend">TERDAFTAR</span>

        </div>

        <p class="hc-stat-label">Total Pasien</p>

        <h3 class="hc-stat-value">{{ $nf($totalPatients) }}</h3>

        <p class="hc-stat-caption">
            Total pasien terdaftar
        </p>

    </article>


    {{-- INCOMING REFERRALS --}}

    <article class="hc-stat-card pink">

        <div class="hc-stat-top">

            <span class="hc-stat-icon">
                <svg class="icon">
                    <use href="#hc-i-inbox"></use>
                </svg>
            </span>

            <span class="hc-stat-trend">RUJUKAN MASUK</span>

        </div>

        <p class="hc-stat-label">Rujukan Masuk</p>

        <h3 class="hc-stat-value">{{ $nf($incomingReferrals) }}</h3>

        <p class="hc-stat-caption">
            Permintaan rujukan diterima
        </p>

    </article>


    {{-- OUTGOING REFERRALS --}}

    <article class="hc-stat-card yellow">

        <div class="hc-stat-top">

            <span class="hc-stat-icon">
                <svg class="icon">
                    <use href="#hc-i-send"></use>
                </svg>
            </span>

            <span class="hc-stat-trend">RUJUKAN KELUAR</span>

        </div>

        <p class="hc-stat-label">Rujukan Keluar</p>

        <h3 class="hc-stat-value">{{ $nf($outgoingReferrals) }}</h3>

        <p class="hc-stat-caption">
            Permintaan rujukan dikirim
        </p>

    </article>


    {{-- ACTIVE SERVICES --}}

    <article class="hc-stat-card blue">

        <div class="hc-stat-top">

            <span class="hc-stat-icon">
                <svg class="icon">
                    <use href="#hc-i-hospital"></use>
                </svg>
            </span>

            <span class="hc-stat-trend">OPERASIONAL</span>

        </div>

        <p class="hc-stat-label">Layanan Aktif</p>

        <h3 class="hc-stat-value">{{ $nf($activeServices) }}</h3>

        <p class="hc-stat-caption">
            Layanan sedang berjalan
        </p>

    </article>

</div>


{{-- =========================================================
     CHARTS AND REFERRAL STATUS
========================================================= --}}

<div class="hc-content-grid">


    {{-- REFERRAL ACTIVITY CHART --}}

    <section class="hc-panel">

        <div class="hc-panel-heading">

            <div>
                <h3>Aktivitas Rujukan</h3>

                <p>
                    Perbandingan jumlah rujukan masuk dan selesai.
                </p>
            </div>


            {{-- CHART PERIOD FILTER --}}

            <label class="hc-select-wrap">

                <svg class="icon">
                    <use href="#hc-i-calendar"></use>
                </svg>

                <select
                    class="hc-select"
                    data-chart-period
                    aria-label="Pilih periode grafik"
                >
                    <option value="6" selected>6 Bulan</option>
                    <option value="12">12 Bulan</option>
                </select>

            </label>

        </div>


        {{-- BAR CHART --}}

        <div class="hc-chart" data-live-region="chart">

            {{-- Y AXIS --}}

            @php
                $chartPeak = collect($monthlyActivity)
                    ->flatMap(fn ($item) => [$item['incoming'], $item['completed']])
                    ->max() ?? 0;
                $chartMax = max(20, (int) (ceil($chartPeak / 20) * 20));
            @endphp
            <div class="hc-chart-y">
                <span>{{ $chartMax }}</span>
                <span>{{ round($chartMax * 0.75) }}</span>
                <span>{{ round($chartMax * 0.5) }}</span>
                <span>{{ round($chartMax * 0.25) }}</span>
            </div>


            {{-- CHART PLOT --}}

            <div class="hc-chart-plot">

                @foreach($monthlyActivity as $activity)

                    <div
                        class="hc-chart-column"
                        data-chart-column
                    >

                        <span
                            class="hc-bar incoming"
                            style="height: {{ $activity['incomingHeight'] ?? $activity['incoming'] }}%;"
                            title="Rujukan masuk: {{ $activity['incoming'] }}"
                        ></span>

                        <span
                            class="hc-bar completed"
                            style="height: {{ $activity['completedHeight'] ?? $activity['completed'] }}%;"
                            title="Rujukan selesai: {{ $activity['completed'] }}"
                        ></span>

                        <span class="hc-chart-month">
                            {{ $activity['month'] }}
                        </span>

                    </div>

                @endforeach

            </div>

        </div>


        {{-- CHART LEGEND --}}

        <div class="hc-chart-legend">

            <span class="hc-legend-item">
                <i class="hc-legend-dot incoming-dot"></i>
                Rujukan Masuk
            </span>

            <span class="hc-legend-item">
                <i class="hc-legend-dot completed-dot"></i>
                Rujukan Selesai
            </span>

        </div>

    </section>


    {{-- REFERRAL STATUS DONUT --}}

    <section class="hc-panel">

        <div class="hc-panel-heading">

            <div>
                <h3>Status Rujukan</h3>

                <p>
                    Ringkasan kondisi seluruh rujukan.
                </p>
            </div>

        </div>


        <div class="hc-status-summary" data-live-region="status">


            {{-- DONUT --}}

            <div
                class="hc-donut"
                role="img"
                aria-label="Grafik status rujukan"
                @if ($referralTotal > 0)
                style="
                    background: conic-gradient(
                        #9175cb 0 {{ $waitingPercent }}%,
                        #e9a8c3 {{ $waitingPercent }}% {{ $reviewEnd }}%,
                        #efc879 {{ $reviewEnd }}% {{ $acceptedEnd }}%,
                        #a9c8e4 {{ $acceptedEnd }}% 100%
                    );
                "
                @else
                style="background: #ece7f3;"
                @endif
            >

                <div class="hc-donut-hole">

                    <strong>{{ number_format($referralTotal, 0, ',', '.') }}</strong>

                    <span>Total Rujukan</span>

                </div>

            </div>


            {{-- DONUT LEGEND --}}

            <div class="hc-status-legend">

                <div class="hc-status-row">

                    <span class="hc-status-label">
                        <i class="status-waiting"></i>
                        Menunggu
                    </span>

                    <strong>{{ $waitingCount }}</strong>

                </div>


                <div class="hc-status-row">

                    <span class="hc-status-label">
                        <i class="status-review"></i>
                        Ditinjau
                    </span>

                    <strong>{{ $reviewCount }}</strong>

                </div>


                <div class="hc-status-row">

                    <span class="hc-status-label">
                        <i class="status-accepted"></i>
                        Diterima
                    </span>

                    <strong>{{ $acceptedCount }}</strong>

                </div>


                <div class="hc-status-row">

                    <span class="hc-status-label">
                        <i class="status-done"></i>
                        Selesai
                    </span>

                    <strong>{{ $completedCount }}</strong>

                </div>

            </div>

        </div>

    </section>

</div>


{{-- =========================================================
     RECENT REFERRALS TABLE
========================================================= --}}

<section
    class="hc-panel hc-table-panel"
    id="recent-referrals"
>

    <div class="hc-panel-heading">

        <div>
            <h3>Rujukan Terbaru</h3>

            <p>
                Daftar permintaan rujukan terbaru yang masuk ke fasilitas.
            </p>
        </div>


        {{-- SEARCH AND FILTER --}}

        <div class="hc-table-tools">


            {{-- SEARCH --}}

            <label class="hc-search">

                <svg class="icon">
                    <use href="#hc-i-search"></use>
                </svg>

                <input
                    type="search"
                    placeholder="Cari nama pasien atau ID..."
                    data-referral-search
                    autocomplete="off"
                >

            </label>


            {{-- STATUS FILTER --}}

            <label class="hc-select-wrap hc-filter-control">

                <svg class="icon">
                    <use href="#hc-i-filter"></use>
                </svg>

                <select
                    class="hc-filter-select"
                    data-referral-status-filter
                    aria-label="Filter status rujukan"
                >
                    <option value="all">Semua Status</option>
                    <option value="waiting">Menunggu</option>
                    <option value="review">Ditinjau</option>
                    <option value="accepted">Diterima</option>
                    <option value="done">Selesai</option>
                </select>

            </label>

        </div>

    </div>


    {{-- REFERRAL TABLE --}}

    <div class="hc-table-wrap">

        <table class="hc-table">

            <thead>

                <tr>
                    <th>ID Rujukan</th>
                    <th>Nama Pasien</th>
                    <th>Fasilitas Pengirim</th>
                    <th>Tanggal</th>
                    <th>Jenis Layanan</th>
                    <th>Status</th>
                </tr>

            </thead>


            <tbody data-live-region="recent">

                @forelse($recentReferrals as $referral)

                    <tr
                        data-referral-row
                        data-status="{{ $referral['status_key'] }}"
                    >

                        {{-- REFERRAL ID --}}

                        <td>
                            <span class="hc-ref-code">
                                {{ $referral['id'] }}
                            </span>
                        </td>


                        {{-- PATIENT --}}

                        <td>

                            <div class="hc-person-cell">

                                <span class="hc-person-mark {{ $referral['avatar'] }}">
                                    {{ $referral['initials'] }}
                                </span>

                                <span>
                                    {{ $referral['patient'] }}
                                </span>

                            </div>

                        </td>


                        {{-- ORIGIN FACILITY --}}

                        <td>
                            {{ $referral['origin'] }}
                        </td>


                        {{-- DATE --}}

                        <td>
                            {{ $referral['date'] }}
                        </td>


                        {{-- SERVICE CATEGORY --}}

                        <td>
                            {{ $referral['service'] }}
                        </td>


                        {{-- STATUS --}}

                        <td>

                            <span class="hc-status-pill {{ $referral['status_key'] }}">
                                {{ $referral['status'] }}
                            </span>

                        </td>

                    </tr>

                @empty
                    <tr>
                        <td colspan="6" style="text-align:center; padding:28px; color:#8a82a0;">
                            Belum ada rujukan.
                        </td>
                    </tr>
                @endforelse

            </tbody>

        </table>


        {{-- EMPTY SEARCH STATE --}}

        <div
            class="hc-empty-state"
            data-referral-empty
        >
            Tidak ada data rujukan yang sesuai dengan pencarian atau filter.
        </div>

    </div>


    {{-- TABLE FOOTER --}}

    <div class="hc-table-footer">

        <span data-referral-count>
            Menampilkan {{ count($recentReferrals) }} dari {{ count($recentReferrals) }} data rujukan
        </span>

        <span class="hc-table-footer-note">
            5 rujukan masuk terbaru
        </span>

    </div>

</section>


@endsection
