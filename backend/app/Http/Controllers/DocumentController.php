<?php

namespace App\Http\Controllers;

use App\Models\PatientDocument;
use App\Models\ReferralDocument;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    private const STORAGE_DISK = 'local';

    public function __construct(
        private DocumentService $documentService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | LIST DOCUMENTS (ADMIN & DOCTOR DASHBOARD)
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'verification_status' => [
                'nullable',
                Rule::in(['pending', 'verified', 'rejected']),
            ],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $perPage = (int) ($filters['per_page'] ?? 50);
        unset($filters['per_page']);

        $result = $this->documentService->getStaffDocuments(
            $request->user(),
            $filters,
            $perPage
        );

        $patientDocuments = collect($result['patient_documents']->items())
            ->map(fn (PatientDocument $document) => array_merge(
                $this->patientDocumentPayload($document),
                [
                    'source' => 'patient',
                    'patient_name' => $document->patient?->name,
                    'referral_code' => null,
                ]
            ));

        $referralDocuments = collect($result['referral_documents']->items())
            ->map(fn (ReferralDocument $document) => array_merge(
                $this->referralDocumentPayload($document),
                [
                    'source' => 'referral',
                    'patient_name' => $document->patient?->name,
                    'referral_code' => $document->referral?->code,
                ]
            ));

        $documents = $patientDocuments
            ->concat($referralDocuments)
            ->sortByDesc(fn (array $document) => (string) $document['created_at'])
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Daftar dokumen berhasil diambil.',
            'data' => [
                'documents' => $documents,
                'totals' => [
                    'patient_documents' => $result['patient_documents']->total(),
                    'referral_documents' => $result['referral_documents']->total(),
                ],
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | UPLOAD PATIENT DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function storePatientDocument(
        Request $request,
        int $patient
    ): JsonResponse {
        $validated = $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:pdf,doc,docx',
                'max:10240',
            ],

            'category' => [
                'required',
                Rule::in([
                    PatientDocument::CATEGORY_IDENTITY,
                    PatientDocument::CATEGORY_INSURANCE,
                    PatientDocument::CATEGORY_MEDICAL_RECORD,
                    PatientDocument::CATEGORY_OTHER,
                ]),
            ],
        ]);

        $document = $this->documentService->uploadPatientDocument(
            $request->user(),
            $patient,
            $validated['file'],
            $validated['category']
        );

        return response()->json([
            'success' => true,
            'message' => 'Dokumen pasien berhasil diunggah.',
            'data' => $this->patientDocumentPayload($document, (int) $request->user()->id),
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | LIST OWN PATIENT DOCUMENTS
    |--------------------------------------------------------------------------
    */

    public function myPatientDocuments(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => [
                'nullable',
                Rule::in([
                    PatientDocument::CATEGORY_IDENTITY,
                    PatientDocument::CATEGORY_INSURANCE,
                    PatientDocument::CATEGORY_MEDICAL_RECORD,
                    PatientDocument::CATEGORY_OTHER,
                ]),
            ],
            'verification_status' => [
                'nullable',
                Rule::in([
                    PatientDocument::STATUS_PENDING,
                    PatientDocument::STATUS_VERIFIED,
                    PatientDocument::STATUS_REJECTED,
                ]),
            ],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $documents = $this->documentService->getOwnPatientDocuments(
            $request->user(),
            $filters,
            (int) ($filters['per_page'] ?? 20)
        );

        $documents->through(
            fn (PatientDocument $document) =>
                $this->patientDocumentPayload(
                    $document,
                    (int) $request->user()->id
                )
        );

        return response()->json([
            'success' => true,
            'message' => 'Daftar dokumen pasien berhasil diambil.',
            'data' => $documents,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE OWN PATIENT DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function destroyOwnPatientDocument(
        Request $request,
        int $document
    ): JsonResponse {
        $this->documentService->deleteOwnPatientDocument(
            $request->user(),
            $document
        );

        return response()->json([
            'success' => true,
            'message' => 'Dokumen berhasil dihapus.',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | UPLOAD REFERRAL DOCUMENTS
    |--------------------------------------------------------------------------
    */

    public function storeReferralDocuments(
        Request $request,
        int $referral
    ): JsonResponse {
        $validated = $request->validate([
            'referral_letter' => [
                'nullable',
                'file',
                'mimes:pdf,doc,docx',
                'max:10240',
            ],

            'examination_results' => [
                'sometimes',
                'array',
            ],

            'examination_results.*' => [
                'file',
                'mimes:pdf,doc,docx',
                'max:10240',
            ],

            'supporting_documents' => [
                'sometimes',
                'array',
                'max:3',
            ],

            'supporting_documents.*' => [
                'file',
                'mimes:pdf,doc,docx',
                'max:10240',
            ],
        ]);

        $referralData = $this->documentService
            ->uploadReferralDocuments(
                $request->user(),
                $referral,
                $validated['referral_letter'] ?? null,
                $validated['examination_results'] ?? [],
                $validated['supporting_documents'] ?? []
            );

        return response()->json([
            'success' => true,
            'message' => 'Dokumen rujukan berhasil diunggah.',
            'data' => [
                'referral_id' => $referralData->id,
                'referral_code' => $referralData->code,
                'documents' => $referralData->documents
                    ->map(fn ($document) =>
                        $this->referralDocumentPayload($document)
                    )
                    ->values()
                    ->all(),
            ],
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW PATIENT DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function showPatientDocument(
        Request $request,
        int $document
    ): JsonResponse {
        $result = $this->documentService->getPatientDocument(
            $request->user(),
            $document
        );

        return response()->json([
            'success' => true,
            'message' => 'Detail dokumen pasien berhasil diambil.',
            'data' => $this->patientDocumentPayload($result),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW REFERRAL DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function showReferralDocument(
        Request $request,
        int $document
    ): JsonResponse {
        $result = $this->documentService->getReferralDocument(
            $request->user(),
            $document
        );

        return response()->json([
            'success' => true,
            'message' => 'Detail dokumen rujukan berhasil diambil.',
            'data' => $this->referralDocumentPayload($result),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | DOWNLOAD PATIENT DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function downloadPatientDocument(
        Request $request,
        int $document
    ) {
        $result = $this->documentService->getPatientDocument(
            $request->user(),
            $document
        );

        $disk = Storage::disk(self::STORAGE_DISK);

        abort_unless(
            $disk->exists($result->storage_path),
            404,
            'File dokumen tidak ditemukan.'
        );

        return $disk->download(
            $result->storage_path,
            $result->original_name
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DOWNLOAD REFERRAL DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function downloadReferralDocument(
        Request $request,
        int $document
    ) {
        $result = $this->documentService->getReferralDocument(
            $request->user(),
            $document
        );

        $disk = Storage::disk(self::STORAGE_DISK);

        abort_unless(
            $disk->exists($result->storage_path),
            404,
            'File dokumen tidak ditemukan.'
        );

        return $disk->download(
            $result->storage_path,
            $result->original_name
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PREVIEW PATIENT DOCUMENT
    |--------------------------------------------------------------------------
    |
    | Only PDF files are displayed inline.
    | DOC and DOCX must be downloaded.
    |
    */

    public function previewPatientDocument(
        Request $request,
        int $document
    ) {
        $result = $this->documentService->getPatientDocument(
            $request->user(),
            $document
        );

        abort_unless(
            strtolower($result->mime_type ?? '') === 'application/pdf',
            415,
            'Preview hanya tersedia untuk file PDF.'
        );

        return $this->previewPrivatePdf(
            $result->storage_path,
            $result->original_name
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PREVIEW REFERRAL DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function previewReferralDocument(
        Request $request,
        int $document
    ) {
        $result = $this->documentService->getReferralDocument(
            $request->user(),
            $document
        );

        abort_unless(
            strtolower($result->mime_type ?? '') === 'application/pdf',
            415,
            'Preview hanya tersedia untuk file PDF.'
        );

        return $this->previewPrivatePdf(
            $result->storage_path,
            $result->original_name
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PRIVATE PDF PREVIEW
    |--------------------------------------------------------------------------
    */

    private function previewPrivatePdf(
        string $storagePath,
        string $originalName
    ) {
        $disk = Storage::disk(self::STORAGE_DISK);

        abort_unless(
            $disk->exists($storagePath),
            404,
            'File dokumen tidak ditemukan.'
        );

        return response()->file(
            $disk->path($storagePath),
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' =>
                    'inline; filename="' .
                    addcslashes(
                        basename($originalName),
                        '"\\'
                    ) . '"',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
                'Pragma' => 'no-cache',
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFY PATIENT DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function verifyPatientDocument(
        Request $request,
        int $document
    ): JsonResponse {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    PatientDocument::STATUS_VERIFIED,
                    PatientDocument::STATUS_REJECTED,
                ]),
            ],

            'notes' => [
                'nullable',
                'string',
                'max:2000',
                Rule::requiredIf(
                    $request->input('status') ===
                    PatientDocument::STATUS_REJECTED
                ),
            ],
        ]);

        $result = $this->documentService->verifyPatientDocument(
            $request->user(),
            $document,
            $validated['status'],
            $validated['notes'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'Status verifikasi dokumen pasien berhasil diperbarui.',
            'data' => $this->patientDocumentPayload($result),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFY REFERRAL DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function verifyReferralDocument(
        Request $request,
        int $document
    ): JsonResponse {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    ReferralDocument::STATUS_VERIFIED,
                    ReferralDocument::STATUS_REJECTED,
                ]),
            ],

            'notes' => [
                'nullable',
                'string',
                'max:2000',
                Rule::requiredIf(
                    $request->input('status') ===
                    ReferralDocument::STATUS_REJECTED
                ),
            ],
        ]);

        $result = $this->documentService->verifyReferralDocument(
            $request->user(),
            $document,
            $validated['status'],
            $validated['notes'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => 'Status verifikasi dokumen rujukan berhasil diperbarui.',
            'data' => $this->referralDocumentPayload($result),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SAFE PATIENT DOCUMENT RESPONSE
    |--------------------------------------------------------------------------
    */

    private function patientDocumentPayload(
        PatientDocument $document,
        ?int $actorUserId = null
    ): array {
        return [
            'can_delete' => $actorUserId !== null
                && (int) $document->uploaded_by === $actorUserId
                && in_array(
                    $document->verification_status,
                    [
                        PatientDocument::STATUS_PENDING,
                        PatientDocument::STATUS_REJECTED,
                    ],
                    true
                ),
            'id' => $document->id,
            'patient_id' => $document->patient_id,
            'category' => $document->category,
            'original_name' => $document->original_name,
            'mime_type' => $document->mime_type,
            'file_size' => $document->file_size,
            'verification_status' =>
                $document->verification_status,
            'verification_notes' =>
                $document->verification_notes,
            'verified_at' => $document->verified_at,
            'created_at' => $document->created_at,

            'preview_url' =>
                strtolower($document->mime_type ?? '') ===
                'application/pdf'
                    ? route(
                        'api.documents.patient.preview',
                        ['document' => $document->id]
                    )
                    : null,

            'download_url' => route(
                'api.documents.patient.download',
                ['document' => $document->id]
            ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | SAFE REFERRAL DOCUMENT RESPONSE
    |--------------------------------------------------------------------------
    */

    private function referralDocumentPayload(
        ReferralDocument $document
    ): array {
        return [
            'id' => $document->id,
            'referral_id' => $document->referral_id,
            'patient_id' => $document->patient_id,
            'category' => $document->category,
            'original_name' => $document->original_name,
            'mime_type' => $document->mime_type,
            'file_size' => $document->file_size,
            'verification_status' =>
                $document->verification_status,
            'verification_notes' =>
                $document->verification_notes,
            'verified_at' => $document->verified_at,
            'created_at' => $document->created_at,

            'preview_url' =>
                strtolower($document->mime_type ?? '') ===
                'application/pdf'
                    ? route(
                        'api.documents.referral.preview',
                        ['document' => $document->id]
                    )
                    : null,

            'download_url' => route(
                'api.documents.referral.download',
                ['document' => $document->id]
            ),
        ];
    }
}
