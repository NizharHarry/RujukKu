<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\HealthcareService;
use App\Models\ServiceSchedule;
use App\Models\User;
use App\Services\ServiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function __construct(
        private ServiceService $serviceService
    ) {}

    /**
     * GET /api/facilities
     * Katalog fasilitas aktif untuk pasien dan petugas yang terautentikasi.
     */
    public function facilities(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:30'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $facilities = $this->serviceService->getFacilities(
            $this->actor($request),
            $validated,
            (int) ($validated['per_page'] ?? 100)
        );

        $facilities->through(
            fn (Facility $facility) => $this->facilityPayload($facility)
        );

        return response()->json([
            'success' => true,
            'message' => 'Katalog fasilitas berhasil diambil.',
            'data' => $facilities,
        ]);
    }

    /**
     * GET /api/doctors?facility_id={id}
     * Daftar dokter yang terdaftar di fasilitas. Data akun sensitif tidak dikirim.
     */
    public function doctors(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'facility_id' => ['required', 'integer', 'exists:facilities,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $doctors = $this->serviceService->getDoctors(
            $this->actor($request),
            (int) $validated['facility_id'],
            (int) ($validated['per_page'] ?? 50)
        );

        $doctors->through(fn (User $doctor) => [
            'id' => $doctor->id,
            'name' => $doctor->name,
            'facility_id' => $doctor->facility_id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Daftar dokter berhasil diambil.',
            'data' => $doctors,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | HEALTHCARE SERVICES
    |--------------------------------------------------------------------------
    */

    /**
     * GET /api/services
     *
     * Menampilkan daftar layanan kesehatan.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'status' => [
                'nullable',
                'in:active,inactive',
            ],

            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $services = $this->serviceService->getServices(
            $this->actor($request),
            $validated,
            (int) ($validated['per_page'] ?? 15)
        );

        $services->through(
            fn (HealthcareService $service) =>
                $this->servicePayload($service)
        );

        return response()->json([
            'success' => true,
            'message' => 'Daftar layanan berhasil diambil.',
            'data' => $services,
        ]);
    }

    /**
     * POST /api/services
     *
     * Membuat layanan kesehatan.
     */
    public function store(Request $request): JsonResponse
    {
        $service = $this->serviceService->createService(
            $this->actor($request),
            $request->all()
        );

        return response()->json([
            'success' => true,
            'message' => 'Layanan kesehatan berhasil ditambahkan.',
            'data' => $this->servicePayload($service),
        ], 201);
    }

    /**
     * GET /api/services/{service}
     *
     * Mengambil detail layanan.
     */
    public function show(
        Request $request,
        int $service
    ): JsonResponse {
        $serviceData = $this->serviceService->getService(
            $this->actor($request),
            $service
        );

        return response()->json([
            'success' => true,
            'message' => 'Detail layanan berhasil diambil.',
            'data' => $this->servicePayload($serviceData),
        ]);
    }

    /**
     * PUT/PATCH /api/services/{service}
     *
     * Memperbarui layanan kesehatan.
     */
    public function update(
        Request $request,
        int $service
    ): JsonResponse {
        $serviceData = $this->serviceService->updateService(
            $this->actor($request),
            $service,
            $request->all()
        );

        return response()->json([
            'success' => true,
            'message' => 'Layanan kesehatan berhasil diperbarui.',
            'data' => $this->servicePayload($serviceData),
        ]);
    }

    /**
     * DELETE /api/services/{service}
     *
     * Menonaktifkan layanan tanpa menghapus riwayat.
     */
    public function destroy(
        Request $request,
        int $service
    ): JsonResponse {
        $serviceData = $this->serviceService->deactivateService(
            $this->actor($request),
            $service
        );

        return response()->json([
            'success' => true,
            'message' => 'Layanan berhasil dinonaktifkan.',
            'data' => $this->servicePayload($serviceData),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SERVICE SCHEDULES
    |--------------------------------------------------------------------------
    */

    /**
     * GET /api/service-schedules
     *
     * Menampilkan jadwal pemeriksaan.
     */
    public function schedules(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'service_id' => [
                'nullable',
                'integer',
                'exists:healthcare_services,id',
            ],

            'search' => [
                'nullable',
                'string',
                'max:255',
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

            'status' => [
                'nullable',
                'in:open,closed',
            ],

            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $schedules = $this->serviceService->getSchedules(
            $this->actor($request),
            $validated,
            (int) ($validated['per_page'] ?? 15)
        );

        $schedules->through(
            fn (ServiceSchedule $schedule) =>
                $this->schedulePayload($schedule)
        );

        return response()->json([
            'success' => true,
            'message' => 'Daftar jadwal berhasil diambil.',
            'data' => $schedules,
        ]);
    }

    /**
     * POST /api/service-schedules
     *
     * Membuat jadwal pemeriksaan baru.
     */
    public function storeSchedule(
        Request $request
    ): JsonResponse {
        $schedule = $this->serviceService->createSchedule(
            $this->actor($request),
            $request->all()
        );

        $schedule->load('healthcareService.facility');

        return response()->json([
            'success' => true,
            'message' => 'Jadwal pemeriksaan berhasil dibuat.',
            'data' => $this->schedulePayload($schedule),
        ], 201);
    }

    /**
     * GET /api/service-schedules/{schedule}
     *
     * Mengambil detail jadwal.
     */
    public function showSchedule(
        Request $request,
        int $schedule
    ): JsonResponse {
        $scheduleData = $this->serviceService->getSchedule(
            $this->actor($request),
            $schedule
        );

        return response()->json([
            'success' => true,
            'message' => 'Detail jadwal berhasil diambil.',
            'data' => $this->schedulePayload($scheduleData),
        ]);
    }

    /**
     * PUT/PATCH /api/service-schedules/{schedule}
     *
     * Memperbarui jadwal pemeriksaan.
     */
    public function updateSchedule(
        Request $request,
        int $schedule
    ): JsonResponse {
        $scheduleData = $this->serviceService->updateSchedule(
            $this->actor($request),
            $schedule,
            $request->all()
        );

        $scheduleData->load('healthcareService.facility');

        return response()->json([
            'success' => true,
            'message' => 'Jadwal pemeriksaan berhasil diperbarui.',
            'data' => $this->schedulePayload($scheduleData),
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

        return $user;
    }

    /*
    |--------------------------------------------------------------------------
    | SAFE SERVICE RESPONSE
    |--------------------------------------------------------------------------
    */

    private function facilityPayload(Facility $facility): array
    {
        $facility->loadMissing('services');

        return [
            'id' => $facility->id,
            'code' => $facility->code,
            'name' => $facility->name,
            'type' => $facility->type,
            'address' => $facility->address,
            'phone' => $facility->phone,
            'latitude' => $facility->latitude,
            'longitude' => $facility->longitude,
            'operational_hours' => $facility->operational_hours,
            'bpjs_accepted' => $facility->bpjs_accepted,
            'emergency_24_hours' => $facility->emergency_24_hours,
            'description' => $facility->description,
            'is_active' => (bool) $facility->is_active,
            'services' => $facility->services
                ->map(fn (HealthcareService $service) => [
                    'id' => $service->id,
                    'name' => $service->name,
                    'specialty' => $service->specialty,
                    'description' => $service->description,
                    'daily_capacity' => $service->daily_capacity,
                    'status' => $service->status,
                ])
                ->values()
                ->all(),
            'created_at' => $facility->created_at,
            'updated_at' => $facility->updated_at,
        ];
    }

    private function servicePayload(
        HealthcareService $service
    ): array {
        $service->loadMissing('facility');

        $payload = [
            'id' => $service->id,
            'name' => $service->name,
            'specialty' => $service->specialty,
            'description' => $service->description,
            'daily_capacity' => $service->daily_capacity,
            'status' => $service->status,

            'facility' => $service->facility ? [
                'id' => $service->facility->id,
                'code' => $service->facility->code,
                'name' => $service->facility->name,
                'type' => $service->facility->type,
                'address' => $service->facility->address,
            ] : null,

            'created_at' => $service->created_at,
            'updated_at' => $service->updated_at,
        ];

        if ($service->relationLoaded('schedules')) {
            $payload['schedules'] = $service->schedules
                ->map(
                    fn (ServiceSchedule $schedule) =>
                        $this->schedulePayload($schedule)
                )
                ->values()
                ->all();
        }

        return $payload;
    }

    /*
    |--------------------------------------------------------------------------
    | SAFE SCHEDULE RESPONSE
    |--------------------------------------------------------------------------
    */

    private function schedulePayload(
        ServiceSchedule $schedule
    ): array {
        $schedule->loadMissing([
            'healthcareService.facility',
            'doctor',
        ]);

        $service = $schedule->healthcareService;

        return [
            'id' => $schedule->id,

            'schedule_date' => $schedule->schedule_date
                ? $schedule->schedule_date->format('Y-m-d')
                : null,

            'start_time' => $schedule->start_time,
            'end_time' => $schedule->end_time,

            'capacity' => $schedule->capacity,
            'booked_count' => $schedule->booked_count,

            'remaining_capacity' =>
                $schedule->remainingCapacity(),

            'status' => $schedule->status,

            'doctor' => $schedule->doctor ? [
                'id' => $schedule->doctor->id,
                'name' => $schedule->doctor->name,
            ] : null,

            'healthcare_service' => $service ? [
                'id' => $service->id,
                'name' => $service->name,
                'specialty' => $service->specialty,
                'status' => $service->status,

                'facility' => $service->facility ? [
                    'id' => $service->facility->id,
                    'name' => $service->facility->name,
                    'code' => $service->facility->code,
                ] : null,
            ] : null,

            'created_at' => $schedule->created_at,
            'updated_at' => $schedule->updated_at,
        ];
    }
}
