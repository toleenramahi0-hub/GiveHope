# GiveHope API

Laravel 12 + PostgreSQL + Sanctum REST API for the GiveHope React frontend.
Built phase by phase from *GiveHope Backend Plan*; **Phases 0–3 are done**.

> The plan says Laravel 11, but Laravel 11 is end-of-life and Composer now refuses to
> install it because of unpatched security advisories. Laravel 12 has the same
> structure and APIs, so everything in the plan applies unchanged.

## Run it

```powershell
composer install
copy .env.example .env      # then set DB_PASSWORD and ADMIN_PASSWORD
php artisan key:generate
php artisan migrate --seed  # creates tables, the admin account and 9 categories
php artisan serve           # http://localhost:8000/api/health -> {"status":"ok"}
```

Tests: `php artisan test` (SQLite in memory, fast) or
`php artisan test --configuration=phpunit.pgsql.xml` (real PostgreSQL DB `givehope_test`).

Postman: import `postman/GiveHope.postman_collection.json`. Login/register calls save
their token into `token` (beneficiary), `donor_token` or `admin_token` automatically.

## Endpoints

| Method | Path | Who |
|---|---|---|
| GET | /api/health | public |
| GET | /api/categories | public |
| POST | /api/register, /api/login, /api/forgot-password, /api/reset-password | public (10/min) |
| POST | /api/logout · GET /api/me · PUT /api/profile | signed in |
| GET | /api/my/requests?status= | beneficiary |
| POST | /api/requests | beneficiary |
| PUT | /api/requests/{id} | owner, while pending/needs_info |
| POST | /api/requests/{id}/cancel | owner, from pending/needs_info/approved |
| POST | /api/requests/{id}/documents (multipart `documents[]`) | owner, while editable |
| GET | /api/requests/{id} | owner or admin |
| GET | /api/documents/{id}/download | owner or admin |
| GET | /api/admin/requests?status=&category=&duplicate=&per_page= | admin |
| GET | /api/admin/requests/{id} | admin |
| POST | /api/admin/requests/{id}/approve `{comments?}` | admin |
| POST | /api/admin/requests/{id}/reject `{reason}` | admin |
| POST | /api/admin/requests/{id}/request-info `{message}` | admin |

Suspended users get 403 on every protected route and cannot log in.

## Where things live

- `app/Enums` – UserRole, UserStatus, RequestStatus, DonationStatus, OfferStatus, CampaignStatus, SupportType, Urgency, ReviewDecision
- `app/Http/Middleware` – ForceJsonResponse, EnsureRole (`role:admin`), EnsureActive (`active`)
- `app/Http/Requests` – all validation (Form Requests)
- `app/Policies` – AidRequestPolicy, RequestDocumentPolicy
- `app/Services` – AuthService, AidRequestService, RequestReviewService
- `app/Http/Resources` – API Resources (storage paths and admin-only fields never leak)

## Notes on decisions made while building

- A new request is always `pending`; any `status` in the input is ignored.
- Duplicate check: same beneficiary + same category + an open request (pending, needs_info, approved) → `possible_duplicate = true`. Never rejected.
- `rejection_reason` holds the admin's reject reason; `admin_note` holds the latest "more info needed" message. Both are shown to the owner. `possible_duplicate` and review history are admin-only.
- Each admin decision runs in one transaction: lock row → check still pending (else 422) → update status → insert `request_reviews` → insert `audit_logs`.
- Documents are stored on the private `local` disk (`storage/app/private/documents/{request_id}/`) under random file names.
- Password-reset links point at `{FRONTEND_URLS}/reset-password?token=…&email=…`.
