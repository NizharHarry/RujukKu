<?php

namespace App\Services;

use App\Models\Facility;
use App\Models\Referral;
use App\Models\User;
use App\Repositories\Contracts\ReportRepositoryInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ReportService
{
    public function __construct(
        private ReportRepositoryInterface $reportRepository
    ) {}

    /*
    |--------------------------------------------------------------------------
    | GET REFERRAL SUMMARY
    |--------------------------------------------------------------------------
    */

    public function getSummary(
        User $actor,
        array $filters = []
    ): array {
        $facilityId = $this->getFacilityScope($actor);

        $validated = $this->validateFilters($filters);

        /*
         * Summary repository currently supports date filters.
         */

        $summary = $this->reportRepository->getReferralSummary(
            $facilityId,
            $this->dateFilters($validated)
        );

        return [
            'summary' => $summary,

            'filters' => $this->dateFilters($validated),

            'facility_id' => $facilityId,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | GET REFERRAL DETAILS
    |--------------------------------------------------------------------------
    */

    public function getReferrals(
        User $actor,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $facilityId = $this->getFacilityScope($actor);

        $validated = $this->validateFilters($filters);

        return $this->reportRepository->paginateReferrals(
            $facilityId,
            $validated,
            $this->safePerPage($perPage)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GET MONTHLY REFERRAL STATISTICS
    |--------------------------------------------------------------------------
    */

    public function getMonthlyStats(
        User $actor,
        array $filters = []
    ): array {
        $facilityId = $this->getFacilityScope($actor);

        $validated = $this->validateFilters($filters);

        return [
            'monthly_statistics' =>
                $this->reportRepository->getMonthlyReferralStats(
                    $facilityId,
                    $validated
                ),

            'filters' => $validated,

            'facility_id' => $facilityId,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | GET FACILITY PERFORMANCE
    |--------------------------------------------------------------------------
    */

    public function getFacilityPerformance(
        User $actor,
        array $filters = []
    ): array {
        $facilityId = $this->getFacilityScope($actor);

        $validated = $this->validateFilters($filters);

        /*
         * Facility performance repository currently supports
         * date filters only.
         */

        return [
            'facilities' =>
                $this->reportRepository->getFacilityPerformance(
                    $facilityId,
                    $this->dateFilters($validated)
                ),

            'filters' => $this->dateFilters($validated),

            'facility_id' => $facilityId,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATE REPORT FILTERS
    |--------------------------------------------------------------------------
    */

    private function validateFilters(array $filters): array
    {
        return Validator::make(
            $filters,
            [
                'search' => [
                    'nullable',
                    'string',
                    'max:255',
                ],

                'status' => [
                    'nullable',
                    Rule::in([
                        Referral::STATUS_PENDING,
                        Referral::STATUS_UNDER_REVIEW,
                        Referral::STATUS_ACCEPTED,
                        Referral::STATUS_SCHEDULED,
                        Referral::STATUS_COMPLETED,
                        Referral::STATUS_REJECTED,
                        Referral::STATUS_CANCELLED,
                    ]),
                ],

                'priority' => [
                    'nullable',
                    Rule::in([
                        Referral::PRIORITY_NORMAL,
                        Referral::PRIORITY_URGENT,
                        Referral::PRIORITY_EMERGENCY,
                    ]),
                ],

                'date_from' => [
                    'nullable',
                    'date',
                ],

                'date_to' => [
                    'nullable',
                    'date',
                    'after_or_equal:date_from',
                ],
            ]
        )->validate();
    }

    /*
    |--------------------------------------------------------------------------
    | EXTRACT DATE FILTERS
    |--------------------------------------------------------------------------
    */

    private function dateFilters(array $filters): array
    {
        return array_filter(
            [
                'date_from' => $filters['date_from'] ?? null,
                'date_to' => $filters['date_to'] ?? null,
            ],
            fn ($value) => $value !== null && $value !== ''
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FACILITY ACCESS SCOPE
    |--------------------------------------------------------------------------
    |
    | Admin:
    | Access to all facilities.
    |
    | Doctor:
    | Access to referrals involving their assigned facility.
    |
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
            $facility = $actor->facility;

            if (!$facility || !$facility->is_active) {
                throw new AuthorizationException(
                    'Fasilitas akun Dokter tidak aktif.'
                );
            }

            return (int) $actor->facility_id;
        }

        throw new AuthorizationException(
            'Anda tidak memiliki akses ke laporan operasional.'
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
