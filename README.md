# Buwis Lab — Practice Tax Simulator

A learning simulator where students practise Philippine tax and government processes
using preset fictional personas. Every action changes the persona's state and appears
in a timeline. Nothing is filed with the real BIR, and no real personal data is collected.

**Practice only. This is a learning simulator, not a real government filing.**

## Current implementation

The core learning loop through **M5 — payments, penalties, and notices** is implemented.
M5 is awaiting the user's approval. Scenario lessons, quizzes, progress tracking,
mistake/recovery cases, business registration, and expanded admin tools remain planned.

Working now:

- Student registration, login, logout, and student/admin route access
- Three fictional personas: employee, freelancer, and small business owner
- Dashboard with persona and process status, a recommended next action, verified deadlines,
  a timeline, and a step-by-step fast-forward explanation
- Fast-forward unlocks after at least one income tax practice return is filed; a percentage-tax return alone does not unlock it
- Guided employee and self-employed TIN practice applications, requirements checklists,
  simulated approval, and fake `SIM-` Practice TINs
- Employee annual income tax practice and freelancer quarterly/annual income tax practice
- Freelancer graduated-rate and eligible 8% options, plus limited non-VAT percentage-tax practice
- Fictional full-balance practice payments, overdue notices, and applicable late surcharges
- A student glossary and English/Tagalog explanations for tax terms
- Official BIR rule sources, effective dates, and verification dates in `config/tax_rules.php`
- Local Bootstrap assets and a plain PHP test runner

Nothing is filed with the real BIR and no money is transferred. The feature plan and
approval status are tracked in `docs/PLAN.md`.

### Existing database note

For a database created before the guided TIN form was added in M2.5, run
`php database/upgrade_m2_5.php` once. Fresh databases already have that column in
`database/schema.sql`.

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
services/                  business logic (tax rules, deadlines, clock, events, TIN processes)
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
- Student profile ownership comes from the session, not from the URL, and student records are scoped to the current profile.

## Known limitations

- No CSRF tokens (accepted for this local school project).
- No email features, email verification, or password recovery.
- An admin resets student passwords; there is no self-service recovery.
- Local use only.
- No real BIR filing and no real personal data.
- The TIN practice flow does not collect the PHP 30 loose DST, simulate BIR review time, or support rejected or amended applications.
- The TIN page shows registration timing, but the simulator does not reject late applications because personas have no employment or business-start date.
- The TIN forms cover selected fields and checklists; they do not reproduce every field of BIR Forms 1901/1902.
- Payments are fictional simulator actions; no bank or BIR gateway is connected. Only full payments are supported, not partial payments or overpayments.
- Late surcharge is calculated from verified rules. Interest and compromise penalties are not calculated; the payment screen explains this limitation.
- Freelancer tax practice uses OSD rather than itemized deductions and blocks an ineligible 8% calculation instead of simulating an automatic switch to graduated rates.

## Documentation

- `docs/PLAN.md` — full project plan and milestone status
- `docs/agent-log.md` — decisions, assumptions, problems, and fixes
- `docs/TESTING.md` — manual checklist for each milestone
