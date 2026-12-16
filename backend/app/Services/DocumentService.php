<?php

namespace App\Services;

use App\Models\Patient;
use App\Models\PatientDocument;
use App\Models\Referral;
use App\Models\ReferralDocument;
use App\Models\User;
use App\Repositories\Contracts\DocumentRepositoryInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class DocumentService
{
    public function __construct(
        private DocumentRepositoryInterface $documentRepository
    ) {}

    private const STORAGE_DISK = 'local';

    private const MAX_FILE_SIZE = 10240; // KB

    /*
    |--------------------------------------------------------------------------
    | UPLOAD PATIENT DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function uploadPatientDocument(
        User $actor,
        int $patientId,
        UploadedFile $file,
        string $category
    ): PatientDocument {
        $patient = Patient::find($patientId);

        if (!$patient) {
            throw (new ModelNotFoundException())
                ->setModel(Patient::class, [$patientId]);
        }

        $this->authorizePatientDocumentAccess(
            $actor,
            $patient
        );

        $data = Validator::make(
            [
                'file' => $file,
                'category' => $category,
            ],
            [
                'file' => [
                    'required',
                    'file',
                    'mimes:pdf,doc,docx',
                    'max:' . self::MAX_FILE_SIZE,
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
            ]
        )->validate();

        $storedPaths = [];

        try {
            return DB::transaction(function () use (
                $patient,
                $actor,
                $file,
                $data,
                &$storedPaths
            ) {
                $storedFile = $this->storeUploadedFile(
                    $file,
                    "patients/{$patient->id}/documents",
                    $storedPaths
                );

                return PatientDocument::create([
                    'patient_id' => $patient->id,
                    'uploaded_by' => $actor->id,
                    'category' => $data['category'],
                    'original_name' => $file->getClientOriginalName(),
                    'storage_path' => $storedFile,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'verification_status' =>
                        PatientDocument::STATUS_PENDING,
                ]);
            });
        } catch (Throwable $exception) {
            $this->cleanupStoredFiles($storedPaths);

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | UPLOAD REFERRAL DOCUMENTS
    |--------------------------------------------------------------------------
    |
    | Surat rujukan wajib tersedia.
    | Hasil pemeriksaan dapat terdiri dari beberapa file.
    | Dokumen pendukung maksimal tiga file per rujukan.
    |
    | Pada upload pertama, surat rujukan wajib disertakan.
    | Upload berikutnya boleh hanya menambahkan dokumen lain.
    |
    */

    public function uploadReferralDocuments(
        User $actor,
        int $referralId,
        ?UploadedFile $referralLetter = null,
        array $examinationResults = [],
        array $supportingDocuments = []
    ): Referral {
        $referral = Referral::find($referralId);

        if (!$referral) {
            throw (new ModelNotFoundException())
                ->setModel(Referral::class, [$referralId]);
        }

        $this->authorizeReferralUpload(
            $actor,
            $referral
        );

        $payload = [
            'referral_letter' => $referralLetter,
            'examination_results' => $examinationResults,
            'supporting_documents' => $supportingDocuments,
        ];

        $validated = Validator::make(
            $payload,
            [
                'referral_letter' => [
                    'nullable',
                    'file',
                    'mimes:pdf,doc,docx',
                    'max:' . self::MAX_FILE_SIZE,
                ],

                'examination_results' => [
                    'sometimes',
                    'array',
                ],

                'examination_results.*' => [
                    'file',
                    'mimes:pdf,doc,docx',
                    'max:' . self::MAX_FILE_SIZE,
                ],

                'supporting_documents' => [
                    'sometimes',
                    'array',
                    'max:3',
                ],

                'supporting_documents.*' => [
                    'file',
                    'mimes:pdf,doc,docx',
                    'max:' . self::MAX_FILE_SIZE,
                ],
            ]
        )->validate();

        if (
            !$referralLetter
            && empty($examinationResults)
            && empty($supportingDocuments)
        ) {
            throw ValidationException::withMessages([
                'documents' =>
                    'Pilih minimal satu dokumen untuk diunggah.',
            ]);
        }

        $storedPaths = [];

        try {
            return DB::transaction(function () use (
                $actor,
                $referralId,
                $referralLetter,
                $validated,
                &$storedPaths
            ) {
                /*
                 * Lock the referral to prevent concurrent
                 * supporting-document uploads exceeding the limit.
                 */

                $referral = Referral::query()
                    ->lockForUpdate()
                    ->findOrFail($referralId);

                $this->authorizeReferralUpload(
                    $actor,
                    $referral
                );

                /*
                 * A referral must have exactly one referral letter.
                 */

                $hasReferralLetter = ReferralDocument::query()
                    ->where('referral_id', $referral->id)
                    ->where(
                        'category',
                        ReferralDocument::CATEGORY_REFERRAL_LETTER
                    )
                    ->exists();

                if (
                    $hasReferralLetter
                    && $referralLetter !== null
                ) {
                    throw ValidationException::withMessages([
                        'referral_letter' =>
                            'Surat rujukan sudah tersedia. Dokumen surat rujukan tidak dapat diunggah dua kali.',
                    ]);
                }

                if (
                    !$hasReferralLetter
                    && $referralLetter === null
                ) {
                    throw ValidationException::withMessages([
                        'referral_letter' =>
                            'Surat rujukan wajib diunggah.',
                    ]);
                }

                /*
                 * Count existing supporting documents.
                 */

                $existingSupportingCount =
                    ReferralDocument::query()
                        ->where('referral_id', $referral->id)
                        ->where(
                            'category',
                            ReferralDocument::CATEGORY_SUPPORTING
                        )
                        ->count();

                $newSupportingCount = count(
                    $validated['supporting_documents'] ?? []
                );

                if (
                    $existingSupportingCount
                    + $newSupportingCount > 3
                ) {
                    throw ValidationException::withMessages([
                        'supporting_documents' =>
                            'Maksimal tiga dokumen pendukung untuk setiap rujukan.',
                    ]);
                }

                /*
                 * Save referral letter.
                 */

                if ($referralLetter !== null) {
                    $this->createReferralDocument(
                        $referral,
                        $actor,
                        $referralLetter,
                        ReferralDocument::CATEGORY_REFERRAL_LETTER,
                        $storedPaths
                    );
                }

                /*
                 * Save examination results.
                 */

                foreach (
                    $validated['examination_results'] ?? []
                    as $file
                ) {
                    $this->createReferralDocument(
                        $referral,
                        $actor,
                        $file,
                        ReferralDocument::CATEGORY_EXAMINATION_RESULT,
                        $storedPaths
                    );
                }

                /*
                 * Save supporting documents.
                 */

                foreach (
                    $validated['supporting_documents'] ?? []
                    as $file
                ) {
                    $this->createReferralDocument(
                        $referral,
                        $actor,
                        $file,
                        ReferralDocument::CATEGORY_SUPPORTING,
                        $storedPaths
                    );
                }

                return $referral->refresh()->load([
                    'patient',
                    'documents',
                    'referringFacility',
                    'destinationFacility',
                ]);
            });
        } catch (Throwable $exception) {
            $this->cleanupStoredFiles($storedPaths);

            throw $exception;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE REFERRAL DOCUMENT
    |--------------------------------------------------------------------------
    */

    private function createReferralDocument(
        Referral $referral,
        User $actor,
        UploadedFile $file,
        string $category,
        array &$storedPaths
    ): ReferralDocument {
        $storedFile = $this->storeUploadedFile(
            $file,
            "referrals/{$referral->id}/documents",
            $storedPaths
        );

        return ReferralDocument::create([
            'referral_id' => $referral->id,
            'patient_id' => $referral->patient_id,
            'uploaded_by' => $actor->id,
            'category' => $category,
            'original_name' => $file->getClientOriginalName(),
            'storage_path' => $storedFile,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'verification_status' =>
                ReferralDocument::STATUS_PENDING,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | GET OWN PATIENT DOCUMENTS
    |--------------------------------------------------------------------------
    */

    public function getOwnPatientDocuments(
        User $actor,
        array $filters = [],
        int $perPage = 20
    ): LengthAwarePaginator {
        if (!$actor->isPatient()) {
            throw new AuthorizationException(
                'Daftar dokumen pribadi hanya dapat diakses oleh pasien.'
            );
        }

        $patient = Patient::query()
            ->where('user_id', $actor->id)
            ->where('status', 'active')
            ->first();

        if (!$patient) {
            throw new AuthorizationException(
                'Profil pasien aktif tidak ditemukan atau belum terhubung.'
            );
        }

        return $this->documentRepository->paginateForPatient(
            (int) $patient->id,
            $filters,
            $perPage
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE OWN PATIENT DOCUMENT
    |--------------------------------------------------------------------------
    |
    | A patient may remove only a document uploaded by their own account
    | while its verification is still pending or has been rejected.
    | Verified documents are preserved as part of the clinical record.
    |
    */

    public function deleteOwnPatientDocument(
        User $actor,
        int $documentId
    ): void {
        if (!$actor->isPatient()) {
            throw new AuthorizationException(
                'Penghapusan dokumen pribadi hanya dapat dilakukan oleh pasien.'
            );
        }

        $patient = Patient::query()
            ->where('user_id', $actor->id)
            ->where('status', 'active')
            ->first();

        if (!$patient) {
            throw new AuthorizationException(
                'Profil pasien aktif tidak ditemukan atau belum terhubung.'
            );
        }

        $document = $this->documentRepository->findForPatient(
            $documentId,
            (int) $patient->id
        );

        if (!$document) {
            throw (new ModelNotFoundException())
                ->setModel(PatientDocument::class, [$documentId]);
        }

        if ((int) $document->uploaded_by !== (int) $actor->id) {
            throw new AuthorizationException(
                'Anda hanya dapat menghapus dokumen yang diunggah oleh akun Anda.'
            );
        }

        if (!in_array(
            $document->verification_status,
            [PatientDocument::STATUS_PENDING, PatientDocument::STATUS_REJECTED],
            true
        )) {
            throw new AuthorizationException(
                'Dokumen yang sudah terverifikasi tidak dapat dihapus. Hubungi petugas fasilitas kesehatan.'
            );
        }

        $storagePath = (string) $document->storage_path;

        DB::transaction(function () use ($document): void {
            if (!$this->documentRepository->deletePatientDocument($document)) {
                throw new RuntimeException(
                    'Data dokumen gagal dihapus dari database.'
                );
            }
        });

        // Hapus file privat setelah record database berhasil dihapus.
        // Kegagalan penghapusan file dicatat agar dapat dibersihkan kemudian.
        if ($storagePath !== '') {
            try {
                Storage::disk(self::STORAGE_DISK)->delete($storagePath);
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GET PATIENT DOCUMENT
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | LIST DOCUMENTS FOR STAFF (DASHBOARD)
    |--------------------------------------------------------------------------
    |
    | Admin melihat seluruh dokumen; dokter hanya dokumen pasien dan
    | rujukan yang terkait dengan fasilitasnya.
    |
    */

    public function getStaffDocuments(
        User $actor,
        array $filters = [],
        int $perPage = 50
    ): array {
        abort_unless(
            $actor->isStaff(),
            403,
            'Hanya petugas yang dapat melihat daftar dokumen.'
        );

        $facilityId = $actor->isAdmin()
            ? null
            : (int) $actor->facility_id;

        return [
            'patient_documents' => $this->documentRepository
                ->paginatePatientDocuments($facilityId, $filters, $perPage),
            'referral_documents' => $this->documentRepository
                ->paginateReferralDocuments($facilityId, $filters, $perPage),
        ];
    }

    public function getPatientDocument(
        User $actor,
        int $documentId
    ): PatientDocument {
        $document = PatientDocument::query()
            ->with('patient')
            ->find($documentId);

        if (!$document) {
            throw (new ModelNotFoundException())
                ->setModel(PatientDocument::class, [$documentId]);
        }

        $this->authorizePatientDocumentAccess(
            $actor,
            $document->patient
        );

        return $document;
    }

    /*
    |--------------------------------------------------------------------------
    | GET REFERRAL DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function getReferralDocument(
        User $actor,
        int $documentId
    ): ReferralDocument {
        $document = ReferralDocument::query()
            ->with([
                'patient',
                'referral',
            ])
            ->find($documentId);

        if (!$document) {
            throw (new ModelNotFoundException())
                ->setModel(ReferralDocument::class, [$documentId]);
        }

        $this->authorizeReferralDocumentAccess(
            $actor,
            $document->referral
        );

        return $document;
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFY PATIENT DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function verifyPatientDocument(
        User $actor,
        int $documentId,
        string $status,
        ?string $notes = null
    ): PatientDocument {
        $validated = Validator::make(
            [
                'status' => $status,
                'notes' => $notes,
            ],
            [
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
                        $status === PatientDocument::STATUS_REJECTED
                    ),
                ],
            ]
        )->validate();

        return DB::transaction(function () use (
            $actor,
            $documentId,
            $validated
        ) {
            $document = PatientDocument::query()
                ->with('patient')
                ->lockForUpdate()
                ->find($documentId);

            if (!$document) {
                throw (new ModelNotFoundException())
                    ->setModel(PatientDocument::class, [$documentId]);
            }

            $this->authorizeStaffPatientAccess(
                $actor,
                $document->patient
            );

            if (!$document->isPending()) {
                throw ValidationException::withMessages([
                    'verification_status' =>
                        'Dokumen ini sudah pernah diproses.',
                ]);
            }

            $document->update([
                'verification_status' => $validated['status'],
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'verification_notes' => $validated['notes'] ?? null,
            ]);

            return $document->refresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFY REFERRAL DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function verifyReferralDocument(
        User $actor,
        int $documentId,
        string $status,
        ?string $notes = null
    ): ReferralDocument {
        $validated = Validator::make(
            [
                'status' => $status,
                'notes' => $notes,
            ],
            [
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
                        $status === ReferralDocument::STATUS_REJECTED
                    ),
                ],
            ]
        )->validate();

        return DB::transaction(function () use (
            $actor,
            $documentId,
            $validated
        ) {
            $document = ReferralDocument::query()
                ->with('referral')
                ->lockForUpdate()
                ->find($documentId);

            if (!$document) {
                throw (new ModelNotFoundException())
                    ->setModel(ReferralDocument::class, [$documentId]);
            }

            $this->authorizeReferralVerification(
                $actor,
                $document->referral
            );

            if (!$document->isPending()) {
                throw ValidationException::withMessages([
                    'verification_status' =>
                        'Dokumen ini sudah pernah diproses.',
                ]);
            }

            $document->update([
                'verification_status' => $validated['status'],
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'verification_notes' => $validated['notes'] ?? null,
            ]);

            return $document->refresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | STORE UPLOADED FILE
    |--------------------------------------------------------------------------
    */

    private function storeUploadedFile(
        UploadedFile $file,
        string $directory,
        array &$storedPaths
    ): string {
        $path = $file->store(
            $directory,
            self::STORAGE_DISK
        );

        if (!is_string($path) || $path === '') {
            throw new RuntimeException(
                'Gagal menyimpan file ke penyimpanan privat.'
            );
        }

        $storedPaths[] = $path;

        return $path;
    }

    /*
    |--------------------------------------------------------------------------
    | CLEANUP FILES AFTER DATABASE FAILURE
    |--------------------------------------------------------------------------
    */

    private function cleanupStoredFiles(array $paths): void
    {
        if (empty($paths)) {
            return;
        }

        try {
            Storage::disk(self::STORAGE_DISK)->delete($paths);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHORIZE PATIENT DOCUMENT ACCESS
    |--------------------------------------------------------------------------
    */

    private function authorizePatientDocumentAccess(
        User $actor,
        Patient $patient
    ): void {
        if ($actor->isAdmin()) {
            return;
        }

        if (
            $actor->isDoctor()
            && $actor->facility_id !== null
            && (int) $actor->facility_id === (int) $patient->facility_id
        ) {
            return;
        }

        if (
            $actor->isPatient()
            && (int) $actor->id === (int) $patient->user_id
        ) {
            return;
        }

        throw new AuthorizationException(
            'Anda tidak memiliki akses ke dokumen pasien ini.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | STAFF ACCESS TO PATIENT DOCUMENTS
    |--------------------------------------------------------------------------
    */

    private function authorizeStaffPatientAccess(
        User $actor,
        Patient $patient
    ): void {
        if ($actor->isAdmin()) {
            return;
        }

        if (
            $actor->isDoctor()
            && $actor->facility_id !== null
            && (int) $actor->facility_id === (int) $patient->facility_id
        ) {
            return;
        }

        throw new AuthorizationException(
            'Anda tidak memiliki izin untuk memverifikasi dokumen pasien ini.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHORIZE REFERRAL UPLOAD
    |--------------------------------------------------------------------------
    */

    private function authorizeReferralUpload(
        User $actor,
        Referral $referral
    ): void {
        if ($actor->isAdmin()) {
            return;
        }

        if (
            $actor->isDoctor()
            && $actor->facility_id !== null
            && (int) $actor->facility_id ===
                (int) $referral->referring_facility_id
        ) {
            return;
        }

        throw new AuthorizationException(
            'Hanya Admin atau Dokter fasilitas asal yang dapat mengunggah dokumen rujukan.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHORIZE REFERRAL DOCUMENT ACCESS
    |--------------------------------------------------------------------------
    */

    private function authorizeReferralDocumentAccess(
        User $actor,
        Referral $referral
    ): void {
        if ($actor->isAdmin()) {
            return;
        }

        if (
            $actor->isDoctor()
            && $actor->facility_id !== null
            && in_array(
                (int) $actor->facility_id,
                [
                    (int) $referral->referring_facility_id,
                    (int) $referral->destination_facility_id,
                ],
                true
            )
        ) {
            return;
        }

        $patient = $referral->patient;

        if (
            $actor->isPatient()
            && $patient
            && (int) $patient->user_id === (int) $actor->id
        ) {
            return;
        }

        throw new AuthorizationException(
            'Anda tidak memiliki akses ke dokumen rujukan ini.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHORIZE REFERRAL DOCUMENT VERIFICATION
    |--------------------------------------------------------------------------
    */

    private function authorizeReferralVerification(
        User $actor,
        Referral $referral
    ): void {
        if ($actor->isAdmin()) {
            return;
        }

        if (
            $actor->isDoctor()
            && $actor->facility_id !== null
            && (int) $actor->facility_id ===
                (int) $referral->destination_facility_id
        ) {
            return;
        }

        throw new AuthorizationException(
            'Hanya Admin atau Dokter fasilitas tujuan yang dapat memverifikasi dokumen rujukan.'
        );
    }
}
