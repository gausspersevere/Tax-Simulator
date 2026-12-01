# Testing checklist

## M0 — Setup, auth, roles, guarded routes, layout

### Before browser testing

1. Create the `gp_sim` database.
2. Copy `config/config.local.example.php` to `config/config.local.php` and set the
   PostgreSQL password.
3. Import the schema and seed:

```powershell
& "C:\laragon\bin\postgresql\postgresql\bin\psql.exe" -U postgres -d gp_sim -f database/schema.sql
& "C:\laragon\bin\postgresql\postgresql\bin\psql.exe" -U postgres -d gp_sim -f database/seed.sql
```

4. Create an admin:

```powershell
php database/create_admin.php admin "ChooseAStrongPassword1"
```

5. Run the automated checks:

```powershell
php tests\run_tests.php
```

6. Open `http://localhost/gp_sim/index.php` with Apache running.

### Browser checks

| # | Step | Expected result |
|---|---|---|
| 1 | Open `index.php?r=home` | Landing page loads with the practice-only banner. |
| 2 | Open `index.php?r=dashboard` while logged out | Redirected to the login page with a “Please log in first” message. |
| 3 | Open `index.php?r=admin/dashboard` while logged out | Redirected to login. |
| 4 | Register with username `student_a`, password `Practice123`, matching confirmation | Account created, redirected to login, success message shown. |
| 5 | Register the same username again | Friendly “username already taken” error; form keeps the typed username. |
| 6 | Register with a 2-character username | Friendly validation error. |
| 7 | Register with mismatched passwords | Friendly validation error. |
| 8 | Log in as `student_a` | Redirected to the student dashboard; navbar shows the username and `student` badge. |
| 9 | Refresh the dashboard page | No duplicate account or login record is created. |
| 10 | Open `index.php?r=admin/dashboard` as `student_a` | 403 Forbidden page. |
| 11 | Open `index.php?r=logout` with a GET request | 405 Method not allowed page. |
| 12 | Log out with the navbar button | Redirected to login; success message; dashboard is no longer accessible. |
| 13 | Log in as the admin created by the script | Admin dashboard loads; navbar shows `admin`. |
| 14 | As admin, open `index.php?r=dashboard` | 403 Forbidden, because the student dashboard is student-only. |
| 15 | Open an unknown route, for example `index.php?r=does-not-exist` | 404 Page not found. |
| 16 | Inspect the page source | The practice-only banner appears on every page; no email field appears anywhere. |

### Database checks

Run with `psql` after registering `student_a`:

```sql
SELECT username, role, left(password_hash, 4) AS hash_start, last_login_at
FROM users
ORDER BY id;
```

Expected:

- `student_a` has role `student`.
- The password hash is not plain text. It should start with a PHP password hash
  prefix such as `$2y$` or `$argon2`.
- `last_login_at` is set after a successful login.

```sql
SELECT COUNT(*) AS student_count FROM users WHERE role = 'student';
```

Expected: one row per registered student, no duplicate from refreshing the form.

### Session check

1. Open the login page and note the session cookie value in browser developer tools.
2. Log in.
3. Check the session cookie again.

Expected: the session id changes after login.

### Automated tests

`php tests/run_tests.php` must show all tests passing. M0 tests cover the validator
and `e()` escaping.

### What I could not test in this environment

- I could not execute the PostgreSQL schema because the local `postgres` account
  requires a password that is not in the repository.
- I could not run Apache/browser checks from the agent environment.
- Please run the browser checklist above and tell me any failure.

### Known limitations for this milestone

- No CSRF tokens.
- No rate limiting.
- No email or password recovery.
- No persona screens yet; M1 adds them.
- No tax rules verified yet; M0 does not use any.

## M1 — Personas, dashboard, timeline, simulated date

### Before browser testing

1. Complete the M0 setup steps above.
2. Run the M1 seed (no schema change, so no full database re-import is required, but the personas must exist):

```powershell
& "C:\laragon\bin\postgresql\postgresql\bin\psql.exe" -U postgres -d gp_sim -f database/seed.sql
```

### Browser checks

| # | Step | Expected result |
|---|---|---|
| 1 | Log in as a student | Dashboard loads and, with no persona yet, shows the info flash and redirects to the persona picker. |
| 2 | Open `index.php?r=persona/index` | Shows the three persona cards (employee, freelancer, small business owner). |
| 3 | Choose an employee persona | Creates one `taxpayer_profiles` row for the user, status `no_tin`, sim date from persona, timeline event `persona_selected`. Redirects to dashboard. |
| 4 | Refresh the dashboard | No duplicate profile or timeline event. |
| 5 | Open the dashboard | Shows persona, status, Practice TIN (not issued yet), simulated date, next verified deadline, rules verified date, timeline. |
| 6 | Submit `index.php?r=sim/advance` with POST | Simulated date advances to the next verified deadline and a `date_advanced` event is logged; redirects to dashboard. |
| 7 | Refresh the dashboard | No duplicate `date_advanced` event. |
| 8 | Change persona (POST with confirm) | Old profile and timeline removed, new profile created with the new persona. |
| 9 | Reset persona (POST with confirm) | Current profile and timeline removed; picker shown. |
| 10 | Open a POST-only route with GET | 405 Method not allowed. |

### Database checks

```sql
SELECT slug, name, taxpayer_type FROM personas ORDER BY id;
```

Expected: three rows (employee, freelancer, small business owner).

```sql
SELECT id, user_id, persona_id, practice_tin, status, tax_option, sim_date FROM taxpayer_profiles;
```

```sql
SELECT profile_id, event_type, details, sim_date FROM persona_events ORDER BY id;
```

### Automated tests

- `php tests/run_tests.php` covers `TaxRules`, `DeadlineCalculator`, and the validator.

### What could not be tested in this environment

- The PostgreSQL schema was already imported in M0; only the M1 seed is added now.
- Browser checks could not be run from the agent environment.

### Known limitations for this milestone

- No CSRF tokens.
- No rate limiting.
- No email or password recovery.
- Percentage tax deadline included in M1; the 8% option is outside M1.
- No TIN application yet; status stays `no_tin`.
- One profile per user with confirmed change/reset.
