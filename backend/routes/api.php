<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIC AUTHENTICATION ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/login', [
        AuthController::class,
        'login',
    ]);

    Route::post('/patient/activate', [
        AuthController::class,
        'activatePatient',
    ]);
});


/*
|--------------------------------------------------------------------------
| AUTHENTICATED ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | AUTHENTICATION
    |--------------------------------------------------------------------------
    */

    Route::get('/me', [
        AuthController::class,
        'me',
    ]);

    // Backward compatibility with Laravel's original endpoint.
    Route::get('/user', [
        AuthController::class,
        'me',
    ]);

    Route::post('/logout', [
        AuthController::class,
        'logout',
    ]);


    /*
    |--------------------------------------------------------------------------
    | ADMIN AND DOCTOR ROUTES
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin,doctor')->group(function () {

        /*
        |--------------------------------------------------------------------------
        | DASHBOARD
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', [
            DashboardController::class,
            'summary',
        ]);


        /*
        |--------------------------------------------------------------------------
        | PATIENT MANAGEMENT
        |--------------------------------------------------------------------------
        */

        Route::get('/patients', [
            PatientController::class,
            'index',
        ]);

        Route::post('/patients', [
            PatientController::class,
            'store',
        ]);

        Route::get('/patients/{patient}', [
            PatientController::class,
            'show',
        ])->whereNumber('patient');

        Route::put('/patients/{patient}', [
            PatientController::class,
            'update',
        ])->whereNumber('patient');

        Route::patch('/patients/{patient}', [
            PatientController::class,
            'update',
        ])->whereNumber('patient');

        Route::delete('/patients/{patient}', [
            PatientController::class,
            'destroy',
        ])->whereNumber('patient');

        Route::post('/patients/{patient}/activation', [
            AuthController::class,
            'issuePatientActivation',
        ])->whereNumber('patient');


        /*
        |--------------------------------------------------------------------------
        | REFERRAL MANAGEMENT
        |--------------------------------------------------------------------------
        */

        Route::get('/referrals/incoming', [
            ReferralController::class,
            'incoming',
        ]);

        Route::get('/referrals/outgoing', [
            ReferralController::class,
            'outgoing',
        ]);

        Route::post('/referrals', [
            ReferralController::class,
            'store',
        ]);

        Route::get('/referrals/{referral}', [
            ReferralController::class,
            'show',
        ])->whereNumber('referral');

        Route::patch('/referrals/{referral}/review', [
            ReferralController::class,
            'startReview',
        ])->whereNumber('referral');

        Route::patch('/referrals/{referral}/accept', [
            ReferralController::class,
            'accept',
        ])->whereNumber('referral');

        Route::patch('/referrals/{referral}/reject', [
            ReferralController::class,
            'reject',
        ])->whereNumber('referral');

        Route::patch('/referrals/{referral}/schedule', [
            ReferralController::class,
            'schedule',
        ])->whereNumber('referral');

        Route::patch('/referrals/{referral}/complete', [
            ReferralController::class,
            'complete',
        ])->whereNumber('referral');

        Route::patch('/referrals/{referral}/cancel', [
            ReferralController::class,
            'cancel',
        ])->whereNumber('referral');


        /*
        |--------------------------------------------------------------------------
        | REFERRAL DOCUMENT UPLOAD
        |--------------------------------------------------------------------------
        */

        Route::post('/referrals/{referral}/documents', [
            DocumentController::class,
            'storeReferralDocuments',
        ])->whereNumber('referral');


        /*
        |--------------------------------------------------------------------------
        | DOCUMENT VERIFICATION
        |--------------------------------------------------------------------------
        */

        Route::get('/documents', [
            DocumentController::class,
            'index',
        ]);

        Route::patch('/documents/patient/{document}/verify', [
            DocumentController::class,
            'verifyPatientDocument',
        ])->whereNumber('document');

        Route::patch('/documents/referral/{document}/verify', [
            DocumentController::class,
            'verifyReferralDocument',
        ])->whereNumber('document');


        /*
        |--------------------------------------------------------------------------
        | HEALTHCARE SERVICE MANAGEMENT
        |--------------------------------------------------------------------------
        */

        Route::post('/services', [
            ServiceController::class,
            'store',
        ]);

        Route::put('/services/{service}', [
            ServiceController::class,
            'update',
        ])->whereNumber('service');

        Route::patch('/services/{service}', [
            ServiceController::class,
            'update',
        ])->whereNumber('service');

        Route::delete('/services/{service}', [
            ServiceController::class,
            'destroy',
        ])->whereNumber('service');


        /*
        |--------------------------------------------------------------------------
        | SERVICE SCHEDULE MANAGEMENT
        |--------------------------------------------------------------------------
        */

        Route::post('/service-schedules', [
            ServiceController::class,
            'storeSchedule',
        ]);

        Route::put('/service-schedules/{schedule}', [
            ServiceController::class,
            'updateSchedule',
        ])->whereNumber('schedule');

        Route::patch('/service-schedules/{schedule}', [
            ServiceController::class,
            'updateSchedule',
        ])->whereNumber('schedule');


        /*
        |--------------------------------------------------------------------------
        | QUEUE MANAGEMENT
        |--------------------------------------------------------------------------
        */

        Route::get('/service-schedules/{schedule}/queues', [
            QueueController::class,
            'scheduleQueues',
        ])->whereNumber('schedule');

        Route::patch('/queues/{queue}/status', [
            QueueController::class,
            'updateStatus',
        ])->whereNumber('queue');


        /*
        |--------------------------------------------------------------------------
        | OPERATIONAL REPORTS
        |--------------------------------------------------------------------------
        */

        Route::get('/reports/summary', [
            ReportController::class,
            'summary',
        ]);

        Route::get('/reports/referrals', [
            ReportController::class,
            'referrals',
        ]);

        Route::get('/reports/monthly', [
            ReportController::class,
            'monthly',
        ]);

        Route::get('/reports/facility-performance', [
            ReportController::class,
            'facilityPerformance',
        ]);
    });


    /*
    |--------------------------------------------------------------------------
    | PATIENT DOCUMENT UPLOAD
    |--------------------------------------------------------------------------
    |
    | Admin, Doctor, and Patient can access this route.
    | DocumentService checks patient ownership and facility access.
    |
    */

    Route::middleware('role:admin,doctor,patient')->group(function () {

        Route::post('/patients/{patient}/documents', [
            DocumentController::class,
            'storePatientDocument',
        ])->whereNumber('patient');
    });


    /*
    |--------------------------------------------------------------------------
    | SHARED DOCUMENT ACCESS
    |--------------------------------------------------------------------------
    |
    | DocumentService checks ownership and facility access
    | before returning document metadata or file contents.
    |
    */

    Route::middleware('role:admin,doctor,patient')->group(function () {

        // Patient documents

        Route::get('/documents/patient/{document}', [
            DocumentController::class,
            'showPatientDocument',
        ])->whereNumber('document');

        Route::get('/documents/patient/{document}/preview', [
            DocumentController::class,
            'previewPatientDocument',
        ])
            ->whereNumber('document')
            ->name('api.documents.patient.preview');

        Route::get('/documents/patient/{document}/download', [
            DocumentController::class,
            'downloadPatientDocument',
        ])
            ->whereNumber('document')
            ->name('api.documents.patient.download');


        // Referral documents

        Route::get('/documents/referral/{document}', [
            DocumentController::class,
            'showReferralDocument',
        ])->whereNumber('document');

        Route::get('/documents/referral/{document}/preview', [
            DocumentController::class,
            'previewReferralDocument',
        ])
            ->whereNumber('document')
            ->name('api.documents.referral.preview');

        Route::get('/documents/referral/{document}/download', [
            DocumentController::class,
            'downloadReferralDocument',
        ])
            ->whereNumber('document')
            ->name('api.documents.referral.download');
    });


    /*
    |--------------------------------------------------------------------------
    | SHARED HEALTHCARE SERVICES
    |--------------------------------------------------------------------------
    |
    | All authenticated roles can view services and schedules.
    | ServiceService limits patients to active services and
    | schedules with available capacity.
    |
    */

    Route::middleware('role:admin,doctor,patient')->group(function () {

        Route::get('/facilities', [
            ServiceController::class,
            'facilities',
        ]);

        Route::get('/doctors', [
            ServiceController::class,
            'doctors',
        ]);

        Route::get('/services', [
            ServiceController::class,
            'index',
        ]);

        Route::get('/services/{service}', [
            ServiceController::class,
            'show',
        ])->whereNumber('service');

        Route::get('/service-schedules', [
            ServiceController::class,
            'schedules',
        ]);

        Route::get('/service-schedules/{schedule}', [
            ServiceController::class,
            'showSchedule',
        ])->whereNumber('schedule');
    });


    /*
    |--------------------------------------------------------------------------
    | QUEUE BOOKING AND PATIENT QUEUE HISTORY
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin,doctor,patient')->group(function () {

        Route::post('/queues', [
            QueueController::class,
            'store',
        ]);
    });


    /*
    |--------------------------------------------------------------------------
    | PATIENT MOBILE APPLICATION
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:patient')->prefix('patient')->group(function () {

        // Pasien hanya dapat membaca rujukan dan dokumen miliknya sendiri.
        Route::get('/referrals', [
            ReferralController::class,
            'patientIndex',
        ]);

        Route::get('/referrals/{referral}', [
            ReferralController::class,
            'patientShow',
        ])->whereNumber('referral');

        Route::get('/documents', [
            DocumentController::class,
            'myPatientDocuments',
        ]);

        Route::delete('/documents/{document}', [
            DocumentController::class,
            'destroyOwnPatientDocument',
        ])->whereNumber('document');

        // Pasien hanya dapat memperbarui profil miliknya sendiri.
        Route::patch('/profile', [
            PatientController::class,
            'updateOwnProfile',
        ]);

        Route::get('/queues', [
            QueueController::class,
            'myQueues',
        ]);

        Route::get('/queues/booking/{bookingCode}', [
            QueueController::class,
            'showBooking',
        ]);

        Route::patch('/queues/{queue}/cancel', [
            QueueController::class,
            'cancelOwnBooking',
        ])->whereNumber('queue');
    });


    /*
    |--------------------------------------------------------------------------
    | NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin,doctor,patient')
        ->prefix('notifications')
        ->group(function () {

            Route::get('/', [
                NotificationController::class,
                'index',
            ]);

            Route::get('/unread-count', [
                NotificationController::class,
                'unreadCount',
            ]);

            Route::patch('/read-all', [
                NotificationController::class,
                'markAllAsRead',
            ]);

            Route::patch('/{notification}/read', [
                NotificationController::class,
                'markAsRead',
            ])->whereNumber('notification');
        });
});
