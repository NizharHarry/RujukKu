# RujukKu Mobile (`mobile/`)

Flutter client application for **RujukKu** patients (Android, iOS, and Web).

## Structure

- `lib/config/` — API endpoint & timeout configuration (`api_config.dart`)
- `lib/data/` — Local facility directory catalog & filter metadata (`surabaya_facilities_catalog.dart`)
- `lib/screens/` — Application screens (`splash/`, `auth/`, `dashboard/`, `faskes/`)
  - `lib/screens/dashboard/tabs/` — Modular dashboard tab views (`home_tab.dart`, `faskes_tab.dart`, `referrals_tab.dart`, `documents_tab.dart`, `account_tab.dart`, `notifications_view.dart`)
- `lib/services/` — HTTP API & OpenStreetMap services (`auth_service.dart`, `patient_portal_service.dart`, `notification_service.dart`, `osm_facility_service.dart`)
- `lib/theme/` — Application color palette (`app_colors.dart`)
- `lib/utils/` — Formatters and facility filtering helpers (`portal_formatters.dart`, `facility_filter_helper.dart`)
- `lib/widgets/` — Reusable UI widgets (`auth/`, `background/`, `common/`, `dashboard/`)
- `assets/images/` — Static image & SVG assets
- `test/` — Flutter widget tests

## Local Setup

1. Install dependencies:
   ```powershell
   flutter pub get
   ```
2. Run on Android Emulator (defaults to `http://10.0.2.2:8000/api`) or pass custom API URL:
   ```powershell
   flutter run --dart-define=RUJUKKU_API_BASE_URL=http://127.0.0.1:8000/api
   ```
3. Run static analysis & tests:
   ```powershell
   flutter analyze
   flutter test
   ```
