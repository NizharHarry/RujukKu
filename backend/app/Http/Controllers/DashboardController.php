<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private DashboardService $dashboardService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD INDEX
    |--------------------------------------------------------------------------
    |
    | Mengambil data dashboard aktual dari database.
    |
    | Admin:
    | Menampilkan data seluruh fasilitas.
    |
    | Doctor:
    | Menampilkan data fasilitas tempat bertugas.
    |
    */

    public function index(Request $request): View
    {
        $actor = $request->user();

        abort_unless(
            $actor instanceof User,
            401,
            'Silakan login terlebih dahulu.'
        );

        abort_unless(
            $actor->isStaff(),
            403,
            'Anda tidak memiliki akses ke dashboard petugas.'
        );

        /*
         * Retrieve dashboard data from Service.
         */

        $dashboardData = $this->dashboardService
            ->getDashboardData($actor);

        /*
         * Pass all dashboard variables to the existing Blade.
         * The existing design and layout are preserved.
         */

        return view(
            'healthcare.dashboard.index',
            $dashboardData
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD SUMMARY (API JSON)
    |--------------------------------------------------------------------------
    |
    | Versi JSON dari data dashboard untuk klien API.
    | Route web tetap memakai index() yang merender Blade.
    |
    */

    public function summary(Request $request): JsonResponse
    {
        $actor = $request->user();

        abort_unless(
            $actor instanceof User && $actor->isStaff(),
            403,
            'Anda tidak memiliki akses ke dashboard petugas.'
        );

        return response()->json([
            'success' => true,
            'message' => 'Data dashboard berhasil diambil.',
            'data' => $this->dashboardService->getDashboardData($actor),
        ]);
    }
}
