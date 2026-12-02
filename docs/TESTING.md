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

## M2 — TIN application CRUD, checklist, simulated approval

### Before browser testing

1. Complete the M0 and M1 setup above.
2. No schema change and no new seed are required for M2. If your database already
   has the M0 schema, `tin_applications` already exists. If you are starting fresh,
   import `database/schema.sql` and `database/seed.sql` first.
3. Run the automated checks:

```powershell
php tests\run_tests.php
```

Expected: 60 passed, 0 failed.

### Browser checks

Use two students, `student_a` and `student_b`, each with a persona.

| # | Step | Expected result |
|---|---|---|
| 1 | Log in as a student, choose an employee persona, and open `index.php?r=tin/index` | TIN page loads; path shows BIR Form 1902, the 10-day rule, no fee, and the employee checklist. |
| 2 | Click “Start TIN application” | Form is prefilled with the persona name and address; the business-name field is hidden for an employee. |
| 3 | Save the draft without checking every item | Redirects to the application page; status is Draft; profile status becomes `tin_pending`; timeline shows `tin_draft_created`. |
| 4 | Refresh the application page | No duplicate application or timeline event. |
| 5 | Click “Edit draft”, change the name or address, and save | Redirects to the application page with the new values; timeline shows `tin_draft_updated`. |
| 6 | Submit with one required checklist item still unchecked | Warning lists the missing required item; no Practice TIN is issued; application stays Draft. |
| 7 | Edit the draft and check all required items, then submit | Application becomes Approved; a fake `SIM-###-###-###` Practice TIN is shown; profile status becomes `tin_registered`; timeline shows `tin_submitted` and `tin_approved`. |
| 8 | Refresh after submit | No duplicate TIN, no duplicate timeline event, application stays Approved. |
| 9 | Open the dashboard | Status and Practice TIN match the approved application; timeline shows the two TIN events. |
| 10 | Try to open `index.php?r=tin/edit&id=<approved id>` | Friendly warning; no edit form; redirected to the application page. |
| 11 | Forge a POST to `tin/update`, `tin/delete`, or `tin/submit` with the approved application id | Request is blocked with a warning; the approved application and TIN do not change. |
| 12 | Open `index.php?r=tin/create` while an approved TIN exists | Redirected to the TIN page with an informational message; no second application. |
| 13 | Create a draft, then try to open `index.php?r=tin/create` again | Redirected to the existing draft; the database still has only one active application. |
| 14 | Click “Delete draft” and confirm | Draft is deleted; profile returns to `no_tin`; timeline shows `tin_draft_deleted`; TIN page shows no active application. |
| 15 | Log in as a freelancer or business owner and start an application | Path shows BIR Form 1901, the self-employed timing rule, the PHP 30 loose DST note, and the self-employed checklist. |
| 16 | As `student_b`, create a draft and note its application id. Log in as `student_a` and open `index.php?r=tin/show&id=<student_b id>` | 404 Page not found. Repeat with `tin/edit`, `tin/update`, `tin/delete`, and `tin/submit`; all must be 404 or blocked without changing `student_b` data. |
| 17 | Open `index.php?r=tin/store`, `tin/update`, `tin/delete`, or `tin/submit` with GET | 405 Method not allowed. |
| 18 | Open any TIN route while logged out | Redirected to login. |
| 19 | Log in as admin and open `index.php?r=tin/index` | 403 Forbidden. |
| 20 | Check the TIN page source | The practice-only banner appears; all typed values are escaped; no email field appears. |

### Database checks

After creating, editing, submitting, and deleting applications:

```sql
SELECT id, profile_id, application_type, form_type, status,
       full_name, address, business_name, requirements,
       submitted_sim_date, approved_sim_date, issued_tin
FROM tin_applications
ORDER BY id;
```

Expected:

- At most one row per profile has status `draft` or `submitted` (partial unique index).
- A submitted application has `status = 'approved'`, both simulated dates set, and an
  `issued_tin` that starts with `SIM-`.
- `requirements` is a JSON object with `true`/`false` values for the checklist keys.

```sql
SELECT id, user_id, practice_tin, status, sim_date
FROM taxpayer_profiles
ORDER BY id;
```

Expected:

- A profile with an active draft has status `tin_pending` and `practice_tin` null.
- An approved profile has status `tin_registered` and the same `practice_tin` as the
  application's `issued_tin`.
- Deleting the only draft returns the profile to `no_tin`.

```sql
SELECT profile_id, event_type, details, sim_date
FROM persona_events
ORDER BY id;
```

Expected event types for a full M2 run:

- `tin_draft_created`
- `tin_draft_updated`
- `tin_submitted`
- `tin_approved`
- `tin_draft_deleted` (only when a draft is deleted)

### Automated tests

`php tests/run_tests.php` covers:

- Practice TIN formatting (`SIM-###-###-###`), padding, invalid seeds, and format checks.
- TIN rule provenance (source, effective date, verified date).
- Correct form per path (1902 employee, 1901 self-employed) and fees.
- Required vs optional checklist validation for both paths.

### What could not be tested in this environment

- PostgreSQL was not running during the M2 session (connection refused), so the SQL
  was reviewed but not executed against a live database.
- Apache and browser checks could not be run from the agent environment.
- TIN uniqueness was tested at the format level; the database collision retry needs a
  live database run.

### Known limitations for this milestone

- No CSRF tokens.
- No rate limiting.
- No email or password recovery.
- The simulator auto-approves a complete application; there is no waiting period,
  rejection flow, or amendment flow.
- The PHP 30 loose DST for self-employed registration is shown but not collected.
- The real registration timing is shown (10 days for employees, before business
  commencement for self-employed), but M2 does not reject late applications because
  the persona has no employment date or business-start date.
- The form stores the applicant name, address, business name, and checklist only; it
  does not reproduce every field of BIR Forms 1901/1902.
- No tax filing yet; status remains `tin_registered` after M2.
