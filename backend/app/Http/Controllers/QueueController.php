<?php

namespace App\Http\Controllers;

use App\Models\ServiceQueue;
use App\Models\User;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    public function __construct(private QueueService $queueService) {}

    public function store(Request $request): JsonResponse
    {
        $queue = $this->queueService->bookQueue(
            $this->actor($request),
            $request->only(['service_schedule_id', 'patient_id', 'referral_id', 'notes'])
        );

        return response()->json([
            'success' => true,
            'message' => 'Antrean berhasil dibuat.',
            'data' => $this->queuePayload($queue),
        ], 201);
    }

    public function myQueues(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:waiting,called,serving,completed,cancelled'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $queues = $this->queueService->getPatientQueues(
            $this->actor($request),
            $filters,
            (int) ($filters['per_page'] ?? 20)
        );
        $queues->through(fn (ServiceQueue $queue) => $this->queuePayload($queue));

        return response()->json([
            'success' => true,
            'message' => 'Riwayat antrean berhasil diambil.',
            'data' => $queues,
        ]);
    }

    public function showBooking(Request $request, string $bookingCode): JsonResponse
    {
        $queue = $this->queueService->getPatientBooking(
            $this->actor($request),
            $bookingCode
        );

        return response()->json([
            'success' => true,
            'message' => 'Detail booking berhasil diambil.',
            'data' => $this->queuePayload($queue),
        ]);
    }

    public function cancelOwnBooking(Request $request, int $queue): JsonResponse
    {
        $cancelled = $this->queueService->cancelOwnBooking(
            $this->actor($request),
            $queue
        );

        return response()->json([
            'success' => true,
            'message' => 'Antrean berhasil dibatalkan.',
            'data' => $this->queuePayload($cancelled),
        ]);
    }

    public function scheduleQueues(Request $request, int $schedule): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:waiting,called,serving,completed,cancelled'],
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $queues = $this->queueService->getScheduleQueues(
            $this->actor($request),
            $schedule,
            $filters,
            (int) ($filters['per_page'] ?? 20)
        );
        $queues->through(fn (ServiceQueue $queue) => $this->queuePayload($queue));

        return response()->json([
            'success' => true,
            'message' => 'Daftar antrean jadwal berhasil diambil.',
            'data' => $queues,
        ]);
    }

    public function updateStatus(Request $request, int $queue): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:called,serving,completed,cancelled'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->queueService->updateQueueStatus(
            $this->actor($request),
            $queue,
            $validated['status'],
            $validated['notes'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'Status antrean berhasil diperbarui.',
            'data' => $this->queuePayload($updated),
        ]);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401, 'Silakan login terlebih dahulu.');
        return $user;
    }

    private function queuePayload(ServiceQueue $queue): array
    {
        $queue->loadMissing([
            'patient',
            'serviceSchedule.doctor',
            'serviceSchedule.healthcareService.facility',
            'referral',
        ]);

        $schedule = $queue->serviceSchedule;
        $service = $schedule?->healthcareService;
        $facility = $service?->facility;

        return [
            'id' => $queue->id,
            'booking_code' => $queue->booking_code,
            'queue_number' => $queue->queue_number,
            'status' => $queue->status,
            'source' => $queue->source,
            'notes' => $queue->notes,
            'checked_in_at' => $queue->checked_in_at,
            'called_at' => $queue->called_at,
            'started_at' => $queue->started_at,
            'completed_at' => $queue->completed_at,
            'cancelled_at' => $queue->cancelled_at,
            'patient' => $queue->patient ? [
                'id' => $queue->patient->id,
                'name' => $queue->patient->name,
                'medical_record_no' => $queue->patient->medical_record_no,
            ] : null,
            'service_schedule' => $schedule ? [
                'id' => $schedule->id,
                'schedule_date' => $schedule->schedule_date?->format('Y-m-d'),
                'start_time' => $schedule->start_time,
                'end_time' => $schedule->end_time,
                'doctor' => $schedule->doctor ? [
                    'id' => $schedule->doctor->id,
                    'name' => $schedule->doctor->name,
                ] : null,
                'healthcare_service' => $service ? [
                    'id' => $service->id,
                    'name' => $service->name,
                    'specialty' => $service->specialty,
                ] : null,
                'facility' => $facility ? [
                    'id' => $facility->id,
                    'name' => $facility->name,
                    'address' => $facility->address,
                ] : null,
            ] : null,
            'referral' => $queue->referral ? [
                'id' => $queue->referral->id,
                'code' => $queue->referral->code,
                'status' => $queue->referral->status,
            ] : null,
            'created_at' => $queue->created_at,
        ];
    }
}
