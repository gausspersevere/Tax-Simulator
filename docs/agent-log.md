# Agent log

## 2026-12-06 - Add optional post-M5 schema cleanup query

### Decisions and changes

- Added `database/cleanup_after_m5.sql` to drop only `business_registrations`,
  `module_progress`, `quiz_attempts`, `quiz_questions`, `scenario_progress`,
  `scenario_steps`, and `scenarios`, which are reserved for planned M6–M7 work.
- Kept all tables used by M0–M5: users, personas, taxpayer profiles, TIN applications,
  tax returns, notices, payments, and persona events.
- Used an explicit transaction and no `CASCADE`, so an unexpected dependency causes
  PostgreSQL to stop instead of silently dropping dependent objects.
- Left `database/schema.sql` unchanged for fresh setups that need the complete schema.

### Verification

- `php tests/run_tests.php` and `git diff --check` were run; see session results.
- The SQL was not run against the Laragon database because it permanently deletes
  tables and this environment is not connected to that database. Back up first.

## 2026-12-04 - Add tax practice reset

### Decisions and changes

- Added a POST reset action on the tax page. It removes income and percentage tax
  returns, their practice payments and notices, and tax-related timeline events in one
  transaction. It restores the persona's starting simulated date and default tax
  option, and returns the profile status to TIN registered when a Practice TIN exists.
- The persona, TIN application, Practice TIN, and TIN timeline are kept. The reset
  itself is recorded as a tax timeline event.
- No schema change or database re-import is needed.

### Verification

- `php -l` passed on every changed PHP file.
- `php tests/run_tests.php` passed: 106 passed, 0 failed; `git diff --check` passed.
- Live PostgreSQL transaction and browser checks are listed in `docs/TESTING.md`.

## 2026-12-04 - Fix deadline fast-forward notice timing

### Problem and fix

- The fast-forward action stopped on the deadline date, but notice generation and
  surcharge calculation both require the simulated date to be later than the due date.
  As a result, one fast-forward did not create an overdue notice for a return due on
  that deadline.
- Fast-forward now advances to the following day. Updated the dashboard label and
  M5 manual steps to say “past” the deadline. No schema change is needed.

### Verification

- `php -l services/SimClock.php` and `php -l views/dashboard/index.php` passed.
- `php tests/run_tests.php` passed: 106 passed, 0 failed; `git diff --check` passed.
- A live PostgreSQL/browser check is still needed to verify notice creation, notice
  deduplication, and payment completion for the user's account.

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

## 2026-12-02 — M2 TIN application CRUD, checklist, simulated approval

### Decisions

- Employee personas use BIR Form 1902. Freelancers and business owners use BIR Form 1901.
- A new draft sets the profile status to `tin_pending`. Deleting the last draft returns it to `no_tin`. Submitting a complete application sets `tin_registered` and saves the Practice TIN.
- TIN approval is immediate in the simulator (the planned default). The action logs two timeline events: `tin_submitted` and `tin_approved`.
- The checklist is stored as JSONB booleans. Required/optional labels, hints, forms, timing, and fees live in `config/tax_rules.php`.
- The self-employed PHP 30 loose DST is displayed but not collected in M2. Employees have no registration fee. The old PHP 500 annual registration fee is not charged because it was removed by the EOPT Act.
- Practice TINs use the fake `SIM-###-###-###` format. The generator tries random nine-digit numbers and checks `taxpayer_profiles.practice_tin` for collisions.
- Draft create, update, delete, and submit run inside transactions. Ownership always comes from the session profile id and `findOwned()`.
- Only drafts can be edited, deleted, or submitted. Approved applications are read-only.
- No schema change was needed. The existing `tin_applications` table and partial unique index already support one active application per profile.

### Rules verified

- **Employee TIN registration:** within ten (10) days from the date of employment; BIR Form 1902 (2 originals); any government-issued ID showing name, address, and birthdate (1 photocopy); marriage contract for married female employees (if applicable); no registration fee. Employer may file through ORUS. Source: BIR Citizen's Charter (2026 Edition), pages 13–16, `https://bir-cdn.bir.gov.ph/BIR/pdf/BIR%20Citizen%27s%20Charter%20(2026%20Edition)%20final.pdf`, verified 2026-12-02.
- **Self-employed TIN registration:** register on or before the commencement of business, reckoned from the first sale or within 30 calendar days from the Mayor's Permit/PTR or DTI Certificate of Business Name Registration; BIR Form 1901 (2 originals); government-issued ID (1 photocopy); final clear sample of own invoices or BIR Printed Invoices; DTI certificate if with business name (if applicable); PHP 30 loose DST. Sources: BIR Citizen's Charter (2026 Edition), pages 23–30; BIR Checklist of Documentary Requirements (July 2025), `https://bir-cdn.bir.gov.ph/BIR/pdf/CDR%20-%202025%20(1).pdf`; BIR Form 1901 (October 2025 ENCS), `https://bir-cdn.bir.gov.ph/BIR/pdf/1901%20October%202025%20ENCS%20Final.pdf`; BIR Form 1902 (October 2025 ENCS), `https://bir-cdn.bir.gov.ph/BIR/pdf/1902%20October%202025%20(ENCS)%20Final.pdf`; verified 2026-12-02.
- **EOPT fee change:** RA 11976 took effect on 2024-01-22 and removed the PHP 500 annual registration fee. Source: BIR EOPT Act salient features, `https://bir-cdn.bir.gov.ph/BIR/pdf/flyer-eopt.pdf`, verified 2026-12-02.
- No tax rates, brackets, or penalties were added in M2.

### Problems and fixes

- `websearch` returned HTTP 402 and some BIR pages are rendered dynamically. I used the official BIR Citizen's Charter 2026 PDF directly and extracted its text instead of relying on search snippets.
- The BIR "Taxpayer's Guide on Business Registration" is a scanned PDF with no text layer. The 2026 Citizen's Charter and the July 2025 checklist provided the same requirements in readable form, so the guide was not used as the main source.
- The first version of the show page labelled unchecked optional items as "Missing" even after approval; changed the label to "Not included" for non-drafts.
- The TIN nav active check uses `is_string()` before `str_starts_with()` because `currentRoute` comes from the query string and can be an array.
- The local PostgreSQL server was not running during this session, so the schema and SQL were reviewed but not executed.

### Verification run

- `php -l` passed on all changed PHP files.
- `php tests/run_tests.php` passed: 60 passed, 0 failed (M1's 39 plus 21 M2 checks).
- Rendered `tin/index`, `tin/create`, `tin/edit`, and `tin/show` through PHP CLI with sample data; no PHP warnings or notices.
- Could not run Apache or browser checks, and could not execute the SQL against PostgreSQL because the server refused the connection.

## 2026-12-02 — M2.5 guided BIR Form 1901/1902 practice form

### Decisions

- Added a guided, on-screen practice version of BIR Forms 1901 and 1902 instead of a
  multi-request wizard. One page with section cards; answers save to
  `tin_applications.form_data` (JSONB).
- Form definitions live in `config/tax_rules.php` under `tin_registration.forms`
  (`1902` and `1901`) with labels, types, options, rules, defaults, source URLs, and
  `not_simulated` notes.
- The validator now accepts optional friendly labels per field and a new `email` rule;
  conditional fields use `required_when`.
- Form 1902 covers Part I taxpayer, Part II spouse, Part III multiple employers, Part IV
  employer. Form 1901 covers Part I taxpayer, Part II classification, Part III spouse,
  Part IV representative, Part V business.
- Business address (Form 1901 item 17) and foreign address (item 18) were added as
  practice fields; the address block is simplified to five inputs per address.
- Submit-time completeness check: the saved `form_data` must pass the form validation
  before `TinApplicationProcess::submit()` approves; a missing item gives a friendly
  message and keeps the draft.
- Old drafts keep working via `TinForm::legacyValues()` from the stored name/address.

### Field decisions from the official October 2025 ENCS forms

- Form 1902 item ranges: Part I items 5-22, Part II items 23-27, Part III item 28,
  Part IV items 30-38; BIR-filled items 1-4, 17, 37; fixed items 18-20; declaration items
  29 and 38 not simulated; employer RDO item 32 and employer contact type left out.
- Form 1901 item ranges: Part I items 6-23, Part II item 24, Part III items 25-29, Part
  IV items 30-34, Part V items 35-38; BIR-filled items 2-5, 19-20, 40; signature item 46
  not simulated; invoice tables (Part VIII), facilities (Part VI), incentives/accreditation
  (Part V items 37-38), multiple employers (Part IX), and the 0605 payment order (Part X) not
  simulated; representative items 31-33 and landline/fax contact types left out.

### Problems and fixes

- The first form definition draft grouped items too loosely; item numbers were corrected
  against the official text after re-reading the extracted PDF pages.
- The 1901 `not_simulated` note was corrected: Form 1901 item 1 (registering office) is a
  taxpayer choice, not BIR-filled, so the BIR-filled range starts at item 2.
- The practice email field is required by the real forms and validated with the new
  `email` rule, but it stays clearly labeled "(fictional)" and is never sent anywhere.

### Verification run

- `php -l` passed on every changed PHP file.
- `php tests/run_tests.php` passed: 79 passed, 0 failed (60 M2 checks plus the new M2.5
  checks: form sections, persona defaults, complete forms, conditions, labels, email, dates).
- Rendered the Form 1901 create and legacy show views through PHP CLI with sample data; no
  PHP warnings or notices.
- Ran the full create -> validate -> block -> update -> approve -> store -> read -> cleanup
  database path with a temporary student; incomplete draft was blocked on submit, complete
  draft was approved with a `SIM-` TIN, `form_data` stored the answers, profile became
  `tin_registered`, and the temporary account was deleted.
- The ALTER for `tin_applications.form_data` was applied through
  `php database/upgrade_m2_5.php`; the column was confirmed as `jsonb` with default `{}`.
- Apache was stopped during this session, so the HTTP form flow and browser checklist were
  not run. Steps are documented in `docs/TESTING.md`.

### Open questions

- Should the business address block be required for every self-employed person, or left
  optional when working from home? Current decision: required, with a hint to use the
  residence address.
- Manual database and browser steps are in `docs/TESTING.md`.
# 2026-12-02 — BaseModel and PersonaModel review

### Decisions and changes

- Confirmed `BaseModel` is abstract and provides prepared CRUD operations, plain-array
  reads, and `findOwned($id, $profileId)` with ownership enforced in SQL.
- Confirmed `PersonaModel` extends `BaseModel`, queries active preset personas, and
  returns readable taxpayer and tax-option labels.
- Added short comments describing each public and protected method. No schema or
  tax-rule changes were needed.

### Verification

- `php -l core/BaseModel.php` and `php -l models/PersonaModel.php`.
- `php tests/run_tests.php`.
- Student-to-student ownership and browser checks were not run for this model-only
  review; see the existing manual checklist in `docs/TESTING.md`.

## 2026-12-02 - M3 employee income tax

### Decisions

- Added an abstract `TaxCalculator` and `EmployeeTaxCalculator` for annual, purely
  compensation Form 1700 practice calculations.
- Taxable compensation is regular gross compensation plus 13th-month pay, less the
  portion within the PHP 90,000 combined 13th-month/other-benefit exclusion and the
  employee's mandatory contributions. Seeded persona amounts are defaults; students
  may edit the fictional practice amounts.
- The employee tax table is the graduated schedule effective 2023-01-01. Withholding
  is credited against tax due; negative payable is shown as overpayment.
- Substituted filing has multiple applicable conditions, including purely compensation
  income, one Philippine employer, correct withholding, employer certificates, and
  spouse conditions where applicable. The simulator allows the Form 1700 learning
  exercise and explains the distinction.
- Tax year defaults to the simulated calendar year; the existing April 15 following
  year deadline is reused. The existing `tax_returns` schema needs no migration.

### Rules verified

- Graduated brackets effective 2023-01-01 and Form 1700 annual calculation/rounding:
  BIR Form 1700 (January 2018 ENCS),
  `https://bir-cdn.bir.gov.ph/local/pdf/1700%20Jan%202018%20ENCS%20v6.pdf`, checked
  2026-12-02.
- Compensation exclusions including employee SSS/GSIS, PhilHealth, Pag-IBIG and union
  dues; PHP 90,000 aggregate 13th-month/other-benefit cap: BIR digest of RR 8-2018,
  `https://bir-cdn.bir.gov.ph/local/pdf/Digest%20RR%208-2018_copy.pdf`, checked
  2026-12-02.
- Substituted filing: BIR RR 11-2018,
  `https://bir-cdn.bir.gov.ph/local/pdf/RR%20No.%2011-2018.pdf`, checked 2026-12-02.
- Source URLs, effective date, and verification date are recorded in
  `config/tax_rules.php`.

### Verification

- Added hand-calculated calculator checks for zero, lower, middle, and high brackets,
  benefit cap, mandatory contributions, withholding, and rule provenance.
- `php -l` passed on every changed PHP file.
- `php tests/run_tests.php` passed: 91 passed, 0 failed.
- `git diff --check` passed.
- Browser and live database flow remain for manual Laragon checking; Apache and PostgreSQL were not run.

## 2026-12-02 - Expandable income term explanations

### Decisions

- Added native HTML `<details>` disclosures beneath income fields and calculation terms
  on the employee Form 1700 input, preview, return list, and filed result pages.
- Explanations follow the existing `EmployeeTaxCalculator` arithmetic: withheld tax is
  credited against tax due, taxable income is compensation after the simulator's
  exemptions and contributions, and a negative balance is shown as overpayment.
- No new classes, routes, tax rules, or database fields were needed. Native browser
  disclosures work without a script.

### Verification

- Added a manual browser checklist for every affected page and keyboard operation to
  `docs/TESTING.md`.
- `php -l` passed on all four changed tax view files.
- `php tests/run_tests.php` passed: 91 passed, 0 failed.
- `git diff --check` passed.
- Browser appearance and keyboard behavior require the user's Laragon check.

## 2026-12-03 - Separate TIN and income tax dashboard statuses

### Decisions

- Replaced the dashboard's single profile status badge with two independent displays:
  TIN registration and income tax return status.
- TIN status is derived from the profile's Practice TIN and its active owned application.
  Income tax status comes from an income return for the simulated tax year, scoped to
  the current profile; when none exists, the dashboard says it is not filed for that year.
- This avoids changing the overloaded profile status column or database schema.

### Verification

- Added a manual dashboard checklist for the independent TIN and income tax status
  transitions and student ownership in `docs/TESTING.md`.
- `php -l` passed on the changed PHP files.
- `php tests/run_tests.php` passed: 91 passed, 0 failed.
- `git diff --check` passed.
- Live profile and return states need browser testing against the user's Laragon database.

## 2026-12-03 - M2 through M3 approval

- The user approved M2, M2.5, and M3. Updated their status in `docs/PLAN.md`.

## 2026-12-03 - M4 freelancer tax

### Decisions

- Added self-employed graduated and 8% income-tax calculations, quarterly 1701Q
  filings, annual 1701-MS reconciliation, and 2551Q percentage tax for graduated
  non-VAT personas. Existing PostgreSQL columns were sufficient; schema is unchanged.
- Quarterly income tax uses cumulative taxable income, saved prior-quarter returns,
  and credits withholding from prior and current quarters. Earlier payment amounts
  remain manually entered because payment posting is M5.
- The graduated practice path uses 40% OSD. Itemized deductions and the automatic
  switch required when income crosses the 8% threshold are not simulated; an
  ineligible 8% computation is blocked with an explanation.
- The 8% option can be selected only by May 15 in the simulated first-quarter year
  and locks after the first income or percentage return. Percentage tax is blocked
  for 8% and VAT personas.
- Rule values and form guidance were checked against official BIR Form 1701Q,
  RMC 32-2018, the 1701-MS guide and RMC 20-2026, RMC 3-2024 Annex A, and RMC
  79-2023. Source URLs, effective dates, and verification date are in
  `config/tax_rules.php`.

### Verification

- Added calculator tests for the 8% reduction, graduated OSD/bracket arithmetic,
  withholding/payment credits, and 3% percentage tax.
- No schema change or re-import is required. Full browser/database flow still needs
  the Laragon manual checks in `docs/TESTING.md`.

## 2026-12-03 - M4 approval

- The user approved M4. Updated its status in `docs/PLAN.md`.
- The user plans to give final adjustments after M5; record those when provided and
  do not treat them as a change request for M4 now.

## 2026-12-03 - M5 payments, penalties, and notices

### Decisions

- Reused the complete M0 `payments` and `notices` tables; no schema change is needed.
- Added full-balance fictional practice payments only. Partial payments, overpayments,
  real bank connections, and actual money movement are out of scope.
- Apply the verified late surcharge: 25% for regular taxpayers and 10% for covered
  micro/small personas. The simulator classifies employee personas as regular and
  self-employed personas by the preset annual sales threshold.
- The user chose to omit interest because the official sources verified annual rates
  but the official day-count formula was not located. The UI and rules config state
  that interest is omitted. Compromise penalties are not calculated because they are
  not an automatic surcharge and depend on applicable violations/compromise.
- Late filing logs its surcharge in the timeline and creates an overdue notice. A
  later fast-forward creates one notice per still-unpaid overdue return. Notice
  generation is in the same transaction as fast-forward or late filing.
- Payment is all-or-nothing: save payment, mark return paid, resolve its notice, update
  the profile, and add a timeline event in one transaction.

### Rule sources

- Regular late surcharge: BIR penalties page, `https://www.bir.gov.ph/penalties?q=penalties`;
  NIRC Section 248 as amended by RA 11976. Effective 2024-01-22 for the covered current
  rules; verified 2026-12-03.
- Micro/small 10% surcharge and gross sales categories: BIR Form 1701-MS guidance in
  RMC 34-2025 Annex A, `https://bir-cdn.bir.gov.ph/BIR/pdf/RMC%20No.%2034-2025%20Annex%20A.pdf`;
  EOPT RR 6-2024, `https://bir-cdn.bir.gov.ph/BIR/pdf/RR%206-2024%20%28final%29.pdf`;
  verified 2026-12-03.
- Official 6% underlying legal rate (recorded as context but not calculated): BSP
  Circular 799, `https://www.bsp.gov.ph/Regulations/Issuances/2013/c799.pdf`, effective
  2013-07-01; RA 10963 Section 249, `https://lawphil.net/statutes/repacts/ra2017/ra_10963_2017.html`,
  effective 2018-01-01; BIR Form 1701-MS guidance gives the reduced micro/small annual
  interest rate as 6%. Verified 2026-12-03. The simulator omits interest by user choice.
- BIR payment channel guidance was reviewed at `https://www.bir.gov.ph/ePay`; app payment
  methods are fictional learning choices only.

### Verification

- Added hand-calculated surcharge tests and explicit checks that interest is disabled.
- No schema re-import is required. Browser checks, PostgreSQL ownership, notice
  deduplication, and forced rollback still require the Laragon checklist in
  `docs/TESTING.md`.
- The user plans final adjustments after M5 and will provide those after this milestone.

## 2026-12-03 - Require TIN registration before tax filing

### Decisions

- Require an issued Practice TIN before employee, freelancer, annual income-tax, or
  percentage-tax forms can be prepared, previewed, or filed.
- The tax index explains the prerequisite and links to the TIN registration page; direct
  GET/POST route access is also checked server-side, and both filing processes enforce it.
- Existing filed returns remain available to view. No schema change is needed because
  `taxpayer_profiles.practice_tin` already records whether a Practice TIN was issued.

### Rule source

- BIR Form 1902 registration timing: `https://www.bir.gov.ph/bir-forms?idTag=BIR1902`;
  the current BIR page says registration is due within 10 days from employment or
  before tax payment or filing a return. BIR Form 1701 instructions:
  `https://efps.bir.gov.ph/EFPSWeb_war/forms2013Version/1701/includes/1701_help.html`;
  and Form 1701-MS instructions:
  `https://bir-cdn.bir.gov.ph/BIR/pdf/1701-MS%20Guide%20August%202024%20ENCS_Final.pdf`
  direct taxpayers without a TIN to apply before filing. Verified 2026-12-03. The
  cited pages do not state a separate effective date for this requirement.

### Verification

- Added Laragon checks for an unregistered employee being blocked from form, preview,
  and file routes, followed by successful access after Practice TIN issuance. The same
  prerequisite is noted for M4 freelancer filing. No database re-import is required.
## 2026-12-04 - Student jargon glossary

### Decisions and changes

- Added a student-only glossary page with plain-language definitions for the terms in
  the current TIN registration, income tax, payment, notice, and dashboard flows.
- Added a Glossary navigation link and a GET route protected by the student access check.
- Definitions clarify the simulator's limits: Practice TINs, notices, and payment
  receipts are fictional; interest and compromise penalties are not calculated.
- No schema, model, tax calculation, or tax-rule changes were needed.

### Verification

- `php -l` passed for the new controller, new view, route table, and shared header.
- `php tests/run_tests.php` passed: 106 passed, 0 failed.
- Logged-out/admin access and mobile layout checks are documented in `docs/TESTING.md`;
  they still require a Laragon browser check.

## 2026-12-04 - Tagalog translations for existing tax explanations

### Decisions and changes

- Added Tagalog translations beside the existing English term explanations on the
  employee form and preview, freelancer form and preview, tax return list, and filed
  return page.
- Kept the work limited to existing tax explanations. The separate site glossary and
  non-tax pages were not changed.
- No route, class, database, tax calculation, or tax-rule changes were needed.

### Verification

- `php -l` passed on every changed PHP view.
- `php tests/run_tests.php` passed.
- Added a manual Laragon checklist to `docs/TESTING.md`; visual review of the Tagalog
  text and all tax disclosures remains for the user because the browser was not run.

## 2026-12-04 - Extend Tagalog explanations to tax options and glossary

### Decisions and changes

- Added Tagalog translations for the graduated-rate and 8% option explanations.
- Added Tagalog translations beneath every definition in the student glossary.
- Left glossary headings, general page text, tax rules, and calculations unchanged.
- No route, class, or database changes were needed.

### Verification

- `php -l` passed on the changed PHP views.
- `php tests/run_tests.php` passed.
- Updated the Laragon checklist to confirm option explanations and every glossary term
  appear in both English and Tagalog. Browser review remains for the user.

## 2026-12-04 - Italicize Tagalog translations

### Decisions and changes

- Wrapped all Tagalog translation text in italic markup across tax explanations, tax
  option descriptions, and all glossary definitions.
- Kept the “Tagalog:” label bold and outside the italic text.
- No route, class, database, calculation, or tax-rule changes were needed.

### Verification

- Updated the manual checklist to verify the italic styling in Laragon.
- PHP syntax and automated test results are recorded after the change.

## 2026-12-06 - Dashboard guidance and fast-forward tutorial

### Decisions and changes

- Added a dashboard recommendation based on the student's current records: finish TIN
  registration, review a notice, review an unpaid return, or continue to income tax practice.
- Added the usual practice sequence and a visible fast-forward walkthrough. It explains
  the jump to the day after the next deadline, overdue-notice behavior for filed unpaid
  returns, duplicate prevention, timeline recording, and that no filing/payment happens.
- Added a confirmation before the simulated date advances.
- Updated the landing page to remove the not-yet-built mistake/recovery feature claim and
  corrected the README's stale M2 status and feature list.
- No tax rules, calculations, schema, or migration changed.

### Verification

- PHP lint and calculator/validator checks are recorded after implementation.
- Added state-specific dashboard, fast-forward, and public feature-claim checks to
  `docs/TESTING.md`. Browser checks still require Laragon because the local app was not
  reachable from this environment.

## 2026-12-06 - Require an income tax return before fast-forward

### Decisions and changes

- Hide the fast-forward form and explain the prerequisite until the profile has a filed
  income tax return. Filed, paid, and amended income returns count; percentage returns
  alone do not.
- Enforce the same rule in `SimClock` before it starts a transaction, so a direct POST
  cannot move the simulated date around the dashboard control.
- No tax rules, calculations, schema, or migrations changed.

### Verification

- PHP lint and the automated test suite are recorded after the change.
- Added manual checks for the locked state, percentage-only state, successful income
  filing unlock, and server-side POST guard. These require the Laragon browser/database.
