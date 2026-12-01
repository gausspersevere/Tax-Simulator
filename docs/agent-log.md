# Agent log

## 2026-12-01 — M0 setup, core, auth, layout, schema

### Decisions

- Created the complete planned schema in M0. Only `users` is used in M0; later
  milestones use the remaining tables. This avoids repeated re-imports and
  foreign-key rework.
- Used a small front controller: `index.php` loads configuration and core classes,
  then `Router::dispatch()` handles the request.
- `Database` is the only singleton. It owns the private PDO connection.
- `BaseModel` owns shared prepared-statement helpers. Child models contain the
  table-specific SQL.
- `BaseController` is abstract and creates the shared `View`. Controllers receive
  `Auth` and `Session` through the constructor.
- Routes are checked in this order: route exists, HTTP method, access level.
- Access levels: `public`, `any`, `student`, `admin`.
- Unknown route = 404; wrong role = 403; wrong method = 405; missing controller or
  action = 500.
- Login stores the user in the session. `profile_id` is reserved in the session for
  M1; it is null in M0.
- Logout destroys the session, starts a fresh session for the flash message, and
  redirects to login.
- `config/config.local.php` is ignored by git and can override database settings.
- Bootstrap 5.3.3 is stored locally in `assets/vendor/bootstrap`.
- Added a 500 error page in addition to the planned 403/404/405 pages so missing
  controllers or actions fail gracefully.

### Assumptions

- PHP 8.2.12 is the runtime.
- PostgreSQL supports `GENERATED ALWAYS AS IDENTITY` and partial unique indexes.
- The local PostgreSQL account needs a password; the exact password is not stored in
  the repository.
- M0 uses no tax rates, deadlines, penalties, or form requirements, so no domain
  rules were added to `config/tax_rules.php` yet.

### Problems and fixes

- `psql` is not on PATH. The full path is
  `C:\laragon\bin\postgresql\postgresql\bin\psql.exe`; README uses that path.
- PostgreSQL is running, but a password is required. I could not execute
  `schema.sql` until the user configures the password, so the schema was checked by
  reading and `php -l` only. The database import is listed as a manual step.
- Admin login initially redirected to the student dashboard, which would return 403.
  Fixed by adding `BaseController::dashboardUrl()` so admins go to the admin dashboard.
- Added a friendly database-error page in `index.php` so a bad local database
  password does not show a raw stack trace to the user.

### Verification run

- `php -l` passed on every PHP file in the project.
- `php tests/run_tests.php` passed: 10 passed, 0 failed.
- Rendered the home, login, register, dashboard, admin, and error views through PHP CLI:
  no warnings or notices.
- `database/create_admin.php` prints usage and validation errors correctly when the
  arguments are missing or invalid.
- Could not connect to PostgreSQL because the local `postgres` account requires a
  password. The schema has not been executed against a live database yet.

### Rules verified

- None in M0. `config/tax_rules.php` contains metadata only and `verified_on` is null.

## 2026-12-01 — M1 personas, dashboard, timeline, simulated date

### Decisions

- Added the M1 service layer: `TaxRules`, `DeadlineCalculator`, `EventLogger`, `SimClock`.
- `DeadlineCalculator` returns all deadlines that share the earliest due date after the simulated date.
- Annual income tax deadlines: BIR Form 1700 (employee) or 1701/1701A (freelancer / sole proprietor), due April 15 of the following year
  (NIRC Section 51(C)(1); BIR Form 1700/1701 instructions).
- Quarterly income tax deadlines (BIR Form 1701Q): Q1 May 15, Q2 August 15, Q3 November 15, after the TRAIN amendment
  (NIRC Section 74; BIR 2026 Tax Calendar).
- Percentage tax (BIR Form 2551Q) included in M1 at the user's request: due within 25 days after each quarter end
  (NIRC Section 128; BIR 2026 Tax Calendar). Q4 due January 25 of the following year. Applies to non-VAT taxpayers
  using graduated rates; the 8% option is outside M1.
- The 2026 annual return for calendar year 2025 was moved to May 15, 2026 (RMC 30-2026 and 39-2026); M1 starts at tax year
  2026 and does not simulate a 2025 return, so the first annual deadline used is April 15, 2027.

### Problems and fixes

- The first version of `DeadlineCalculator` iterated flat quarter keys; fixed to read the `quarters` sub-array.
- The first version generated quarterly deadlines for all taxpayer types; fixed to only generate for self-employed types.
- One test expectation was corrected: the Q2 percentage tax test used a simulated date after the deadline.

### Verification run

- `php -l` passed on all changed files.
- `php tests/run_tests.php` passed: 39 passed, 0 failed.

### Rules verified

- Annual income tax: April 15 of the following year — NIRC Section 51(C)(1), BIR 2026 Tax Calendar, BIR Form 1700/1701, verified 2026-12-01.
- Quarterly income tax (1701Q): May 15, August 15, November 15 — NIRC Section 74 as amended by TRAIN, BIR 2026 Tax Calendar, verified 2026-12-01.
- Percentage tax (2551Q): within 25 days after each quarter end — NIRC Section 128, BIR 2026 Tax Calendar, verified 2026-12-01.
