<?php

namespace App\Repositories;

use App\Models\Facility;
use App\Models\Referral;
use App\Repositories\Contracts\ReportRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportRepository implements ReportRepositoryInterface
{
    /*
    |--------------------------------------------------------------------------
    | REFERRAL SUMMARY
    |--------------------------------------------------------------------------
    */

    public function getReferralSummary(
        ?int $facilityId,
        array $filters = []
    ): array {
        /*
         * Total referrals involving the requested facility.
         */

        $totalQuery = Referral::query();

        $this->applyFacilityScope(
            $totalQuery,
            $facilityId
        );

        $this->applyDateFilters(
            $totalQuery,
            $filters
        );

        $totalReferrals = $totalQuery->count();

        /*
         * Incoming referrals.
         */

        $incomingQuery = Referral::query();

        if ($facilityId !== null) {
            $incomingQuery->where(
                'destination_facility_id',
                $facilityId
            );
        }

        $this->applyDateFilters(
            $incomingQuery,
            $filters
        );

        $incomingReferrals = $incomingQuery->count();

        /*
         * Outgoing referrals.
         */

        $outgoingQuery = Referral::query();

        if ($facilityId !== null) {
            $outgoingQuery->where(
                'referring_facility_id',
                $facilityId
            );
        }

        $this->applyDateFilters(
            $outgoingQuery,
            $filters
        );

        $outgoingReferrals = $outgoingQuery->count();

        /*
         * Group referrals by status.
         */

        $statusQuery = Referral::query();

        $this->applyFacilityScope(
            $statusQuery,
            $facilityId
        );

        $this->applyDateFilters(
            $statusQuery,
            $filters
        );

        $statusResults = $statusQuery
            ->select('status')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $statusCounts = [
            Referral::STATUS_PENDING => 0,
            Referral::STATUS_UNDER_REVIEW => 0,
            Referral::STATUS_ACCEPTED => 0,
            Referral::STATUS_SCHEDULED => 0,
            Referral::STATUS_COMPLETED => 0,
            Referral::STATUS_REJECTED => 0,
            Referral::STATUS_CANCELLED => 0,
        ];

        foreach ($statusResults as $status => $count) {
            if (array_key_exists($status, $statusCounts)) {
                $statusCounts[$status] = (int) $count;
            }
        }

        /*
         * Group referrals by priority.
         */

        $priorityQuery = Referral::query();

        $this->applyFacilityScope(
            $priorityQuery,
            $facilityId
        );

        $this->applyDateFilters(
            $priorityQuery,
            $filters
        );

        $priorityResults = $priorityQuery
            ->select('priority')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('priority')
            ->pluck('total', 'priority')
            ->all();

        $priorityCounts = [
            Referral::PRIORITY_NORMAL => 0,
            Referral::PRIORITY_URGENT => 0,
            Referral::PRIORITY_EMERGENCY => 0,
        ];

        foreach ($priorityResults as $priority => $count) {
            if (array_key_exists($priority, $priorityCounts)) {
                $priorityCounts[$priority] = (int) $count;
            }
        }

        return [
            'total_referrals' => $totalReferrals,

            'incoming_referrals' => $incomingReferrals,

            'outgoing_referrals' => $outgoingReferrals,

            'status_counts' => $statusCounts,

            'priority_counts' => $priorityCounts,

            'completed_rate' => $this->percentage(
                $statusCounts[Referral::STATUS_COMPLETED],
                $totalReferrals
            ),

            'rejected_rate' => $this->percentage(
                $statusCounts[Referral::STATUS_REJECTED],
                $totalReferrals
            ),

            'pending_rate' => $this->percentage(
                $statusCounts[Referral::STATUS_PENDING],
                $totalReferrals
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | PAGINATE REFERRAL DETAILS
    |--------------------------------------------------------------------------
    */

    public function paginateReferrals(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = Referral::query()
            ->with([
                'patient',
                'referringFacility',
                'destinationFacility',
                'healthcareService',
                'createdBy',
                'reviewedBy',
            ]);

        $this->applyFacilityScope(
            $query,
            $facilityId
        );

        $this->applyReferralFilters(
            $query,
            $filters
        );

        return $query
            ->latest('created_at')
            ->paginate($this->safePerPage($perPage))
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | MONTHLY REFERRAL STATISTICS
    |--------------------------------------------------------------------------
    */

    public function getMonthlyReferralStats(
        ?int $facilityId,
        array $filters = []
    ): array {
        [$startDate, $endDate] = $this->getDateRange($filters);

        /*
         * Incoming referrals grouped by month.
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

        $this->applyStatusAndPriorityFilters(
            $incomingQuery,
            $filters
        );

        $incomingByMonth = $incomingQuery
            ->selectRaw(
                "DATE_FORMAT(created_at, '%Y-%m') as period"
            )
            ->selectRaw('COUNT(*) as total')
            ->groupBy('period')
            ->pluck('total', 'period')
            ->all();

        /*
         * Outgoing referrals grouped by month.
         */

        $outgoingQuery = Referral::query()
            ->whereBetween('created_at', [
                $startDate,
                $endDate,
            ]);

        if ($facilityId !== null) {
            $outgoingQuery->where(
                'referring_facility_id',
                $facilityId
            );
        }

        $this->applyStatusAndPriorityFilters(
            $outgoingQuery,
            $filters
        );

        $outgoingByMonth = $outgoingQuery
            ->selectRaw(
                "DATE_FORMAT(created_at, '%Y-%m') as period"
            )
            ->selectRaw('COUNT(*) as total')
            ->groupBy('period')
            ->pluck('total', 'period')
            ->all();

        /*
         * Indonesian month names.
         */

        $monthNames = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $result = [];

        $month = $startDate->copy()->startOfMonth();

        $lastMonth = $endDate->copy()->startOfMonth();

        while ($month->lte($lastMonth)) {
            $period = $month->format('Y-m');

            $result[] = [
                'period' => $period,

                'month' => $monthNames[
                    (int) $month->format('n')
                ],

                'year' => (int) $month->format('Y'),

                'incoming' => (int) (
                    $incomingByMonth[$period] ?? 0
                ),

                'outgoing' => (int) (
                    $outgoingByMonth[$period] ?? 0
                ),
            ];

            $month->addMonth();
        }

        return $result;
    }

    /*
    |--------------------------------------------------------------------------
    | FACILITY PERFORMANCE
    |--------------------------------------------------------------------------
    */

    public function getFacilityPerformance(
        ?int $facilityId,
        array $filters = []
    ): array {
        /*
         * Use LEFT JOIN so active facilities with zero
         * referrals can still appear in the report.
         */

        $query = DB::table('facilities as f')
            ->leftJoin(
                'referrals as r',
                function (JoinClause $join) use ($filters) {
                    $join->on(
                        'r.destination_facility_id',
                        '=',
                        'f.id'
                    );

                    /*
                     * Keep date conditions in JOIN rather
                     * than WHERE to preserve zero-referral
                     * facilities.
                     */

                    if (!empty($filters['date_from'])) {
                        $join->whereDate(
                            'r.created_at',
                            '>=',
                            $filters['date_from']
                        );
                    }

                    if (!empty($filters['date_to'])) {
                        $join->whereDate(
                            'r.created_at',
                            '<=',
                            $filters['date_to']
                        );
                    }
                }
            )
            ->where('f.is_active', true);

        if ($facilityId !== null) {
            $query->where('f.id', $facilityId);
        }

        $results = $query
            ->select([
                'f.id',
                'f.code',
                'f.name',
                'f.type',
            ])
            ->selectRaw(
                'COUNT(r.id) as total_referrals'
            )
            ->selectRaw(
                "SUM(CASE WHEN r.status = 'pending' THEN 1 ELSE 0 END) as pending"
            )
            ->selectRaw(
                "SUM(CASE WHEN r.status = 'under_review' THEN 1 ELSE 0 END) as under_review"
            )
            ->selectRaw(
                "SUM(CASE WHEN r.status = 'accepted' THEN 1 ELSE 0 END) as accepted"
            )
            ->selectRaw(
                "SUM(CASE WHEN r.status = 'scheduled' THEN 1 ELSE 0 END) as scheduled"
            )
            ->selectRaw(
                "SUM(CASE WHEN r.status = 'completed' THEN 1 ELSE 0 END) as completed"
            )
            ->selectRaw(
                "SUM(CASE WHEN r.status = 'rejected' THEN 1 ELSE 0 END) as rejected"
            )
            ->selectRaw(
                "SUM(CASE WHEN r.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled"
            )
            ->groupBy(
                'f.id',
                'f.code',
                'f.name',
                'f.type'
            )
            ->orderByDesc('total_referrals')
            ->get();

        return $results
            ->map(function ($facility) {
                $total = (int) $facility->total_referrals;

                $completed = (int) $facility->completed;

                return [
                    'facility_id' => (int) $facility->id,

                    'facility_code' => $facility->code,

                    'facility_name' => $facility->name,

                    'facility_type' => $facility->type,

                    'total_referrals' => $total,

                    'pending' => (int) $facility->pending,

                    'under_review' => (int) $facility->under_review,

                    'accepted' => (int) $facility->accepted,

                    'scheduled' => (int) $facility->scheduled,

                    'completed' => $completed,

                    'rejected' => (int) $facility->rejected,

                    'cancelled' => (int) $facility->cancelled,

                    'completed_rate' => $this->percentage(
                        $completed,
                        $total
                    ),
                ];
            })
            ->all();
    }

    /*
    |--------------------------------------------------------------------------
    | APPLY FACILITY SCOPE
    |--------------------------------------------------------------------------
    |
    | A referral is associated with a facility when that
    | facility is either its source or destination.
    |
    */

    private function applyFacilityScope(
        Builder $query,
        ?int $facilityId
    ): void {
        if ($facilityId === null) {
            return;
        }

        $query->where(function (Builder $builder) use ($facilityId) {
            $builder
                ->where('referring_facility_id', $facilityId)
                ->orWhere('destination_facility_id', $facilityId);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | APPLY REFERRAL FILTERS
    |--------------------------------------------------------------------------
    */

    private function applyReferralFilters(
        Builder $query,
        array $filters
    ): void {
        $this->applyDateFilters($query, $filters);

        $this->applyStatusAndPriorityFilters(
            $query,
            $filters
        );

        /*
         * Search by referral code, patient name, NIK,
         * medical record number, and facility name.
         */

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search === '') {
            return;
        }

        $query->where(function (Builder $builder) use ($search) {
            $builder
                ->where('code', 'like', "%{$search}%")

                ->orWhereHas(
                    'patient',
                    function (Builder $patientQuery) use ($search) {
                        $patientQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%")
                            ->orWhere(
                                'medical_record_no',
                                'like',
                                "%{$search}%"
                            );
                    }
                )

                ->orWhereHas(
                    'referringFacility',
                    function (Builder $facilityQuery) use ($search) {
                        $facilityQuery->where(
                            'name',
                            'like',
                            "%{$search}%"
                        );
                    }
                )

                ->orWhereHas(
                    'destinationFacility',
                    function (Builder $facilityQuery) use ($search) {
                        $facilityQuery->where(
                            'name',
                            'like',
                            "%{$search}%"
                        );
                    }
                );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | APPLY DATE FILTERS
    |--------------------------------------------------------------------------
    */

    private function applyDateFilters(
        Builder $query,
        array $filters
    ): void {
        if (!empty($filters['date_from'])) {
            $query->whereDate(
                'created_at',
                '>=',
                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate(
                'created_at',
                '<=',
                $filters['date_to']
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | APPLY STATUS AND PRIORITY FILTERS
    |--------------------------------------------------------------------------
    */

    private function applyStatusAndPriorityFilters(
        Builder $query,
        array $filters
    ): void {
        if (!empty($filters['status'])) {
            $query->where(
                'status',
                $filters['status']
            );
        }

        if (!empty($filters['priority'])) {
            $query->where(
                'priority',
                $filters['priority']
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET MONTHLY DATE RANGE
    |--------------------------------------------------------------------------
    */

    private function getDateRange(
        array $filters
    ): array {
        $startDate = !empty($filters['date_from'])
            ? Carbon::parse($filters['date_from'])->startOfDay()
            : now()->subMonths(11)->startOfMonth();

        $endDate = !empty($filters['date_to'])
            ? Carbon::parse($filters['date_to'])->endOfDay()
            : now()->endOfMonth();

        return [
            $startDate,
            $endDate,
        ];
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

        return round(
            ($value / $total) * 100,
            2
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SAFE PAGINATION
    |--------------------------------------------------------------------------
    */

    private function safePerPage(int $perPage): int
    {
        return max(1, min($perPage, 100));
    }
}
