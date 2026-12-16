<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Web\WebAuthController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/healthcare/dashboard');

/*
|--------------------------------------------------------------------------
| LOGIN PETUGAS (ADMIN & DOKTER)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [WebAuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.attempt');
});

Route::post('/logout', [WebAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| HEALTHCARE DASHBOARD (WAJIB LOGIN PETUGAS)
|--------------------------------------------------------------------------
*/

Route::prefix('healthcare')
    ->name('healthcare.')
    ->middleware(['auth', 'role:admin,doctor'])
    ->group(function () {

        // Dashboard utama: data aktual dari DashboardService.
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        // Rujukan masuk tetap menggunakan file sendiri.
        Route::view('/referrals/incoming', 'healthcare.referrals.incoming')
            ->name('referrals.incoming');

        // Rujukan keluar tetap menggunakan file sendiri.
        Route::view('/referrals/outgoing', 'healthcare.referrals.outgoing')
            ->name('referrals.outgoing');

        // Empat halaman modul menggunakan satu Blade bersama.
        Route::view('/patients', 'healthcare.modules.index', [
            'module' => 'patients',
        ])->name('patients.index');

        Route::view('/documents', 'healthcare.modules.index', [
            'module' => 'documents',
        ])->name('documents.index');

        Route::view('/services', 'healthcare.modules.index', [
            'module' => 'services',
        ])->name('services.index');

        Route::view('/reports', 'healthcare.modules.index', [
            'module' => 'reports',
        ])->name('reports.index');

    });
