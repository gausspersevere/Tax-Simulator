# Buwis Lab — Practice Tax Simulator

A learning simulator where students practise Philippine tax and government processes
using preset fictional personas. Every action changes the persona's state and appears
in a timeline. Nothing is filed with the real BIR, and no real personal data is collected.

**Practice only. This is a learning simulator, not a real government filing.**

## Current milestone

**M1 — Personas, dashboard, timeline, simulated date** is implemented.

Working now:

- Student registration with username and password only
- Login and logout
- Student and admin roles
- Route table with access-level and HTTP-method checks
- Shared layout with the practice-only banner and flash messages
- PostgreSQL schema for the full planned data model
- Local Bootstrap 5.3.3 assets
- Initial test runner and M0 manual checklist
- Persona picker with three preset personas (employee, freelancer, small business owner)
- Dashboard with persona, status, Practice TIN, simulated date, next verified deadline, and event timeline
- Simulated date fast-forward to the next verified BIR deadline, with transaction-safe timeline event
- Verified BIR income-tax and percentage-tax deadline rules in `config/tax_rules.php` (source, effective date, verified date)

Later milestones add TIN applications, tax filing, payments, notices,
scenarios, quizzes, and admin tools.

### Setup change after M0

M1 added seed data only; no schema change is required. After pulling M1, run:

```powershell
& "C:\laragon\bin\postgresql\postgresql\bin\psql.exe" -U postgres -d gp_sim -f database/seed.sql
```

to add the three preset personas.

## Requirements

- Windows with Laragon
- PHP 8.2 or newer with `pdo_pgsql`
- PostgreSQL running in Laragon
- Apache running in Laragon
- `php` on PATH
- `psql` is available at `C:\laragon\bin\postgresql\postgresql\bin\psql.exe` on this machine

## Setup

### 1. Create the database

Using the Laragon PostgreSQL `psql`:

```powershell
& "C:\laragon\bin\postgresql\postgresql\bin\psql.exe" -U postgres -c "CREATE DATABASE gp_sim;"
```

Or create a database named `gp_sim` in pgAdmin.

### 2. Configure the connection

Copy the example file:

```powershell
Copy-Item config\config.local.example.php config\config.local.php
```

Edit `config/config.local.php` and set `DB_PASS` (and any other values) for your
PostgreSQL account. `config.local.php` is ignored by git.

You can also set these environment variables before starting Apache:
`GP_SIM_DB_HOST`, `GP_SIM_DB_PORT`, `GP_SIM_DB_NAME`, `GP_SIM_DB_USER`, `GP_SIM_DB_PASS`.

### 3. Import the schema and seed data

```powershell
& "C:\laragon\bin\postgresql\postgresql\bin\psql.exe" -U postgres -d gp_sim -f database/schema.sql
& "C:\laragon\bin\postgresql\postgresql\bin\psql.exe" -U postgres -d gp_sim -f database/seed.sql
```

`schema.sql` drops and recreates the simulator tables. Only run it on your local
practice database.

### 4. Create the first admin

```powershell
php database/create_admin.php admin "ChooseAStrongPassword1"
```

There is no default admin password. The script hashes the password with
`password_hash`. If the admin already exists, the script updates its password.

### 5. Open the app

With Apache running and this folder available under your Laragon document root:

```text
http://localhost/gp_sim/index.php
```

### 6. Run the tests

```powershell
php tests\run_tests.php
```

## Project layout

```text
index.php                  front controller
config/                    app settings, routes, tax rules
core/                      Database, Router, Session, Auth, Validator, View,
                           BaseController, BaseModel, e()
controllers/               one class per area
models/                    database access, one class per table group
services/                  business logic (tax rules, deadline calculator, clock, events)
views/                     layout, pages, and error pages
assets/                    local CSS, JS, and Bootstrap
database/                  schema.sql, seed.sql, create_admin.php
tests/                     plain PHP test runner
docs/                      PLAN.md, agent-log.md, TESTING.md
```

## Security and ownership rules

- Passwords use `password_hash` / `password_verify`.
- The session id is regenerated after login.
- Logout destroys the session.
- Every route is checked by the router for access level and HTTP method.
- Changes use POST only. Showing a page uses GET.
- All SQL uses prepared statements.
- Output is escaped through `e()`.
- Student profile ownership comes from the session, not from the URL (implemented in M1).

## Known limitations

- No CSRF tokens (accepted for this local school project).
- No email features, email verification, or password recovery.
- An admin resets student passwords; there is no self-service recovery.
- Local use only.
- No real BIR filing and no real personal data.
- M1 has no TIN application or tax filing screens yet; the persona status stays `no_tin`.

## Documentation

- `docs/PLAN.md` — full project plan and milestone status
- `docs/agent-log.md` — decisions, assumptions, problems, and fixes
- `docs/TESTING.md` — manual checklist for each milestone
