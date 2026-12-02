# Eye Clinic System

A full-stack clinic management application for a single-doctor eye clinic. Built with Next.js (frontend) and Laravel (backend API), supporting patient records, appointments, queue management, medical encounters, and a public booking flow with OTP verification.

## Project Overview

Eye Clinic System is a monorepo-style full-stack application with two parts:

- **Frontend** (`/`): Next.js 15, React 19, TypeScript, Tailwind CSS 4 — staff dashboard, public booking flow, queue display screen, and i18n (English/Arabic, RTL).
- **Backend API** (`api/`): Laravel 13, PHP 8.3+, SQLite (default), Laravel Sanctum token authentication — REST API at `/api/v1`, role-based access control, feature flags, audit logging with PII redaction, and rate-limited public endpoints.

## Project Goals

- Manage patient records with medical record numbers (MRN) and search.
- Schedule and track appointments with conflict prevention.
- Run a waiting-room queue (check-in, call, start consultation, complete, skip).
- Record clinical encounters (doctor-only): complaints, diagnosis, eye examination, prescriptions.
- Allow public patients to request appointments online with phone/email OTP verification.
- Display the current queue on a public read-only screen.
- Configure platform branding, schedules, closures, and content (draft/publish workflow).
- Audit all sensitive actions with redacted logs.

## Key Features

| Area | Feature |
|------|---------|
| Authentication | Staff login with Sanctum tokens; doctor and receptionist roles |
| Patients | Create, list, search, edit, soft-delete patients; MRN auto-generation |
| Appointments | Book, view, check-in, cancel, availability slots, conflict prevention |
| Queue | Check-in walk-ins, call next, start/complete/skip entries, per-day queue numbers |
| Encounters | Doctor-only: chief complaint, diagnosis, assessment, plan, eye exam, prescriptions |
| Queue Display | Public read-only screen showing now-serving and next waiting numbers |
| Public Booking | Service/date/slot/details → OTP verification → confirmed pending appointment |
| Settings | Clinic schedules, closures, audit logs (doctor-only) |
| Platform Config | Settings groups, content draft/publish, feature flags, localization |
| i18n | English and Arabic, RTL layout, locale persisted in cookie |
| Security | Rate limiting, feature gates, PII redaction in audit logs, CSP headers |

## Screenshots

No screenshots are included in the repository (`public/` is empty).

## Technology Stack

**Frontend**

| Layer | Technology | Version |
|-------|-----------|---------|
| Framework | Next.js | 15.3.2 |
| UI Library | React | 19.1.0 |
| Styling | Tailwind CSS | 4.1.7 |
| Language | TypeScript | 5.8.3 |
| Icons | lucide-react | 0.511.0 |
| Date utils | date-fns | 4.1.0 |
| E2E Testing | Playwright | 1.65.1 |
| Linting | ESLint (next/core-web-vitals) | 9.27.0 |

**Backend**

| Layer | Technology | Version |
|-------|-----------|---------|
| Framework | Laravel | 13.17 |
| Language | PHP | 8.3+ |
| API Auth | Laravel Sanctum | 4.0 |
| Database | SQLite (default), MySQL supported | — |
| Testing | PHPUnit | 12.5.12 |
| Code Style | Laravel Pint | 1.27 |

**Infrastructure**

- Web server: `php artisan serve` (dev), any PHP-capable server (production)
- Cache: file (default), array in tests
- Queue: sync
- Broadcast: log
- Mail: log (dev)

## System Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                      Next.js Frontend (port 3000)            │
│  src/app/          — App Router pages (staff, booking, etc.) │
│  src/features/     — Feature modules (booking, staff)        │
│  src/components/   — Shared UI components, guards             │
│  src/lib/          — API client, auth, i18n, platform config │
└─────────────────────────────────────────────────────────────┘
                            │ HTTPS/fetch (REST)
                            ▼
┌─────────────────────────────────────────────────────────────┐
│                    Laravel API (port 8000)                  │
│  routes/api.php       — v1 route definitions                 │
│  app/Http/Controllers/Api/V1/ — API controllers              │
│  app/Models/          — Eloquent models                      │
│  app/Services/        — Business logic (OTP, audit, config)  │
│  app/Support/         — Feature flags, config cache, errors  │
│  app/Http/Middleware/ — Feature flag and role guards         │
│  database/migrations/ — Schema (19 tables)                   │
└─────────────────────────────────────────────────────────────┘
                            │
                            ▼
                    SQLite / MySQL Database
```

### Authentication Flow

1. Staff logs in via `POST /api/v1/auth/login` → receives a Sanctum plain-text token.
2. Token stored in `localStorage` (frontend) and sent as `Authorization: Bearer <token>`.
3. `GET /api/v1/auth/me` returns the authenticated user with roles.
4. Role-based middleware (`role:doctor`, `role:receptionist`) guards staff routes.
5. `POST /api/v1/auth/logout` revokes the current token.

### Authorization Model

- **doctor**: full access to patients, appointments, queue, encounters, settings, audit logs.
- **receptionist**: patients, appointments, queue, dashboard — no encounters or settings.
- Public (unauthenticated): platform config, availability, booking OTP request/verify, public appointment creation (gated by `public_booking` feature flag).

## Project Structure

```
eye-clinic-system/
├── README.md
├── INSTALLATION.md
├── package.json              # Root workspace scripts
├── next.config.mjs           # Next.js config + security headers
├── tailwind.config.ts
├── postcss.config.mjs
├── tsconfig.json
├── .env.example              # Frontend env template
├── .env.local                # Frontend local env
├── playwright.config.ts      # E2E test config (references ./e2e, not present)
├── src/
│   ├── app/
│   │   ├── layout.tsx        # Root layout, locale, theme, auth providers
│   │   ├── page.tsx          # Home (public landing)
│   │   ├── login/            # Redirects to /staff/login
│   │   ├── book/             # Redirects to /booking
│   │   ├── dashboard/        # Redirects to /staff/dashboard
│   │   ├── appointments/     # Redirects to /staff/appointments
│   │   ├── queue/            # Redirects to /staff/queue
│   │   ├── patients/         # Redirects to /staff/patients
│   │   ├── encounters/       # Redirects to /staff/encounters
│   │   ├── settings/         # Redirects to /staff/settings
│   │   ├── display/          # Public queue display screen
│   │   ├── booking/          # Public booking flow (stepper, OTP, success)
│   │   │   ├── layout.tsx    # BookingShell wrapper
│   │   │   ├── page.tsx      # BookingStepper entry
│   │   │   ├── status/, success/, verify/
│   │   └── staff/
│   │       ├── layout.tsx    # StaffGuard wrapper
│   │       ├── page.tsx      # Redirect to dashboard
│   │       ├── login/page.tsx
│   │       ├── dashboard/page.tsx
│   │       ├── appointments/page.tsx
│   │       ├── patients/page.tsx
│   │       ├── queue/page.tsx
│   │       ├── encounters/page.tsx
│   │       ├── settings/page.tsx
│   │       └── profile/page.tsx
│   ├── components/
│   │   ├── AppShell.tsx      # Delegates to StaffShell
│   │   ├── LanguageSwitcher.tsx
│   │   ├── PlatformThemeProvider.tsx
│   │   └── guards/StaffGuard.tsx
│   ├── features/
│   │   ├── booking/          # BookingShell, BookingStepper, DetailsForm, OtpStep, SlotPicker, Success, draft
│   │   └── staff/            # Dashboard, Appointments, Patients, Encounters, Queue, Settings, StaffShell, labels
│   └── lib/
│       ├── api.ts            # Fetch client, token helpers (localStorage)
│       ├── auth.tsx          # AuthProvider (login/logout/me, hasRole)
│       ├── platform.ts       # Platform config fetch with caching
│       └── i18n/             # LocaleProvider, en/ar dictionaries, types
├── api/
│   ├── composer.json         # PHP dependencies
│   ├── artisan
│   ├── phpunit.xml
│   ├── .env.example          # Backend env template
│   ├── .env                  # Backend local env
│   ├── app/
│   │   ├── Http/Controllers/Api/V1/
│   │   │   ├── AuthController.php
│   │   │   ├── AppointmentController.php
│   │   │   ├── PatientController.php
│   │   │   ├── QueueController.php
│   │   │   ├── EncounterController.php
│   │   │   ├── PublicController.php
│   │   │   ├── PublicConfigController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── SettingsController.php
│   │   │   └── PrescriptionController.php (stub)
│   │   ├── Http/Middleware/EnsureFeature.php, EnsureRole.php
│   │   ├── Models/           # 16 Eloquent models
│   │   ├── Services/         # AuditService, BookingTokenService, PlatformContentService, PlatformSettingsService, Otp/*
│   │   ├── Support/          # FeatureFlags, PlatformConfigCache, ApiErrorMessages
│   │   └── Providers/AppServiceProvider.php
│   ├── database/
│   │   ├── migrations/       # 19 migration files
│   │   ├── seeders/          # 13 seeder files (DatabaseSeeder, RoleSeeder, PlatformSeeder, etc.)
│   │   └── database.sqlite
│   ├── routes/
│   │   ├── api.php           # v1 API routes
│   │   ├── web.php
│   │   └── console.php
│   ├── config/               # Laravel config (auth, sanctum, cors, database, etc.)
│   └── tests/
│       ├── Feature/          # 15 feature tests
│       └── Unit/             # 1 unit test
```

## Requirements & Prerequisites

| Requirement | Version |
|-------------|---------|
| Node.js | 20+ (recommended 22) |
| npm | Bundled with Node |
| PHP | 8.3+ |
| Composer | Latest |
| SQLite | PHP SQLite extension enabled |
| Git | Latest |

Optional for production: MySQL, a web server (Nginx/Apache), a real OTP delivery provider (see `OtpDeliveryProvider` interface).

## Installation Guide

### 1. Clone the repository

```bash
git clone <repository-url>
cd eye-clinic-system
```

### 2. Install frontend dependencies

```bash
npm install
```

### 3. Install backend dependencies

```bash
cd api
composer install
cd ..
```

### 4. Configure environment variables

**Frontend** — copy `.env.example` to `.env.local`:

```bash
cp .env.example .env.local
```

Edit `.env.local` as needed:

```
NEXT_PUBLIC_API_URL=http://127.0.0.1:8000/api/v1
NEXT_PUBLIC_APP_NAME="Eye Clinic"
```

**Backend** — the `api/.env` file already exists with SQLite defaults. Review `api/.env.example` for MySQL or other production settings. The app key must be generated:

```bash
cd api
php artisan key:generate
```

### 5. Database setup

Create the SQLite database file and run migrations:

```bash
cd api
touch database/database.sqlite
php artisan migrate --force
```

### 6. Seed the database

Seed roles, users, schedules, platform settings, and content:

```bash
cd api
php artisan db:seed --class=DatabaseSeeder
php artisan db:seed --class=PlatformSeeder
```

### 7. Verify installation

```bash
# Frontend lint
npm run lint

# Backend tests
cd api && php artisan test
```

## Environment Configuration

### Frontend (`.env.local`)

| Variable | Description | Default |
|----------|-------------|---------|
| `NEXT_PUBLIC_API_URL` | Base URL of the Laravel API | `http://127.0.0.1:8000/api/v1` |
| `NEXT_PUBLIC_APP_NAME` | Application display name | `Eye Clinic` |

### Backend (`api/.env`)

Key variables (see `api/.env.example` for full list):

| Variable | Description | Default |
|----------|-------------|---------|
| `APP_NAME` | Application name | `Eye Clinic` |
| `APP_ENV` | Environment (`local`, `production`, `testing`) | `local` |
| `APP_KEY` | Application encryption key (generate with `artisan key:generate`) | — |
| `APP_DEBUG` | Debug mode | `true` |
| `APP_URL` | Application URL | `http://127.0.0.1:8000` |
| `FRONTEND_URL` | Frontend URL for CORS/Sanctum | `http://localhost:3000` |
| `DB_CONNECTION` | Database connection | `sqlite` |
| `DB_DATABASE` | SQLite database path | `database/database.sqlite` |
| `BCRYPT_ROUNDS` | Password hashing cost | `12` |
| `SESSION_DRIVER` | Session driver | `file` |
| `QUEUE_CONNECTION` | Queue driver | `sync` |
| `CACHE_STORE` | Cache driver | `file` |
| `MAIL_MAILER` | Mail driver | `log` |
| `SANCTUM_STATEFUL_DOMAINS` | Stateful domains for Sanctum | `localhost:3000` |

## Database Setup & Migrations

Migration files are in `api/database/migrations/`. Run:

```bash
cd api
php artisan migrate
```

To reset and re-seed:

```bash
cd api
php artisan migrate:fresh --seed
```

### Database Tables

| Table | Purpose |
|-------|---------|
| `users` | Staff accounts (doctors, receptionists) |
| `roles` | Role definitions (doctor, receptionist) |
| `role_user` | Pivot table for many-to-many user/roles |
| `patients` | Patient records with MRN |
| `appointments` | Scheduled appointments |
| `queue_entries` | Waiting-room queue entries |
| `encounters` | Clinical encounters (doctor-only) |
| `eye_examinations` | Eye exam findings linked to encounters |
| `prescriptions` | Prescriptions linked to encounters |
| `clinic_schedules` | Weekly clinic opening hours/slots |
| `clinic_closures` | Clinic closure dates |
| `audit_logs` | Audit trail with redacted sensitive fields |
| `notification_logs` | Notification send log |
| `feature_flags` | Feature toggle flags |
| `platform_settings` | Platform configuration key/value |
| `platform_contents` | Localized content (draft/publish) |
| `booking_verifications` | OTP verification records |
| `personal_access_tokens` | Sanctum API tokens |
| `cache`, `jobs` | Laravel framework tables |

## Running the Project

### Development (both frontend and API together)

From the project root:

```bash
npm run dev
```

This runs `concurrently` with two processes:

- `npm run dev:frontend` — Next.js on `http://127.0.0.1:3000`
- `npm run dev:api` — `php artisan serve` on `http://127.0.0.1:8000`

### Frontend only

```bash
npm run dev:frontend
```

### API only

```bash
npm run dev:api
# or from api/ directory:
php artisan serve --host=127.0.0.1 --port=8000
```

### Production build

```bash
npm run build
npm start
```

## Development Commands

| Command | Description |
|---------|-------------|
| `npm run dev` | Start frontend + API concurrently |
| `npm run dev:frontend` | Start Next.js dev server |
| `npm run dev:api` | Start Laravel API (`php artisan serve`) |
| `npm run dev:reverb` | Start Laravel Reverb server |
| `npm run build` | Build Next.js for production |
| `npm run start` | Start Next.js production server |
| `npm run lint` | Run ESLint |
| `npm run test:api` | Run PHPUnit tests (`cd api && php artisan test`) |
| `npm run test:e2e` | Run Playwright E2E tests |
| `npm run test:e2e:ui` | Run Playwright with UI mode |

Backend Artisan commands (run from `api/`):

```bash
php artisan migrate              # Run migrations
php artisan migrate:fresh --seed # Reset DB and seed
php artisan db:seed              # Run seeders
php artisan key:generate         # Generate APP_KEY
php artisan route:list           # List all API routes
php artisan test                 # Run PHPUnit test suite
```

## API Documentation

All API endpoints are versioned under `/api/v1`.

### Public Endpoints (no authentication)

| Method | Endpoint | Description | Middleware |
|--------|----------|-------------|------------|
| `POST` | `/api/v1/auth/login` | Staff login (returns Sanctum token) | `throttle:10,1,login` |
| `GET` | `/api/v1/appointments/availability` | Get available time slots for a date | `feature:public_booking`, `throttle:60,1` |
| `POST` | `/api/v1/appointments/public` | Create a public appointment (requires booking token) | `feature:public_booking`, `throttle:20,1` |
| `POST` | `/api/v1/public/booking/request-otp` | Request OTP for booking identity verification | `feature:public_booking`, `throttle:5,1` |
| `POST` | `/api/v1/public/booking/verify-otp` | Verify OTP and issue booking token | `feature:public_booking`, `throttle:10,1` |
| `GET` | `/api/v1/public/platform` | Get public platform configuration | `throttle:60,1` |

### Authenticated Endpoints (`auth:sanctum`)

**Staff (doctor + receptionist):**

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/v1/auth/me` | Get authenticated user |
| `POST` | `/api/v1/auth/logout` | Revoke current token |
| `GET` | `/api/v1/dashboard/summary` | Dashboard statistics |
| `GET` | `/api/v1/patients` | List patients (search, paginate) |
| `POST` | `/api/v1/patients` | Create patient |
| `GET` | `/api/v1/patients/{id}` | Get patient detail |
| `PUT` | `/api/v1/patients/{id}` | Update patient |
| `DELETE` | `/api/v1/patients/{id}` | Soft-delete patient |
| `GET` | `/api/v1/appointments` | List appointments |
| `POST` | `/api/v1/appointments` | Create appointment |
| `GET` | `/api/v1/appointments/{id}` | Get appointment |
| `PUT` | `/api/v1/appointments/{id}` | Update appointment |
| `POST` | `/api/v1/appointments/{id}/cancel` | Cancel appointment |
| `POST` | `/api/v1/appointments/{id}/check-in` | Check in patient |
| `GET` | `/api/v1/queue` | List queue entries for today |
| `POST` | `/api/v1/queue/check-in` | Check in patient to queue |
| `POST` | `/api/v1/queue/call-next` | Call next waiting patient |
| `POST` | `/api/v1/queue/{id}/start` | Start consultation |
| `POST` | `/api/v1/queue/{id}/complete` | Complete queue entry |
| `POST` | `/api/v1/queue/{id}/skip` | Skip queue entry |

**Doctor only:**

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/v1/encounters` | List encounters |
| `POST` | `/api/v1/encounters` | Create encounter |
| `GET` | `/api/v1/encounters/{id}` | Get encounter |
| `PUT` | `/api/v1/encounters/{id}` | Update encounter |
| `GET` | `/api/v1/settings/schedules` | Get clinic schedules |
| `PUT` | `/api/v1/settings/schedules` | Upsert clinic schedules |
| `GET` | `/api/v1/settings/closures` | Get clinic closures |
| `POST` | `/api/v1/settings/closures` | Create closure |
| `DELETE` | `/api/v1/settings/closures/{id}` | Delete closure |
| `GET` | `/api/v1/settings/audit-logs` | List audit logs |

### API Response Format

Validation errors use a stable envelope:

```json
{
  "error_code": "validation_error",
  "message": "The given data was invalid.",
  "errors": { "email": ["..."], "password": ["..."] }
}
```

404 responses:

```json
{ "error_code": "not_found" }
```

Feature-disabled responses:

```json
{ "error_code": "feature_disabled", "message": "Feature is disabled." }
```

## Authentication & Authorization

### Staff Authentication

- Login: `POST /api/v1/auth/login` with `email` and `password`.
- Returns a Sanctum plain-text token and user payload (`id`, `name`, `email`, `phone`, `roles`).
- Token sent in `Authorization: Bearer <token>` header on subsequent requests.
- Logout: `POST /api/v1/auth/logout` revokes the current token.

### Seeded Test Accounts

| Email | Password | Role |
|-------|----------|------|
| `doctor@clinic.test` | `password` | doctor |
| `reception@clinic.test` | `password` | receptionist |

These are created by `DatabaseSeeder`.

### Role-Based Access

- `role:doctor,receptionist` — dashboard, patients, appointments, queue.
- `role:doctor` — encounters, settings (schedules, closures, audit logs).
- Frontend guards: `StaffGuard` (layout-level) and `hasRole('doctor', 'receptionist')` checks in components.

### Feature Flags

Public booking and queue display endpoints are gated by `FeatureFlags::enabled('public_booking')` and `FeatureFlags::enabled('queue_display')`. Flags are stored in the `feature_flags` table and seeded as enabled by `PlatformSeeder`. Immutable flags (`authentication`, `security`, `audit_logging`) always return false.

## Testing

### Backend (PHPUnit)

```bash
cd api
php artisan test
```

Test files in `api/tests/Feature/`:

| Test File | Coverage |
|-----------|----------|
| `PlatformConfigTest.php` | Settings get/set, content draft/publish, cache invalidation |
| `PublicBookingSecurityTest.php` | OTP request/verify security, generic responses, token binding |
| `BookingFeatureGateTest.php` | Feature flag gating on booking endpoints |
| `BookingOtpSecurityTest.php` | OTP code hashing, replay protection, attempt limits, delivery failure |
| `RouteSecurityAuditTest.php` | Rate limiting, role enforcement, audit redaction, patient mismatch |
| `SecurityAuditTest.php` | Receptionist 403 on doctor routes, unauthenticated 401, queue transitions |
| `ClinicApiTest.php` | Login/me/logout, patient+appointment creation, queue, public booking |
| `DataAccessAuditTest.php` | Medical field redaction for receptionists |
| `ApiErrorEnvelopeTest.php` | Validation and HTTP error envelope format |
| `FeatureFlagTest.php` | Flag gating, immutable flags |
| `RateLimitIsolationTest.php` | Independent rate limit buckets |
| `BackwardCompatibilityTest.php` | Baseline routes, CORS origin |
| `AuditPruneCommandTest.php` | Audit log pruning command |
| `ExampleTest.php` | Basic smoke test |

### Frontend (ESLint)

```bash
npm run lint
```

### E2E (Playwright)

Playwright is configured in `playwright.config.ts` with `testDir: './e2e'`, but no `e2e/` directory exists in the repository. E2E tests cannot be run until test files are added.

```bash
npm run test:e2e
npm run test:e2e:ui
```

## Security Considerations

- **Passwords**: Hashed with bcrypt (12 rounds default, 4 in tests).
- **Tokens**: Laravel Sanctum plain-text tokens, stored in `localStorage` on the client.
- **OTP**: 6-digit codes hashed with bcrypt, stored in `booking_verifications` with payload hash binding to prevent token reuse for different identities. Delivery provider is `NullOtpDeliveryProvider` by default (no real SMS/email sent); codes are never returned in API responses.
- **Rate limiting**: Login (10/min), public appointment (20/min), OTP request (5/min), OTP verify (10/min), availability/platform (60/min).
- **PII redaction**: `AuditService` redacts sensitive keys (passwords, tokens, phone, email, diagnosis, etc.) recursively from audit log values. Audit log API endpoint omits `old_values`, `new_values`, `ip_address`, and `user_agent`.
- **Role enforcement**: Doctor-only routes return 403 for receptionists. Unauthenticated requests to staff routes return 401.
- **CORS**: Configured to allow `http://127.0.0.1:3000` origin.
- **Content Security Policy**: Configured in `next.config.mjs` with restrictive directives (`frame-ancestors 'none'`, `object-src 'none'`, etc.).
- **Security headers**: `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, `Cross-Origin-Resource-Policy`.

## Error Handling

- Frontend: `api()` in `src/lib/api.ts` throws `{ status, data }` on non-OK responses. `getErrorMessage()` extracts messages from `data.message` or validation `data.errors`.
- Backend: Validation errors return a consistent JSON envelope with `error_code` and `errors`. 404 returns `error_code: 'not_found'`. Feature-disabled returns `error_code: 'feature_disabled'`.
- Public booking endpoints return generic responses (no code leakage, no existence leakage) when the OTP delivery provider is not configured.

## Deployment Guide

### Backend (Laravel)

1. Install dependencies: `composer install --optimize-autoloader --no-dev`
2. Copy `.env.example` to `.env` and set production values (`APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `DB_CONNECTION=mysql`, etc.)
3. Generate key: `php artisan key:generate`
4. Run migrations: `php artisan migrate --force`
5. Seed: `php artisan db:seed --class=DatabaseSeeder --class=PlatformSeeder`
6. Configure a web server (Nginx/Apache) to point to `api/public/`
7. Set `SANCTUM_STATEFUL_DOMAINS` to your frontend domain

### Frontend (Next.js)

1. Install dependencies: `npm install`
2. Set `NEXT_PUBLIC_API_URL` to your production API URL
3. Build: `npm run build`
4. Start: `npm start` or deploy to a Node.js hosting platform

### Recommended Platform

Laravel applications can be deployed via [Laravel Cloud](https://cloud.laravel.com/).

## Troubleshooting

| Issue | Solution |
|-------|----------|
| API connection refused | Ensure `php artisan serve` is running on port 8000 and `NEXT_PUBLIC_API_URL` matches |
| Login returns 401 | Verify credentials (`doctor@clinic.test` / `password`) and that `DatabaseSeeder` was run |
| 403 on booking endpoints | Ensure `public_booking` feature flag is enabled (`PlatformSeeder`) |
| 403 on doctor routes | Confirm the logged-in user has the `doctor` role |
| SQLite permission errors | Ensure `api/database/database.sqlite` is writable |
| Tests fail on cache | Run `php artisan config:clear` before testing |
| OTP not received | Default provider is `NullOtpDeliveryProvider` (no real delivery). Configure a real `OtpDeliveryProvider` implementation in `AppServiceProvider` |

## Known Limitations

- **PrescriptionController** (`api/app/Http/Controllers/Api/V1/PrescriptionController.php`) is a stub with empty methods. Prescriptions are created via `EncounterController`, not through this controller.
- **E2E tests**: `playwright.config.ts` references `./e2e` but no `e2e/` directory exists. Playwright tests cannot run.
- **OTP delivery**: `NullOtpDeliveryProvider` is the default; no real SMS/email is sent. A real provider must implement `OtpDeliveryProvider` and be bound in `AppServiceProvider`.
- **Legacy frontend routes** (`/login`, `/book`, `/dashboard`, `/appointments`, `/queue`, `/patients`, `/encounters`, `/settings`) permanently redirect to their `/staff/` or `/booking/` equivalents.
- **Notifications**: Referenced in translations and the `notification_logs` table, but no notification sending functionality is implemented (`notifications.stub` message).
- **Developer tools**: Referenced in translations (`dev.*` keys) but no developer routes are implemented in `routes/api.php`.
- **Status tracking**: `booking.statusNotImplemented` translation indicates appointment status tracking on the public side is not fully implemented.

## Future Improvements

- Implement real OTP delivery provider (SMS/email) replacing `NullOtpDeliveryProvider`.
- Implement PrescriptionController endpoints.
- Add E2E test files under `e2e/` for Playwright.
- Implement notification sending functionality.
- Implement developer control center routes referenced in translations.
- Add public appointment status tracking page.
- Add password reset and email verification flows.

## Contributing Guidelines

1. Fork the repository and create a feature branch.
2. Follow existing code conventions (Laravel Boost guidelines for PHP, Next.js patterns for frontend).
3. PHP: Use constructor property promotion, explicit return types, curly braces for control structures. Run `vendor/bin/pint --format agent` before submitting.
4. Frontend: Follow TypeScript strict mode, use existing component patterns, run `npm run lint`.
5. Add tests for new behavior (feature tests preferred over unit tests).
6. Run the full test suite (`npm run test:api`) before submitting.
7. Do not commit secrets or modify `.env` files.
8. Submit a pull request with a clear description of changes.

## License

This project is private/internal. No open-source license is specified.

## Author / Contact

Eye Clinic System — single-doctor clinic management application.
