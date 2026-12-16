<?php

namespace App\Http\Controllers;

use App\Models\Referral;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        private ReportService $reportService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | REFERRAL SUMMARY
    |--------------------------------------------------------------------------
    |
    | GET /api/reports/summary
    |
    */

    public function summary(Request $request): JsonResponse
    {
        $filters = $this->reportFilters($request);

        $result = $this->reportService->getSummary(
            $this->actor($request),
            $filters
        );

        return response()->json([
            'success' => true,
            'message' => 'Ringkasan laporan berhasil diambil.',
            'data' => $result,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | REFERRAL DETAILS
    |--------------------------------------------------------------------------
    |
    | GET /api/reports/referrals
    |
    */

    public function referrals(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'status' => [
                'nullable',
                'in:pending,under_review,accepted,scheduled,completed,rejected,cancelled',
            ],

            'priority' => [
                'nullable',
                'in:normal,urgent,emergency',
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

            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $perPage = (int) (
            $validated['per_page'] ?? 15
        );

        unset($validated['per_page']);

        $referrals = $this->reportService->getReferrals(
            $this->actor($request),
            $validated,
            $perPage
        );

        $referrals->through(
            fn (Referral $referral) =>
                $this->referralPayload($referral)
        );

        return response()->json([
            'success' => true,
            'message' => 'Detail laporan rujukan berhasil diambil.',
            'data' => $referrals,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | MONTHLY STATISTICS
    |--------------------------------------------------------------------------
    |
    | GET /api/reports/monthly
    |
    */

    public function monthly(Request $request): JsonResponse
    {
        $filters = $this->reportFilters($request);

        $result = $this->reportService->getMonthlyStats(
            $this->actor($request),
            $filters
        );

        return response()->json([
            'success' => true,
            'message' => 'Statistik rujukan bulanan berhasil diambil.',
            'data' => $result,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | FACILITY PERFORMANCE
    |--------------------------------------------------------------------------
    |
    | GET /api/reports/facility-performance
    |
    */

    public function facilityPerformance(
        Request $request
    ): JsonResponse {
        $filters = $this->reportFilters($request);

        $result = $this->reportService->getFacilityPerformance(
            $this->actor($request),
            $filters
        );

        return response()->json([
            'success' => true,
            'message' => 'Laporan performa fasilitas berhasil diambil.',
            'data' => $result,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | REPORT FILTER VALIDATION
    |--------------------------------------------------------------------------
    */

    private function reportFilters(Request $request): array
    {
        return $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'status' => [
                'nullable',
                'in:pending,under_review,accepted,scheduled,completed,rejected,cancelled',
            ],

            'priority' => [
                'nullable',
                'in:normal,urgent,emergency',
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
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHENTICATED ACTOR
    |--------------------------------------------------------------------------
    */

    private function actor(Request $request): User
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User,
            401,
            'Silakan login terlebih dahulu.'
        );

        abort_unless(
            $user->isStaff(),
            403,
            'Anda tidak memiliki akses ke laporan operasional.'
        );

        return $user;
    }

    /*
    |--------------------------------------------------------------------------
    | SAFE REFERRAL REPORT RESPONSE
    |--------------------------------------------------------------------------
    */

    private function referralPayload(Referral $referral): array
    {
        $referral->loadMissing([
            'patient',
            'referringFacility',
            'destinationFacility',
            'healthcareService',
            'createdBy',
            'reviewedBy',
        ]);

        return [
            'id' => $referral->id,

            'code' => $referral->code,

            'status' => $referral->status,

            'priority' => $referral->priority,

            'specialty' => $referral->specialty,

            'patient' => $referral->patient ? [
                'id' => $referral->patient->id,
                'medical_record_no' =>
                    $referral->patient->medical_record_no,
                'name' => $referral->patient->name,
            ] : null,

            'referring_facility' =>
                $this->facilityPayload(
                    $referral->referringFacility
                ),

            'destination_facility' =>
                $this->facilityPayload(
                    $referral->destinationFacility
                ),

            'healthcare_service' =>
                $referral->healthcareService ? [
                    'id' => $referral->healthcareService->id,
                    'name' => $referral->healthcareService->name,
                ] : null,

            'created_by' => $referral->createdBy?->name,

            'reviewed_by' => $referral->reviewedBy?->name,

            'created_at' => $referral->created_at,

            'completed_at' => $referral->completed_at,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | SAFE FACILITY RESPONSE
    |--------------------------------------------------------------------------
    */

    private function facilityPayload($facility): ?array
    {
        if (!$facility) {
            return null;
        }

        return [
            'id' => $facility->id,
            'code' => $facility->code,
            'name' => $facility->name,
            'type' => $facility->type,
        ];
    }
}
