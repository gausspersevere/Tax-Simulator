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
