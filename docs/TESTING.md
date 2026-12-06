# Testing checklist

## Optional cleanup when keeping the database at M5

Back up the local database before running this. It permanently removes tables for
planned M6–M7 features and their contents. It preserves the M0–M5 tables.

```powershell
& "C:\laragon\bin\postgresql\postgresql\bin\psql.exe" -U postgres -d gp_sim -f database/cleanup_after_m5.sql
```

The script is for an existing database only. A fresh import of `database/schema.sql`
still creates the full planned schema, including future-feature tables.

Afterward, check the remaining tables with:

```sql
SELECT tablename
FROM pg_tables
WHERE schemaname = 'public'
ORDER BY tablename;
```

Expected simulator tables include `users`, `personas`, `taxpayer_profiles`,
`tin_applications`, `tax_returns`, `notices`, `payments`, and `persona_events`.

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
| 20 | Check the TIN page source | The practice-only banner appears; all typed values are escaped. (M2.5 adds a clearly labeled fictional email field to the practice form; it is not an account email.) |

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
- The application stores the applicant name, address, business name, checklist, and
  the JSONB `form_data` answers from the guided practice form; BIR-only items are
  labelled and not simulated. (M2.5 adds the guided form.)
- No tax filing yet; status remains `tin_registered` after M2.

## M2.5 — Guided BIR Form 1901/1902 practice form

### Before browser testing

1. Complete the M0–M2 setup above.
2. Add the new column to an existing database (keeps accounts and drafts):

```powershell
php database/upgrade_m2_5.php
```

Expected: `Upgrade complete: tin_applications.form_data is ready.`

3. Run the automated checks:

```powershell
php tests\run_tests.php
```

Expected: 79 passed, 0 failed.

### Browser checks

Use an employee student (Maya Santos) and a self-employed student (Paolo Reyes or Liza Cruz).

| # | Step | Expected result |
|---|---|---|
| 1 | Open `index.php?r=tin/create` as the employee | Form 1902 shows Parts I–IV: taxpayer information, spouse, multiple employments, employer information. Name and address are prefilled from the persona, and only fictional details are requested. |
| 2 | Scroll to the bottom of the form | The attachments checklist still appears. Required documents are marked, and the practice email field is clearly labeled “(fictional)”. |
| 3 | Clear the last name and save | Friendly “Last name is required” error; the typed values stay on the page; no draft is created. |
| 4 | Set civil status to Married, leave the spouse fields empty, and save | Errors for spouse name and spouse employment status. |
| 5 | Set civil status to Single, enter a complete form, and save | Draft saved; the application page lists all answered sections with readable option labels and dates (for example “Female” and “12 April 1996”). |
| 6 | Edit the draft, change the ZIP code to `ABC`, and save | ZIP code error; nothing is saved. Correct it and save again. |
| 7 | Refresh the application page after saving | No duplicate application or timeline event. |
| 8 | Submit with a required checklist item unchecked | Warning lists the missing document; no Practice TIN; the application stays Draft. |
| 9 | Check all required documents and submit | Application becomes Approved and a fake `SIM-###-###-###` TIN is shown; the profile status becomes `tin_registered`. |
| 10 | Log in as a freelancer or business owner and open `index.php?r=tin/create` | Form 1901 shows Parts I–V: taxpayer information, taxpayer classification, spouse, authorized representative, and business information. |
| 11 | Check the prefilled 1901 values | Taxpayer type matches the persona (single proprietorship for the business owner, professional for the freelancer), the gross-sales bracket is computed from the persona income, and the 8% option defaults to the persona setting. |
| 12 | Choose “Yes” for a representative but leave the representative name empty | Representative name error. |
| 13 | Open an older draft created before M2.5 | The application page explains that the draft predates the form simulator; Edit draft opens with the legacy name and address prefilled. |
| 14 | As `student_b`, create a form and note its id. As `student_a`, open `tin/show`, `tin/edit`, `tin/update`, `tin/delete`, or `tin/submit` with that id | 404 or blocked; `student_b` data does not change. |
| 15 | Open `tin/store`, `tin/update`, `tin/delete`, or `tin/submit` with GET | 405 Method not allowed. |
| 16 | Check the page source | No BIR logo is used; “Practice form” and the practice-only banner are visible; all values are escaped. |

### Database checks

```sql
SELECT id, form_type, status,
       jsonb_typeof(form_data) AS form_type,
       (SELECT count(*) FROM jsonb_object_keys(form_data)) AS answer_count,
       form_data->>'last_name' AS last_name,
       form_data->>'zip_code' AS zip_code
FROM tin_applications
ORDER BY id;
```

Expected:

- `form_data` is a JSON object.
- A completed 1902 application has 42 answer keys; a completed 1901 application has 48.
- Editing the draft changes the values inside `form_data`.
- Older drafts have an empty object `{}` until they are edited and saved.

```sql
SELECT id, profile_id, status, issued_tin
FROM tin_applications
ORDER BY id;
```

Expected: approval and TIN issuance behave exactly as in M2.

### Automated tests

`php tests/run_tests.php` adds checks for:

- Form 1902 has four sections and Form 1901 has five.
- Persona defaults: taxpayer type, business name, 8% option, and the micro/small/medium/large gross-sales bracket.
- A complete 1902 form passes; a missing last name, a married applicant without spouse details, a bad ZIP code, and a bad email address are rejected.
- A complete 1901 form passes; the business address ZIP code is validated.
- Option keys and dates are displayed as readable labels.
- The validator supports friendly labels and email format.

### What could not be tested in this environment

- Apache was stopped during this session, so the HTTP form submission and browser checklist
  above could not be run. The service and database path was tested directly instead:
  a temporary student was created, a form was validated, an incomplete draft was blocked
  on submit, a complete draft was approved with a `SIM-` TIN, `form_data` stored 42 keys,
  the profile became `tin_registered`, and the temporary account was deleted.
- Visual layout (Bootstrap rows, radio spacing) was not checked in a browser.
- The existing draft id 1 for `student_a` still has an empty `form_data`; open it and choose
  Edit draft to test the legacy path.

### Known limitations for this milestone

- The practice form covers the core registration fields. BIR-filled items, signatures,
  invoice tables, facility details, incentives, the 0605 payment order, multiple-employer
  rows, representative items 31-33, landline/fax contact types, and mixed-income, estate,
  trust, and alien taxpayer types are shown as notes or left out.
- There is no printable practice copy.
- The email and mobile fields are practice-form data only. Nothing is sent, and the app
  still has no account email, verification, or password recovery.
- No CSRF tokens; ownership and POST-only checks are the protections being tested.

## M3 � Employee income tax

### Before browser testing

1. Ensure the M0 schema and M1 persona seed are installed. M3 uses the existing
   `tax_returns`, `taxpayer_profiles`, and `persona_events` tables; no re-import or
   upgrade is required.
2. Run `php tests/run_tests.php`.

### Browser checks

Use two student accounts. Give student A the employee persona and student B any persona.

| # | Step | Expected result |
|---|---|---|
| 1 | As student A with an employee persona and no Practice TIN, open `index.php?r=tax/index` | A notice says TIN registration must be completed first and links to `tin/index`; no new-return button appears. |
| 2 | Open `tax/employee`, POST to `tax/employee/preview`, and POST to `tax/employee/file` directly | Each request is redirected to `tax/index`; no return or timeline event is created. |
| 3 | Complete TIN registration, return to `tax/index`, and choose Prepare employee annual return | Form 1700 opens with fictional persona compensation, 13th-month pay, contributions and withholding prefilled. The rules verification date is visible. |
| 4 | Preview with defaults | Breakdown shows taxable income PHP 456,000, tax due PHP 33,700, and payable PHP 21,700 for Maya. |
| 5 | Enter a negative amount and preview | Friendly validation error appears and typed values remain. |
| 6 | Set 13th-month pay above PHP 90,000 and preview | Only PHP 90,000 is excluded; the excess is taxable. |
| 7 | File the practice return | Redirects to the result; status becomes filed, profile status becomes tax filed, and a timeline event appears. |
| 8 | Refresh the result page and return to the form | No duplicate return or event; same-year filing is blocked. |
| 9 | Open the dashboard | The tax return filed event appears in the timeline. |
| 10 | As student B, open student A's return with its id in `index.php?r=tax/show&id=<id>` | 404 Page not found. |
| 11 | With a freelancer/business persona, open `index.php?r=tax/employee` | 403 Forbidden. |
| 12 | Open `tax/employee/preview` or `tax/employee/file` with GET | 405 Method not allowed. |
| 13 | Open any `tax/*` route while logged out | Redirected to login. |

### Manual checks not run here

- Walk the browser checks above in Laragon, including ownership, duplicate filing,
  profile/timeline updates, persona denial, and method enforcement. Apache/browser
  access is not available to this agent.
- The automated calculator tests do not exercise the PostgreSQL transaction flow.

### Income term explanations

| # | Step | Expected result |
|---|---|---|
| 1 | Open `index.php?r=tax/employee` as an employee student | Each input has a collapsed “What does this mean?” disclosure directly below it. Open it to see a plain-language explanation; close it again without losing the entered value. |
| 2 | Preview the return | Regular compensation, 13th-month pay, exempt benefits, mandatory contributions, taxable income, tax due, tax withheld, and amount payable/overpayment each have an explanation beneath the term. |
| 3 | Open the return list | The Amount payable heading explains the amount and overpayment shown in rows. |
| 4 | Open a filed return | Explanations are available for the simulated date, due date, amount payable, and overpayment. |
| 5 | Use the disclosure controls with a keyboard | Tab to a “What does this mean?” summary and press Enter or Space to expand/collapse its explanation. |

The explanations are inline HTML disclosures and do not require JavaScript or a database change.

### Tagalog translations for tax terms

| # | Step | Expected result |
|---|---|---|
| 1 | Open `index.php?r=tax/employee` and expand each “What does this mean?” disclosure | Each existing English explanation has a matching italicized Tagalog line beneath it. The “Tagalog:” label remains bold, and values and form inputs remain unchanged. |
| 2 | Preview an employee return | Each existing term explanation is bilingual, including taxable income, tax due, tax withheld, and amount payable/overpayment. |
| 3 | Open the freelancer or percentage tax form and preview | Existing gross receipts, withholding, deduction, cumulative income, tax due, and amount payable explanations include Tagalog where shown for that form. |
| 4 | Open the return list and a filed return | Amount payable, simulated date, and due date explanations include Tagalog. |
| 5 | Open `index.php?r=tax/option` as a self-employed student | The explanations for graduated rates and the 8% option each include italicized Tagalog beside English. |
| 6 | Open `index.php?r=glossary/index` and review every term in all three sections | Every glossary definition has an italicized Tagalog translation beneath its English explanation. The “Tagalog:” label remains bold. |

Tagalog translations are italicized throughout the tax explanations, tax option
descriptions, and glossary definitions. The English explanations and “Tagalog:” labels
remain non-italic and bold, respectively. This requires no database change.

### Separate dashboard process statuses

| # | Step | Expected result |
|---|---|---|
| 1 | Log in with a student who has selected an employee persona but has not started either process | Dashboard shows separate TIN registration and income tax statuses; both show that they have not started/been filed. |
| 2 | Start a TIN draft | TIN registration shows Draft application while income tax still shows Not filed for the simulated tax year. |
| 3 | Complete TIN registration | TIN registration shows Registered; income tax remains Not filed until a return is filed. |
| 4 | File the employee practice return | Income tax shows Filed for the return's tax year while TIN registration remains Registered. |
| 5 | As a second student, select a persona without filing anything | That student's dashboard shows only that student's own TIN and income tax statuses. |

## M4 — Freelancer tax

### Setup

M4 uses existing `tax_returns`, `taxpayer_profiles`, and `persona_events` columns.
No schema re-import or upgrade is required. Run `php tests/run_tests.php` before
the browser checks.

### Browser checks

Use a freelancer persona (Paolo) and a business-owner persona (Liza), plus a second
student account for ownership checks.

Before filing tests, use an unregistered persona to confirm the tax page directs the
student to TIN registration and blocks direct form, preview, and file routes. Complete
TIN registration, then continue the filing checks below.

| # | Step | Expected result |
|---|---|---|
| 1 | Open `index.php?r=tax/index` as Paolo | Self-employed tools appear: tax option, Q1-Q3 income returns, annual reconciliation, and Q1-Q4 percentage tax. Rules verification date is visible on the option and forms. |
| 2 | Open `index.php?r=tax/option` | Graduated/OSD and 8% explanations appear with a comparison using preset income. 8% is disabled for an ineligible/VAT persona. |
| 3 | Save the 8% option before May 15 in simulated Q1 | The profile option updates. A simulated date after May 15 blocks option changes. |
| 4 | Prepare and preview Q1 Form 1701Q | The reduction is PHP 250,000 under 8%; graduated uses 40% OSD. Inputs have inline explanations. |
| 5 | File Q1, then open Q2 and Q3 | Q2/Q3 show cumulative taxable income and prior-quarter withholding credits. Q2 cannot be filed before Q1; Q3 cannot be filed before Q2. |
| 6 | Attempt the 8% option with cumulative gross above PHP 3,000,000 | Preview is blocked with the eligibility explanation. |
| 7 | Switch to a graduated non-VAT persona and prepare a 2551Q | 3% of quarterly gross receipts is shown; Q4 due date falls in January of the next year. Percentage tax is hidden/blocked for 8% and VAT personas. |
| 8 | File the annual Form 1701-MS practice return | Full-year income is calculated and entered withholding plus earlier payments are credited; result appears under the return list. |
| 9 | Refresh after filing a return | No second row/event is created; the same profile/year/quarter/form is blocked. |
| 10 | As another student, open the filed return with its id at `index.php?r=tax/show&id=<id>` | 404. |
| 11 | Open `tax/freelancer/preview`, `tax/freelancer/file`, or `tax/percentage/file` with GET | 405. Logged-out users go to login; employee personas receive 403 on self-employed pages. |

### What could not be tested here

- The browser workflow and PostgreSQL transaction/ownership path need to be walked
  in Laragon by the user. Calculator arithmetic and PHP syntax are checked in CLI.
- Automatic switch to graduated rates after exceeding the 8% threshold, itemized
  deductions, and M5 payment posting are outside the M4 simulation.

## M5 — Payments, penalties, and notices

### Setup

M5 uses the existing `payments`, `notices`, `tax_returns`, `taxpayer_profiles`, and
`persona_events` tables. No schema re-import or upgrade is required. Run
`php tests/run_tests.php` before browser checks.

### Browser checks

Use student A with an employee persona, student B with a freelancer persona, and a
second account for ownership checks. Make sure the practice returns have positive
balances. Fast-forward past the next deadline; the simulated date advances to the day
after it, allowing a return due on that deadline to become overdue immediately.

| # | Step | Expected result |
|---|---|---|
| 1 | File a return and pay on or before its due date | Payment review shows zero surcharge, no interest calculation, and total equals unpaid tax. |
| 2 | File a return due on the next deadline, then fast-forward past that deadline | Simulated date advances to the following day and dashboard shows one overdue notice. Notice explains unpaid tax, the verified late surcharge, and that interest/compromise are omitted. |
| 3 | Fast-forward again without paying | No duplicate notice is created for that return. |
| 4 | Open the overdue notice and mark it read | Status changes from Unread to Read; its payment link opens the related return payment review. |
| 5 | Review the late payment | It shows the applicable 10% micro/small surcharge for a qualifying self-employed persona or 25% regular surcharge, and explicitly says interest/compromise are not calculated. |
| 6 | Complete the practice payment | A SIM-PAY reference receipt appears; payment row is saved; return status becomes Paid; notice becomes Resolved; profile status and timeline update together. No real payment is made. |
| 7 | Refresh the payment receipt and try submitting the same return payment again | No duplicate payment is created; paid return is rejected as having no balance. |
| 8 | As student B, try `payment/create?id=<student A return id>`, `payment/show?id=<student A payment id>`, and `notice/show?id=<student A notice id>` | Each owned record returns 404. Student B cannot pay student A's return. |
| 9 | Open a protected payment/notice route while logged out | Redirected to login. An admin opening a student route receives 403. |
| 10 | Open `payment/store` or `notice/read` with GET | 405 Method not allowed. |
| 11 | Inspect the layout and forms | Practice-only banner remains visible; payment methods are explicitly fictional; all displayed values are escaped. |

### Database checks

After a full payment, inspect the student's rows using the profile id from the test
account:

```sql
SELECT id, profile_id, status, amount_payable, due_date
FROM tax_returns WHERE profile_id = <student profile id> ORDER BY id;
```

The paid return should have `status = 'paid'`.

```sql
SELECT id, profile_id, tax_return_id, notice_id, principal_amount,
       surcharge_amount, interest_amount, total_amount, payment_date,
       method, reference_no, status
FROM payments WHERE profile_id = <student profile id> ORDER BY id;
```

`interest_amount` should be zero. Exactly one completed payment should target the
return, and `total_amount` should equal principal plus surcharge.

```sql
SELECT id, profile_id, tax_return_id, notice_type, status, due_date,
       created_sim_date, resolved_sim_date
FROM notices WHERE profile_id = <student profile id> ORDER BY id;
```

One overdue notice should exist for the return; after payment it should be resolved.

### Automated tests

`php tests/run_tests.php` covers the zero surcharge on/before due date, micro/small
and regular late surcharge arithmetic, zero unpaid tax, and the explicit interest
omission. The payment/notice transaction and deduplication need a live PostgreSQL run.

### What could not be tested here

- I could not run Apache/browser checks or connect to the Laragon PostgreSQL database.
- Ask a developer to force an error after the payment insert and confirm the transaction
  leaves no payment, return status, profile status, or notice changes behind. Do not
  force this failure against a student account with practice data you want to keep.
- The exact BIR interest day-count formula was not confirmed from an official source;
  by the user's choice, M5 omits interest. Compromise penalties are also not calculated.

### Tax practice reset

| # | Step | Expected result |
|---|---|---|
| 1 | Complete a TIN application, then file one or more income/percentage returns, make a practice payment, and advance the simulated date. | The tax page lists the records; the dashboard shows the TIN and tax events. |
| 2 | On the tax page, choose **Restart tax practice** and confirm. | Tax returns, attached payments, overdue notices, and tax-related timeline events are cleared. The simulated date and tax option return to the persona defaults. |
| 3 | Open TIN registration after the reset. | The existing TIN application and issued Practice TIN remain unchanged, and TIN timeline events remain visible. |
| 4 | Open `index.php?r=tax/reset` with GET. | 405 Method not allowed. |

# Jargon glossary

- Log in as a student and choose **Glossary** in the navigation. Confirm it opens at
  `index.php?r=glossary/index` and includes explanations for registration, income tax,
  deductions and credits, deadlines, payments, penalties, notices, and simulator terms.
- Confirm the glossary is readable at a narrow/mobile window and all text is visible.
- While logged out, open `index.php?r=glossary/index`; it must redirect to login.
- While logged in as an admin, open `index.php?r=glossary/index`; it must show 403.
- Confirm the page states that examples are fictional and clarifies that Practice TINs,
  notices, payments, and receipts are not real government records.

## Dashboard next action and fast-forward tutorial

### Browser checks

| # | Setup / step | Expected result |
|---|---|---|
| 1 | Log in as a student who has not received a Practice TIN. Open the dashboard. | “Recommended next action” points to TIN registration and explains that a Practice TIN is needed before tax filing practice. |
| 2 | Save a TIN draft, then reopen the dashboard. | The recommendation offers to continue the saved application. |
| 3 | Issue the Practice TIN, then open the dashboard. | With no open notice or unpaid return, the recommendation points to Income tax. |
| 4 | Create an unpaid filed return or an open overdue notice and reopen the dashboard. | The recommendation points to the notice first when one exists; otherwise it points to review the unpaid return. The link opens the matching owned record. |
| 5 | Read “What is the usual practice path?” | The numbered steps describe persona, Practice TIN, filing, payment, and optional deadline practice. |
| 6 | Read the fast-forward instructions beside the deadline control. | They explain that the date jumps directly to the day after the next verified deadline, checks filed unpaid returns due by that date, may create overdue notices, does not create a return or payment, and records the date/event in the timeline. |
| 7 | With an unpaid return due on the next deadline, click fast-forward and accept the confirmation. | The date advances to the following day, an overdue notice is created, and the dashboard shows the new date. |
| 8 | Fast-forward again without paying, then inspect the notice list and timeline. | The simulated date advances to the next deadline boundary; the same return does not receive a duplicate notice. The timeline records each date advance. |
| 9 | Click fast-forward and cancel the confirmation. | The simulated date and timeline remain unchanged. |
| 10 | Open the public landing page and README. | Neither claims that the unimplemented mistake/recovery module is available; README identifies M5 as implemented and awaiting approval and names planned modules separately. |

### What could not be tested here

- The local Apache and PostgreSQL browser flow was unavailable in this environment.
- Dashboard recommendations were reviewed in source; walk the state-specific checks above in Laragon.

## Fast-forward requires a filed income tax return

| # | Setup / step | Expected result |
|---|---|---|
| 1 | Use a persona with no income tax return and open the dashboard. | Fast-forward is unavailable. A message says it unlocks after an income tax practice return is filed and links to income tax practice. |
| 2 | As that same student, send a POST to `index.php?r=sim/advance` before filing. | The date does not change, no timeline event is added, and a warning explains the prerequisite. |
| 3 | File only a percentage-tax practice return, then reopen the dashboard and try the POST route. | Fast-forward remains locked; a percentage-tax return alone does not count. |
| 4 | File an income tax practice return, then reopen the dashboard. | Fast-forward becomes available. A filed, paid, or amended income tax return satisfies the prerequisite. |
| 5 | Advance the date after unlocking. | Existing deadline behavior applies: the date jumps past the next verified deadline and overdue notices are created only for filed returns still unpaid and due by the new date. |

### What could not be tested here

- The service guard uses a profile-scoped PostgreSQL query. Verify the locked and unlocked states against the Laragon database using the steps above.
