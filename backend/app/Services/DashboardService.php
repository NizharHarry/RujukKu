<?php

namespace App\Services;

use App\Models\HealthcareService;
use App\Models\Patient;
use App\Models\Referral;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Menyediakan seluruh data yang diperlukan dashboard.
     *
     * Admin:
     * Mengakses statistik seluruh fasilitas.
     *
     * Doctor:
     * Mengakses statistik fasilitas tempat bertugas.
     */
    public function getDashboardData(User $actor): array
    {
        $facilityId = $this->getFacilityScope($actor);

        /*
        |--------------------------------------------------------------------------
        | TOTAL PATIENTS
        |--------------------------------------------------------------------------
        */

        $totalPatients = Patient::query()
            ->when(
                $facilityId !== null,
                fn ($query) => $query->where(
                    'facility_id',
                    $facilityId
                )
            )
            ->count();

        /*
        |--------------------------------------------------------------------------
        | INCOMING REFERRALS
        |--------------------------------------------------------------------------
        */

        $incomingQuery = Referral::query();

        if ($facilityId !== null) {
            $incomingQuery->where(
                'destination_facility_id',
                $facilityId
            );
        }

        $incomingReferrals = (clone $incomingQuery)->count();

        /*
        |--------------------------------------------------------------------------
        | OUTGOING REFERRALS
        |--------------------------------------------------------------------------
        */

        $outgoingQuery = Referral::query();

        if ($facilityId !== null) {
            $outgoingQuery->where(
                'referring_facility_id',
                $facilityId
            );
        }

        $outgoingReferrals = $outgoingQuery->count();

        /*
        |--------------------------------------------------------------------------
        | ACTIVE HEALTHCARE SERVICES
        |--------------------------------------------------------------------------
        */

        $activeServices = HealthcareService::query()
            ->where('status', 'active')
            ->when(
                $facilityId !== null,
                fn ($query) => $query->where(
                    'facility_id',
                    $facilityId
                )
            )
            ->count();

        /*
        |--------------------------------------------------------------------------
        | REFERRAL STATUS SUMMARY
        |--------------------------------------------------------------------------
        |
        | Status:
        | pending      = waiting
        | under_review = review
        | accepted     = accepted
        | scheduled    = accepted
        | completed    = completed
        | rejected     = rejected
        | cancelled    = cancelled
        |
        */

        $statusQuery = Referral::query();

        if ($facilityId !== null) {
            $statusQuery->where(
                'destination_facility_id',
                $facilityId
            );
        }

        $statusCounts = $statusQuery
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $waitingCount = (int) (
            $statusCounts[Referral::STATUS_PENDING] ?? 0
        );

        $reviewCount = (int) (
            $statusCounts[Referral::STATUS_UNDER_REVIEW] ?? 0
        );

        $acceptedCount =
            (int) ($statusCounts[Referral::STATUS_ACCEPTED] ?? 0)
            +
            (int) ($statusCounts[Referral::STATUS_SCHEDULED] ?? 0);

        $completedCount = (int) (
            $statusCounts[Referral::STATUS_COMPLETED] ?? 0
        );

        $rejectedCount = (int) (
            $statusCounts[Referral::STATUS_REJECTED] ?? 0
        );

        $cancelledCount = (int) (
            $statusCounts[Referral::STATUS_CANCELLED] ?? 0
        );

        $referralTotal = array_sum([
            $waitingCount,
            $reviewCount,
            $acceptedCount,
            $completedCount,
            $rejectedCount,
            $cancelledCount,
        ]);

        /*
        |--------------------------------------------------------------------------
        | REFERRAL STATUS PERCENTAGES
        |--------------------------------------------------------------------------
        */

        $waitingPercent = $this->percentage(
            $waitingCount,
            $referralTotal
        );

        $reviewPercent = $this->percentage(
            $reviewCount,
            $referralTotal
        );

        $acceptedPercent = $this->percentage(
            $acceptedCount,
            $referralTotal
        );

        $completedPercent = $this->percentage(
            $completedCount,
            $referralTotal
        );

        $rejectedPercent = $this->percentage(
            $rejectedCount,
            $referralTotal
        );

        $cancelledPercent = $this->percentage(
            $cancelledCount,
            $referralTotal
        );

        /*
        |--------------------------------------------------------------------------
        | CUMULATIVE DONUT POSITIONS
        |--------------------------------------------------------------------------
        |
        | These values allow the Blade view to construct
        | the conic-gradient without calculating percentages.
        |
        */

        $waitingEnd = $waitingPercent;

        $reviewEnd = $waitingEnd + $reviewPercent;

        $acceptedEnd = $reviewEnd + $acceptedPercent;

        $completedEnd = $acceptedEnd + $completedPercent;

        $rejectedEnd = $completedEnd + $rejectedPercent;

        /*
        |--------------------------------------------------------------------------
        | MONTHLY REFERRAL ACTIVITY
        |--------------------------------------------------------------------------
        |
        | Display the current month and previous 11 months.
        |
        */

        $monthlyActivity = $this->getMonthlyActivity(
            $facilityId
        );

        /*
        |--------------------------------------------------------------------------
        | RECENT INCOMING REFERRALS
        |--------------------------------------------------------------------------
        */

        $recentReferrals = $this->getRecentReferrals(
            $facilityId
        );

        /*
        |--------------------------------------------------------------------------
        | RETURN DASHBOARD DATA
        |--------------------------------------------------------------------------
        */

        return [
            // Statistics
            'totalPatients' => $totalPatients,
            'incomingReferrals' => $incomingReferrals,
            'outgoingReferrals' => $outgoingReferrals,
            'activeServices' => $activeServices,

            // Referral summary
            'referralTotal' => $referralTotal,

            'waitingCount' => $waitingCount,
            'reviewCount' => $reviewCount,
            'acceptedCount' => $acceptedCount,
            'completedCount' => $completedCount,
            'rejectedCount' => $rejectedCount,
            'cancelledCount' => $cancelledCount,

            // Percentages
            'waitingPercent' => $waitingPercent,
            'reviewPercent' => $reviewPercent,
            'acceptedPercent' => $acceptedPercent,
            'completedPercent' => $completedPercent,
            'rejectedPercent' => $rejectedPercent,
            'cancelledPercent' => $cancelledPercent,

            // Donut positions
            'waitingEnd' => $waitingEnd,
            'reviewEnd' => $reviewEnd,
            'acceptedEnd' => $acceptedEnd,
            'completedEnd' => $completedEnd,
            'rejectedEnd' => $rejectedEnd,

            // Chart and table
            'monthlyActivity' => $monthlyActivity,
            'recentReferrals' => $recentReferrals,

            // Context
            'facilityId' => $facilityId,
            'generatedAt' => now(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | GET MONTHLY REFERRAL ACTIVITY
    |--------------------------------------------------------------------------
    */

    private function getMonthlyActivity(
        ?int $facilityId
    ): array {
        $startDate = now()
            ->subMonths(11)
            ->startOfMonth();

        $endDate = now()->endOfMonth();

        /*
         * Incoming referrals grouped by creation month.
         */

        $incomingQuery = Referral::query()
            ->whereBetween('created_at', [
                $startDate,
                $endDate,
            ]);

        if ($facilityId !== null) {
            $incomingQuery->where(
                'destination_facility_id',
                $facilityId
            );
        }

        $incomingByMonth = $incomingQuery
            ->selectRaw(
                "DATE_FORMAT(created_at, '%Y-%m') as period"
            )
            ->selectRaw('COUNT(*) as total')
            ->groupBy('period')
            ->pluck('total', 'period')
            ->all();

        /*
         * Completed referrals grouped by completion month.
         */

        $completedQuery = Referral::query()
            ->where(
                'status',
                Referral::STATUS_COMPLETED
            )
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [
                $startDate,
                $endDate,
            ]);

        if ($facilityId !== null) {
            $completedQuery->where(
                'destination_facility_id',
                $facilityId
            );
        }

        $completedByMonth = $completedQuery
            ->selectRaw(
                "DATE_FORMAT(completed_at, '%Y-%m') as period"
            )
            ->selectRaw('COUNT(*) as total')
            ->groupBy('period')
            ->pluck('total', 'period')
            ->all();

        /*
         * Indonesian month labels.
         */

        $monthNames = [
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Apr',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Agu',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
        ];

        $result = [];
        $maximumValue = 0;

        for ($i = 0; $i < 12; $i++) {
            $month = $startDate->copy()->addMonths($i);

            $period = $month->format('Y-m');

            $incoming = (int) (
                $incomingByMonth[$period] ?? 0
            );

            $completed = (int) (
                $completedByMonth[$period] ?? 0
            );

            $maximumValue = max(
                $maximumValue,
                $incoming,
                $completed
            );

            $result[] = [
                'month' => $monthNames[(int) $month->format('n')],
                'period' => $period,

                // Actual values
                'incoming' => $incoming,
                'completed' => $completed,
            ];
        }

        /*
         * Provide chart scaling information.
         */

        $chartMaximum = max(
            20,
            (int) (ceil($maximumValue / 20) * 20)
        );

        foreach ($result as &$activity) {
            $activity['incomingHeight'] = round(
                ($activity['incoming'] / $chartMaximum) * 80,
                2
            );

            $activity['completedHeight'] = round(
                ($activity['completed'] / $chartMaximum) * 80,
                2
            );
        }

        unset($activity);

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | GET RECENT INCOMING REFERRALS
    |--------------------------------------------------------------------------
    */

    private function getRecentReferrals(
        ?int $facilityId
    ): array {
        $query = Referral::query()
            ->with([
                'patient',
                'referringFacility',
                'destinationFacility',
                'healthcareService',
            ]);

        if ($facilityId !== null) {
            $query->where(
                'destination_facility_id',
                $facilityId
            );
        }

        return $query
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(function (Referral $referral) {
                $patientName = $referral->patient?->name
                    ?? 'Pasien tidak tersedia';

                $statusMap = [
                    Referral::STATUS_PENDING => [
                        'label' => 'Menunggu',
                        'key' => 'waiting',
                    ],

                    Referral::STATUS_UNDER_REVIEW => [
                        'label' => 'Ditinjau',
                        'key' => 'review',
                    ],

                    Referral::STATUS_ACCEPTED => [
                        'label' => 'Diterima',
                        'key' => 'accepted',
                    ],

                    Referral::STATUS_SCHEDULED => [
                        'label' => 'Terjadwal',
                        'key' => 'scheduled',
                    ],

                    Referral::STATUS_COMPLETED => [
                        'label' => 'Selesai',
                        'key' => 'done',
                    ],

                    Referral::STATUS_REJECTED => [
                        'label' => 'Ditolak',
                        'key' => 'rejected',
                    ],

                    Referral::STATUS_CANCELLED => [
                        'label' => 'Dibatalkan',
                        'key' => 'cancelled',
                    ],
                ];

                $status = $statusMap[$referral->status] ?? [
                    'label' => ucfirst($referral->status),
                    'key' => 'waiting',
                ];

                $avatarStyles = [
                    'person-lavender',
                    'person-pink',
                    'person-blue',
                    'person-mint',
                    'person-yellow',
                ];

                $avatarIndex = crc32($referral->code) % count(
                    $avatarStyles
                );

                return [
                    'id' => $referral->code,

                    'patient' => $patientName,

                    'initials' => $this->getInitials(
                        $patientName
                    ),

                    'avatar' => $avatarStyles[$avatarIndex],

                    'origin' => $referral->referringFacility?->name
                        ?? '-',

                    'date' => $this->formatIndonesianDate(
                        $referral->created_at
                    ),

                    'service' =>
                        $referral->healthcareService?->name
                        ?? $referral->specialty
                        ?? 'Belum ditentukan',

                    'status' => $status['label'],
                    'status_key' => $status['key'],
                ];
            })
            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | GET PATIENT INITIALS
    |--------------------------------------------------------------------------
    */

    private function getInitials(string $name): string
    {
        $parts = preg_split(
            '/\s+/',
            trim($name),
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        if (empty($parts)) {
            return '-';
        }

        $first = mb_substr($parts[0], 0, 1);

        $last = count($parts) > 1
            ? mb_substr($parts[count($parts) - 1], 0, 1)
            : '';

        return mb_strtoupper($first . $last);
    }

    /*
    |--------------------------------------------------------------------------
    | FORMAT DATE IN INDONESIAN
    |--------------------------------------------------------------------------
    */

    private function formatIndonesianDate(
        ?Carbon $date
    ): string {
        if (!$date) {
            return '-';
        }

        $monthNames = [
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Apr',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Agu',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
        ];

        return $date->format('d')
            . ' '
            . $monthNames[(int) $date->format('n')]
            . ' '
            . $date->format('Y');
    }

    /*
    |--------------------------------------------------------------------------
    | CALCULATE PERCENTAGE
    |--------------------------------------------------------------------------
    */

    private function percentage(
        int $value,
        int $total
    ): float {
        if ($total <= 0) {
            return 0;
        }

        return round(($value / $total) * 100, 2);
    }

    /*
    |--------------------------------------------------------------------------
    | FACILITY ACCESS SCOPE
    |--------------------------------------------------------------------------
    */

    private function getFacilityScope(User $actor): ?int
    {
        if ($actor->isAdmin()) {
            return null;
        }

        if (
            $actor->isDoctor()
            && $actor->facility_id !== null
        ) {
            return (int) $actor->facility_id;
        }

        throw new AuthorizationException(
            'Anda tidak memiliki akses ke dashboard petugas.'
        );
    }
}
