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
