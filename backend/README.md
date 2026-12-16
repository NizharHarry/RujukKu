# RujukKu Backend (`backend/`)

Laravel 13 REST API and Healthcare Facility Web Dashboard for the **RujukKu** healthcare referral system.

## Structure

- `app/Http/Controllers/` — API endpoints (`AuthController`, `DashboardController`, `PatientController`, `ReferralController`, `DocumentController`, `ServiceController`, `QueueController`, `ReportController`, `NotificationController`)
- `app/Http/Middleware/` — Role-based access control (`RoleMiddleware`)
- `app/Models/` — Eloquent models (`User`, `Facility`, `HealthcareService`, `ServiceSchedule`, `ServiceQueue`, `Patient`, `PatientDocument`, `Referral`, `ReferralDocument`, `ReferralStatusHistory`, `AppNotification`)
- `app/Repositories/` — Repository interfaces (`Contracts/`) and Eloquent implementations
- `app/Services/` — Business logic services
- `database/migrations/` & `database/seeders/` — Schema migrations and seeders
- `resources/views/healthcare/` — Healthcare web portal Blade views (`layouts/`, `dashboard/`, `referrals/`, `modules/`)
- `routes/api.php` & `routes/web.php` — Sanctum-authenticated API routes and web dashboard routes

## Local Setup

1. Ensure PHP `^8.3` with `mbstring` and `pdo_mysql` is configured (see `../scripts/siapkan_php84_rujukku.ps1` for Laragon PHP 8.4 setup).
2. Configure `.env` from `.env.example`.
3. Install dependencies and run migrations:
   ```powershell
   composer install
   php artisan migrate --seed
   npm install
   npm run build
   ```
4. Start the local server:
   ```powershell
   php artisan serve
   ```
