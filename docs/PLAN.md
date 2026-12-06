# Practice Tax Simulator — Full Project Plan

**Status:** M2, M2.5, M3, and M4 implemented and approved; M5 implemented and awaiting approval.
**Last updated:** 2026-12-06

## Optional database cleanup after M5 (2026-12-06)

- Added `database/cleanup_after_m5.sql` to remove the seven tables reserved for M6–M7
  from an existing local database when the project is being kept at M5.
- The script preserves the M0–M5 tables. It is separate from `schema.sql`, which still
  creates the complete planned schema for a fresh setup.
- Back up the database before running the cleanup because it permanently deletes data
  in those future-feature tables.

## Dashboard guidance and fast-forward tutorial (2026-12-06)

- Added a recommended next action based on the student's current Practice TIN, draft,
  notice, and unpaid-return state.
- Added a short overview of the usual practice sequence and a step-by-step explanation
  of how fast-forward changes the simulated date and handles overdue returns.
- Updated public feature text and README implementation status to match M5; learning
  modules that are still planned are no longer presented as available.
- No tax calculations, deadlines, schema, or database migrations changed.
- Manual checks are listed in `docs/TESTING.md`.

## Require an income tax filing before fast-forward (2026-12-06)

- Fast-forward is unavailable until the current profile has at least one income tax
  practice return in filed, paid, or amended status. A percentage-tax-only return does
  not satisfy the prerequisite.
- Enforce the prerequisite in `SimClock` as well as the dashboard so a direct POST
  cannot advance the date early.
- No tax calculations, deadlines, schema, or migrations changed.
- Added the locked/unlocked states to the dashboard tutorial and manual browser checklist.

## Tagalog translations for existing tax explanations (2026-12-04)

- Added Tagalog text alongside the existing English term explanations on employee and
  freelancer tax forms, previews, return list, and filed return page.
- Added Tagalog explanations for the graduated-rate and 8% options and every glossary
  term definition. Other non-tax content remains unchanged.
- Italicized the Tagalog text while keeping each “Tagalog:” label bold.
- No new classes, routes, tax rules, or database fields were needed; no re-import is
  required. Manual browser checks are listed in `docs/TESTING.md`.

## Student jargon explanations (2026-12-04)

- Added a student-only glossary covering terms used in the current registration, tax,
  payment, notice, and dashboard flows, with a navigation link available to students.
- No database schema changes or tax-rule changes were needed.
- PHP syntax and calculator/validator tests passed. Manual access and responsive display
  checks are listed in `docs/TESTING.md` and still need a Laragon browser check.

## Model foundation review (2026-12-02)

- `core/BaseModel.php` provides prepared CRUD queries, plain-array reads, and
  `findOwned()` with both row id and profile id in the SQL predicate.
- `models/PersonaModel.php` extends `BaseModel` and exposes active persona queries
  plus readable labels. No schema or route changes are needed.
- Verification for this review: `php -l` on both model files and
  `php tests/run_tests.php`. Manual database ownership checks remain part of the
  M1/M2 browser checklist in `docs/TESTING.md`.

## 1. Current state

- `AGENTS.md` has been read in full.
- M0 foundation is implemented: auth, roles, guarded routes, layout, schema, and docs.
- M1 services, models, persona flow, dashboard, and simulated date are implemented.
- M2 TIN application CRUD, checklist, simulated approval, and Practice TIN issuance are implemented.
- M2 uses the existing `tin_applications`, `taxpayer_profiles`, and `persona_events` tables. No schema change is required.
- M2.5 adds one column, `tin_applications.form_data` (JSONB) for the guided practice form answers. Existing drafts keep working; run `database/upgrade_m2_5.php` on an existing database.
- Git is local only; the latest milestone is committed on `master` after final checks.
- PHP 8.2.12 is on PATH; `pdo_pgsql` and `pgsql` are enabled.
- `psql` is not on PATH, but exists at `C:\laragon\bin\postgresql\postgresql\bin\psql.exe`.
- Apache and PostgreSQL are run by the user. I will never start or stop them.
- I can run PHP CLI checks. Browser checks will be listed for the user, or I can use `Invoke-WebRequest` if the local URL and a test account are provided.

### 1.1 Milestone status

| Milestone | Status |
|---|---|
| M0 — Setup, core, auth, layout, schema | **Implemented** |
| M1 — Personas, dashboard, timeline, simulated date | **Implemented** |
| M2 — TIN application CRUD, checklist, approval | **Implemented — approved** |
| M2.5 — Guided BIR Form 1901/1902 practice form | **Implemented — approved** |
| M3 — Employee income tax | **Implemented — approved** |
| M4 — Freelancer tax | **Implemented — approved** |
| M5 — Payments, penalties, notices | **Implemented — awaiting approval** |
| M6A — Mistake/recovery cases | Planned |
| M6B — Expansion module | Planned |
| M7A — Scenario mode | Planned |
| M7B — Quizzes and progress | Planned |
| M8 — Admin pages, cleanup, docs, demo data | Planned |

### M5 follow-up (2026-12-04)

- Fixed fast-forward so it advances to the day after the next verified deadline. An
  unpaid return due on that deadline is now overdue immediately, so the notice and
  late payment surcharge can be exercised with one fast-forward.
- Updated the dashboard wording and M5 manual checklist to match this behavior.
- No schema change or database re-import is required.
- Added a tax practice reset that removes tax returns, related practice payments and
  notices, and tax timeline events; it restores the persona start date and default
  tax option while preserving the persona, TIN application, Practice TIN, and TIN
  timeline. No schema change or database re-import is required.

## 2. Suggested changes to the milestone list

| # | Suggestion | Reason |
|---|---|---|
| 1 | Create the **complete schema in M0** (recommended) | Avoids six re-imports and foreign-key rework; later milestones only add seed data and UI. If you prefer incremental schema, I will add tables per milestone and clearly say when to re-import. |
| 2 | Split **M6** into **M6A Mistake/recovery** and **M6B Expansion module** | Two unrelated feature sets; each needs content, UI, and review. |
| 3 | Split **M7** into **M7A Scenario mode** and **M7B Quizzes/progress** | Scenario engine and quiz/progress are independent and easier to review separately. |
| 4 | Build learning aids (tooltips, checklists, guidance) inside M2–M5, not at M8 | They belong with each form. M8 only audits consistency. |
| 5 | Add `DeadlineCalculator` in M1 | `SimClock` needs real deadlines from the start; M3/M4/M5 reuse it. |
| 6 | Include **percentage tax** in M4 if verified | A graduated/non-VAT freelancer also has percentage tax; omitting it teaches a wrong process. If you want less scope, we state it as a limitation. |
| 7 | One taxpayer profile per user, with a confirmed “Change persona” reset | Simpler ownership and progress; no profile switcher. |
| 8 | Auto-approve a TIN application on submit (simulated) | Simple, shows the full effect immediately. A separate “simulate approval” button is possible but adds a step. |
| 9 | Keep all personas **non-VAT** (recommended) | VAT is outside the requested scope; 8% vs graduated is already complex. State this limitation. |
| 10 | Use two review checkpoints inside M0 | M0 is the largest foundation; check core/auth/router before schema/seed/docs. |

### 2.1 Safe stop points

Every milestone must end runnable. Never leave a half-built feature visible. Only add routes and navigation links for features that are finished.

| Stop after | Working demo | Notes |
|---|---|---|
| M0 | Register, login, logout, roles, guarded routes, layout | Auth skeleton only; not enough to showcase |
| M1 | Persona picker, dashboard, timeline, simulated date | Simulation shell; no tax process yet |
| M2 | TIN application CRUD, checklist, approval, Practice TIN | Good TIN-registration demo |
| M3 | Employee tax calculator and filing | **Smallest strong demo** |
| M4 | Freelancer 8% vs graduated, quarterly/annual | Strong and broader |
| M5 | Payments, penalties, notices, late filing | **Full core loop** |
| M6A | Mistake/recovery lessons | Adds learning value |
| M6B | Business registration | Optional expansion |
| M7A | Scenario mode | Capstone-level feature |
| M7B | Quizzes and progress | Capstone-level feature |
| M8 | Admin pages, cleanup, docs, demo data | Polished submission |

Recommended targets:

- **M0–M2:** solid TIN-registration project; no tax computation.
- **M0–M3:** safest minimum for a tax simulator.
- **M0–M5:** best school-project target; the core loop is complete.
- **M0–M8:** capstone scope, especially for a team.

If time runs out mid-milestone, remove the incomplete UI/routes and finish at the previous boundary. A smaller complete project is better than a larger broken one. Update `README.md` and this file with what is implemented and what is planned.

## 3. Architecture and OOP rules

### 3.1 Request flow

1. `index.php` loads config, `core/helpers.php` (`e()` only), core classes, and `config/routes.php`.
2. `Session` starts; `Database` connects lazily; `Auth` is created; `Router` receives routes, `Auth`, `Session`, `View`.
3. `Router::dispatch()` checks route, HTTP method, and access level, then requires the controller file and calls the method.
4. Controller creates models/services, validates input, calls a process/service, then renders or redirects.
5. `FilingProcess` subclasses wrap multi-table changes in `Database::begin()` / `commit()` / `rollback()`.
6. `View` renders the page inside `views/layout/header.php` and `footer.php`.

### 3.2 Class map

**Core**

| Class | Type | Responsibility |
|---|---|---|
| `Database` | concrete, single connection | Private PDO; `connection()`, `begin()`, `commit()`, `rollback()`. |
| `Router` | concrete | Route lookup, GET/POST check, access check, controller call, 403/404/405. |
| `Session` | concrete | Start, regenerate, flash messages, get/set, destroy. |
| `Auth` | concrete | Login/logout, current user, role checks, session user. |
| `Validator` | concrete | Field rules, errors, old input support. |
| `View` | concrete | Render template inside layout; no SQL. |
| `BaseController` | **abstract** | `render()`, `redirect()` (always exits), `flash()`, input helpers, `currentProfile()`, `notFound()`. |
| `BaseModel` | **abstract** | `find`, `all`, `insert`, `update`, `delete`, `findOwned`; abstract `tableName()`; protected query helpers. |
| `e()` | one helper function | Escapes output in views. |

**Controllers — all extend `BaseController`:** `HomeController`, `AuthController`, `DashboardController`, `PersonaController`, `TinController`, `TaxReturnController`, `PaymentController`, `NoticeController`, `MistakeController`, `BusinessRegistrationController`, `ScenarioController`, `QuizController`, `ProgressController`, `AdminController`.

**Models — all extend `BaseModel`:** `UserModel`, `PersonaModel`, `TaxpayerProfileModel`, `TinApplicationModel`, `TaxReturnModel`, `PaymentModel`, `NoticeModel`, `PersonaEventModel`, `ScenarioModel`, `ScenarioStepModel`, `ScenarioProgressModel`, `QuizQuestionModel`, `QuizAttemptModel`, `ModuleProgressModel`, `BusinessRegistrationModel`.

**Services**

| Class | Type | Responsibility |
|---|---|---|
| `TaxRules` | concrete | Loads `config/tax_rules.php`; exposes rules, sources, effective dates, verified date. |
| `TaxCalculator` | **abstract** | Abstract `computeTax(array $input): array`; returns a breakdown. |
| `EmployeeTaxCalculator` | extends `TaxCalculator` | Employee income tax. |
| `FreelancerTaxCalculator` | extends `TaxCalculator` | Graduated vs 8% for freelancers/sole proprietors. |
| `PercentageTaxCalculator` | extends `TaxCalculator` | Percentage tax, if included. |
| `PenaltyCalculator` | concrete | Surcharge, interest, compromise/EOPT rules as verified. |
| `DeadlineCalculator` | concrete | Next deadline and due date for a form/persona. |
| `SimClock` | concrete | Reads/advances the profile’s simulated date; logs an event. |
| `EventLogger` | concrete | Inserts `persona_events`; called inside transactions. |
| `TinGenerator` | concrete | Generates unique `SIM-...` Practice TINs. |
| `FilingProcess` | **abstract** | Abstract `submit(array $input): array`; transaction + persona effect. |
| `TinApplicationProcess` | extends `FilingProcess` | Submit/approve TIN application, issue TIN. |
| `TaxReturnProcess` | extends `FilingProcess` | File income/percentage return, update profile, late effects later. |
| `PaymentProcess` | extends `FilingProcess` | Post payment, update return/notice/profile. |
| `BusinessRegistrationProcess` | extends `FilingProcess` | Expansion module steps. |
| `NoticeService` | concrete | Create/deduplicate notices from overdue returns. |
| `ScenarioService` | concrete | Derive scenario step completion from events. |
| `QuizService` | concrete | Score quiz, save attempt, update best score. |
| `ProgressService` | concrete | Derive module status from events and quiz results. |

### 3.3 Polymorphism and composition

- Controllers choose `new EmployeeTaxCalculator(...)` or `new FreelancerTaxCalculator(...)`, then call `computeTax()` without caring which subclass they hold.
- Controllers choose `new TinApplicationProcess(...)`, `new TaxReturnProcess(...)`, or `new PaymentProcess(...)`, then call `submit()` without caring which subclass they hold.
- Controllers create their models; services receive models through constructors. No globals, no DI container, no repository layer.
- No interfaces are needed; abstract classes cover the shared behavior.

## 4. Database plan

**Recommended:** complete schema in M0. Only `users` is used in M0; later milestones use the rest. `schema.sql` remains the single source of truth. If a table changes, I will say “re-import the database.”

| Table | Key fields / constraints |
|---|---|
| `users` | `id`, `username` unique, `password_hash`, `role` CHECK student/admin, `last_login_at`, `created_at`. No email. |
| `personas` | `id`, `slug` unique, `name`, `taxpayer_type` CHECK employee/freelancer/business_owner, preset income/expenses/contributions/withholding/13th month, `is_vat_registered`, `default_tax_option`, `is_active`, `created_at`. |
| `taxpayer_profiles` | `id`, `user_id` unique FK, `persona_id` FK, `practice_tin` unique nullable CHECK `SIM-%`, `status` CHECK no_tin/tin_pending/tin_registered/tax_filed/tax_paid/delinquent, `tax_option` CHECK graduated/eight_percent nullable, `sim_date` DATE, timestamps. |
| `tin_applications` | `id`, `profile_id` FK, `application_type` CHECK employee/self_employed, `form_type`, `status` CHECK draft/submitted/approved/rejected, applicant snapshot fields, `requirements` JSONB, `submitted_sim_date`, `approved_sim_date`, `rejection_reason`, `issued_tin`, timestamps. Partial unique index for one active draft/submitted application per profile. |
| `tax_returns` | `id`, `profile_id`, `tax_year`, `period_type` CHECK annual/quarterly, `quarter` (0 = annual), `form_type`, `tax_type` CHECK income/percentage, `tax_option`, income/deduction/tax/credit/amount fields `NUMERIC(14,2)`, `status` CHECK draft/filed/paid/amended, `due_date`, `filed_sim_date`, timestamps. Unique `(profile_id, tax_year, quarter, form_type)`. |
| `payments` | `id`, `profile_id`, `tax_return_id` nullable, `notice_id` nullable, principal/surcharge/interest/total `NUMERIC(14,2)`, `payment_date`, `method`, `reference_no` unique, `status`, `created_at`; CHECK one target is set. |
| `notices` | `id`, `profile_id`, `notice_type`, `title`, `message`, `status` CHECK unread/read/resolved, `due_date`, `tax_return_id` nullable, `created_sim_date`, `resolved_sim_date`. |
| `persona_events` | `id`, `profile_id`, `event_type`, `details`, `sim_date`, `created_at`; index on profile/date. |
| `scenarios` | `id`, `slug` unique, `persona_type`, `title`, `description`, `is_active`. |
| `scenario_steps` | `id`, `scenario_id`, `step_no`, `title`, `instructions`, `required_event_type`, `action_route`; unique `(scenario_id, step_no)`. |
| `scenario_progress` | `id`, `profile_id`, `scenario_id`, `started_sim_date`, `completed_sim_date`; unique `(profile_id, scenario_id)`. |
| `quiz_questions` | `id`, `slug` unique, `module`, `question`, `choices` JSONB, `correct_index`, `explanation`, `source_url`, `is_active`. |
| `quiz_attempts` | `id`, `profile_id`, `module`, `score`, `total`, `answers` JSONB, `sim_date`, `attempted_at`. |
| `module_progress` | `id`, `profile_id`, `module`, `best_score`, `attempts`, `status` CHECK not_started/in_progress/completed, `completed_at`; unique `(profile_id, module)`. |
| `business_registrations` | `id`, `profile_id`, `business_name`, `business_type`, step dates (DTI/barangay/mayor/BIR), `status`, `started_sim_date`, `completed_sim_date`; only if business registration is chosen. |

**Rules:** identity primary keys, foreign keys, CHECK constraints on every status, `NUMERIC(14,2)` for money, `DATE` for simulated dates, `TIMESTAMP DEFAULT NOW()` for real timestamps. Seed uses stable slugs and `ON CONFLICT DO NOTHING` so it can be re-run.

## 5. Domain facts to verify before coding

I will not use any rate, bracket, deadline, penalty percentage, or form requirement from memory. Each fact goes into `config/tax_rules.php` with source URL, effective date, and verified date, and the UI shows “Rules last verified: …”.

| ID | Fact to verify | Used in | Official sources |
|---|---|---|---|
| D1 | TIN registration forms, requirements, documents, fees, employee vs self-employed path, TIN issuance | M2 | BIR Registration page; BIR Citizen’s Charter; current TIN forms and instructions; BIR Revenue Regulations |
| D2 | Employee income tax: graduated table, 13th-month treatment, mandatory contributions, withholding, substituted filing, annual form, deadline | M3 | BIR Tax Code; TRAIN (RA 10963); BIR form instructions; BIR Tax Calendar; Official Gazette |
| D3 | Freelancer/sole proprietor: 8% eligibility, election rules, deduction rules, quarterly/annual computation, creditable withholding, prior payments | M4 | BIR Tax Code; TRAIN; EOPT (RA 11976); BIR forms and instructions; BIR Tax Calendar |
| D4 | Percentage tax and VAT threshold; whether personas can stay non-VAT | M4 | BIR Tax Code; BIR revenue issuances; BIR Tax Calendar |
| D5 | Filing/payment deadlines for the chosen tax year, including EOPT changes and weekend/holiday rules | M1, M3–M5 | BIR Tax Calendar; BIR revenue issuances; Official Gazette |
| D6 | Penalties: surcharge, interest, compromise penalty, delinquency, EOPT reduced rates for micro/small taxpayers, computation method | M5 | BIR Tax Code Sections on penalties; EOPT; BIR implementing rules |
| D7 | Payment channels, posting, receipts, partial/overpayment rules (simplified) | M5 | BIR payment options; BIR Citizen’s Charter |
| D8 | Notice types, meaning, response periods, consequences | M5 | BIR notices/assessment pages; BIR Tax Code |
| D9 | Business registration: DTI name registration, LGU permits, BIR registration, order, fees, timelines | M6B | DTI official site; BIR; chosen LGU official site or generic “varies by LGU” note |
| D10 | Contribution rates/ceilings if contributions module is chosen instead | M6B | SSS, PhilHealth, Pag-IBIG official sites |
| D11 | Tax year/effectivity dates and current form versions | All | BIR; Official Gazette; DOF |
| D12 | Quiz answers and explanations | M7B | Derived from verified rules above; each question cites its source |

**Sources I will use:** `bir.gov.ph` (Tax Code, revenue issuances, forms, tax calendar, Citizen’s Charter), `officialgazette.gov.ph` (RA 8424, RA 10963, RA 11976, RA 11534 as needed), `dof.gov.ph`, `dti.gov.ph`, and `sss.gov.ph` / `philhealth.gov.ph` / `pagibigfund.gov.ph` only if contributions are chosen. No blogs, review sites, or consultancies. If a fact cannot be verified officially, I stop and ask.

**`config/tax_rules.php` format:** each group has `source_url`, `effective_from`, `verified_on`, `notes`, and values. `TaxRules` loads it; a test fails if a group lacks provenance. `meta.tax_year` and `meta.verified_on` drive the UI badge.

## 6. Milestones

### M0 — Setup, core, auth, layout, schema

**Goal:** A runnable skeleton with registration, login, logout, guarded routes, errors, layout banner, and the full schema.

**Build:** folder structure; `config/config.php` with DB settings/app constants; `config/routes.php`; `config/tax_rules.php` skeleton; all core classes; `UserModel`; `AuthController`, `HomeController`, placeholder `DashboardController`, placeholder `AdminController`; layout header/footer; error pages; Bootstrap local assets; `database/schema.sql`, `database/seed.sql`, `database/create_admin.php`; `tests/run_tests.php` with `TestRunner`; README, PLAN, agent-log, TESTING; `.gitignore`.

**Tables:** all tables created (recommended); only `users` used.

**Routes:** `home` GET public; `register` GET + `register/store` POST public; `login` GET + `login/attempt` POST public; `logout` POST any; `dashboard` GET student placeholder; `admin/dashboard` GET admin placeholder.

**How to check:** import schema/seed; run `php database/create_admin.php <username> <password>`; log in as admin; register a student; log out; open `index.php?r=dashboard` logged out → login redirect; student opens `admin/dashboard` → 403; GET `index.php?r=logout` → 405; duplicate username → friendly error; refresh after register/login → no duplicate.

**Tests:** `php -l` on all PHP files; `php tests/run_tests.php` (Validator, `e()`); confirm `password_hash` in DB, not plain text.

**Risks:** M0 is large (two checkpoints); DB credentials unknown; Bootstrap assets must be downloaded once; no CSRF (accepted); DB re-imports wipe test data.

### M1 — Personas, dashboard, timeline, simulated date

**Goal:** Student picks a preset persona, gets a profile and dashboard, and can fast-forward the simulated date.

**Build:** `PersonaController`, `DashboardController`; `PersonaModel`, `TaxpayerProfileModel`, `PersonaEventModel`; `SimClock`, `EventLogger`, `DeadlineCalculator`; persona picker/dashboard views; seed 3 personas (employee, freelancer, business owner) with fictional data; nav updates.

**Tables:** `personas`, `taxpayer_profiles`, `persona_events`. Seed personas.

**Routes:** `persona/index` GET student; `persona/select` POST student; `persona/reset` POST student; `dashboard` GET student; `sim/advance` POST student.

**How to check:** pick each persona → profile created, dashboard shows persona, status “no TIN,” sim date, timeline event; fast-forward → date advances to the next verified deadline and a `date_advanced` event appears; change persona with confirm → old data removed, new profile starts clean; refresh after select/advance → no duplicate.

**Tests:** `DeadlineCalculator` with fixed dates and expected next deadlines; `SimClock` logic if separated from DB; manual ownership check (profile id only from session).

**Risks:** deadline rules (verify at M1); persona reset deletes progress; one-profile-per-user decision; timezone/date math.

### M2 — TIN application CRUD, checklist, approval, Practice TIN

**Goal:** Full CRUD for TIN applications, employee vs self-employed paths, requirements checklist, simulated approval, and `SIM-` TIN issuance.

**Build:** `TinController`; `TinApplicationModel`; `FilingProcess` (abstract) + `TinApplicationProcess`; `TinGenerator`; TIN views (index/create/edit/show); checklist and tooltips; seed/requirements from verified rules; `TinApplicationProcess` validates checklist, approves, updates profile, logs events.

**Tables:** `tin_applications`, `taxpayer_profiles`, `persona_events`, `personas` (snapshot).

**Routes:** `tin/index` GET; `tin/create` GET; `tin/store` POST; `tin/show` GET; `tin/edit` GET; `tin/update` POST; `tin/delete` POST; `tin/submit` POST. All student.

**How to check:** create draft → edit → delete (only drafts); submit with missing checklist item → errors, no TIN; submit complete → approved, Practice TIN issued, dashboard/timeline updated; edit/delete approved → blocked; duplicate active application → blocked; student A opens B’s application id → 404; refresh after submit → no duplicate.

**Tests:** `TinGenerator` format `SIM-…` and uniqueness behavior; requirement/checklist validation; `php -l` and manual ownership.

**Risks:** current forms/requirements may have changed under EOPT; checklist simplification; auto-approval realism; TIN uniqueness retry.

**Status (2026-12-02):** Implemented. Employees use BIR Form 1902; freelancers and business owners use BIR Form 1901. A draft can be edited or deleted, and a complete draft is approved immediately with a fake `SIM-` Practice TIN. The self-employed PHP 30 loose DST and the employee no-fee rule are shown but not collected. No schema change was needed.

### M2.5 — Guided BIR Form 1901/1902 practice form

**Goal:** Turn the plain TIN application form into a fuller on-screen practice-form simulator based on the official BIR Forms 1901 and 1902 (October 2025 ENCS).

**Build:** `services/TinForm.php` loads the form definitions from `config/tax_rules.php`; controls sections, fields, defaults, validation, saved answers, derived name/address, and sales brackets. `TinController` uses the practice form for create/edit/store/update; `TinApplicationProcess::submit()` requires a complete form before approval; `TinApplicationModel` saves `form_data` JSONB.

**Tables:** `tin_applications.form_data` added via `database/schema.sql` and the additive `database/upgrade_m2_5.sql` / `database/upgrade_m2_5.php`.

**Routes:** unchanged (all under the existing TIN routes).

**How to check:** `php tests/run_tests.php`; browser checklist in `docs/TESTING.md`; upgrade the database once with `php database/upgrade_m2_5.php`.

**Tests:** Form 1902 has four sections and 42 answer fields; Form 1901 has five sections and 48 answer fields; complete forms pass; conditional spouse and representative rules; friendly labels, email format, dates and options as readable labels.

**Risks:** BIR-only items, signatures, invoice tables, facilities, incentives, multiple employers, payment order are not simulated; the practice form is not a real filing.

**Status (2026-12-02):** Implemented. The guided practice form shows the official field labels, item ranges, and not-simulated notes for the chosen BIR form; the submit-time completeness check uses the saved `form_data`; old drafts fall back to the legacy name/address values.

### M3 — Employee income tax

**Goal:** Abstract `TaxCalculator` + `EmployeeTaxCalculator`, preview/filing flow, tests.

**Build:** `TaxCalculator` (abstract), `EmployeeTaxCalculator`, `TaxRules`; `TaxReturnController`; `TaxReturnModel`; `TaxReturnProcess`; employee form, preview, result, list/show views; field tooltips and guidance.

**Tables:** `tax_returns`, `taxpayer_profiles`, `persona_events`.

**Routes:** `tax/index` GET; `tax/employee` GET; `tax/employee/preview` POST; `tax/employee/file` POST; `tax/show` GET. All student; employee persona only.

**How to check:** employee persona → prefilled form; preview shows breakdown; file → return saved, timeline event, dashboard status; duplicate filing blocked; non-employee gets 403/flash; student A opens B’s return → 404; refresh after file → no duplicate; amount payable correct for hand examples.

**Tests:** `EmployeeTaxCalculator` with hand-calculated examples (zero, low, middle, high income; 13th-month cap; contributions; withholding; rounding); rules provenance test; `php -l`.

**Risks:** tax table/effective date, 13th-month cap, mandatory contributions, substituted filing, deduction assumptions, rounding; verify before coding.

**Status (2026-12-02; integration follow-up 2026-12-03):** Implemented. Employee Form 1700 practice filing uses the tax rates effective 2023 onward, applies the PHP 90,000 13th-month/other-benefit cap, subtracts employee mandatory contributions, and credits withholding. Expandable term explanations now appear on the form, preview, return list, and filed result. The dashboard derives and displays TIN registration and income tax filing statuses separately. Employee and self-employed tax routes now require an issued Practice TIN before form preparation, preview, or filing. The existing schema is used; no database migration is needed. See `docs/agent-log.md` and `docs/TESTING.md`.

### M4 — Freelancer/self-employed tax

**Goal:** `FreelancerTaxCalculator` (graduated vs 8%), quarterly and annual filing, prior-payment crediting, percentage tax if verified.

**Build:** `FreelancerTaxCalculator`, optional `PercentageTaxCalculator`; extend `TaxReturnController` and `TaxReturnModel`; extend `TaxReturnProcess`; tax-option page, quarterly/annual forms, preview/result, comparison panel (8% vs graduated); seed persona data.

**Tables:** `tax_returns` (income and percentage rows via `tax_type`), `taxpayer_profiles.tax_option`, `persona_events`.

**Routes:** `tax/option` GET/POST; `tax/freelancer` GET; `tax/quarterly` GET; `tax/quarterly/preview` POST; `tax/quarterly/file` POST; `tax/annual` GET; `tax/annual/preview` POST; `tax/annual/file` POST; optional `tax/percentage` GET/POST. All student.

**How to check:** freelancer completes TIN registration before tax preparation; freelancer chooses 8% or graduated; Q1/Q2/Q3 cumulative computation; prior payments credited; annual reconciliation; percentage tax shown for graduated/non-VAT if included; duplicate quarter/form blocked; option deadline enforced; ownership 404.

**Tests:** hand-calculated 8% and graduated examples; quarterly crediting; annual reconciliation; zero/negative/overpayment; percentage tax; rules provenance.

**Risks:** highest-complexity milestone; 8% eligibility/election rules, percentage tax, VAT threshold, quarterly cumulative method, annual crediting, form/deadline changes. Verify carefully; keep personas non-VAT.

### M5 — Payments, penalties, notices

**Goal:** `PaymentProcess`, `PenaltyCalculator`, late-filing effects, notices on the dashboard, tests.

**Build:** `PaymentController`, `NoticeController`; `PaymentModel`, `NoticeModel`; `PaymentProcess`; `PenaltyCalculator`; `NoticeService`; payment/notice views; dashboard unpaid/notice panels; update `TaxReturnProcess` for late filing; update `sim/advance` to create overdue notices.

**Tables:** `payments`, `notices`, `tax_returns`, `taxpayer_profiles`, `persona_events`.

**Routes:** `payment/index` GET; `payment/create` GET; `payment/store` POST; `payment/show` GET; `notice/index` GET; `notice/show` GET; `notice/read` POST. All student.

**How to check:** file return → fast-forward past due date → notice appears and penalty breakdown is correct; pay → payment saved, return paid, notice resolved, profile updated, timeline event; pay before due → no penalty; repeated fast-forward → no duplicate notice; refresh after payment → no duplicate; student A cannot pay B’s return → 404.

**Tests:** `PenaltyCalculator` hand calculations (before due, after due, EOPT class if applicable, zero); notice deduplication manually with DB; transaction rollback check by forcing an error.

**Risks:** penalty rates/EOPT, duplicate notices, payment allocation, transaction integrity. Interest is omitted because the official day-count formula was not verified. Compromise penalties, partial payments, and overpayments are out of scope.

### M6A — Mistake and recovery cases

**Goal:** Plain-language cases for wrong form, missing document, late payment, with consequences and fixes.

**Build:** `MistakeController`; `mistakes/index` and `mistakes/show` views; three cases with source notes and “what would you do?” questions; links to the relevant simulator actions (TIN checklist, late payment, form comparison); seed quiz questions for the mistakes module.

**Tables:** no new table; `quiz_questions`/`module_progress` used when quiz is added in M7B.

**Routes:** `mistakes/index` GET; `mistakes/show` GET. Student.

**How to check:** each case explains the mistake, real-world consequence, and fix; links open the relevant practice flow; missing-document and late-payment practice work as described; content cites sources and does not present itself as legal advice.

**Tests:** manual content review; `php -l`; ownership not applicable (static content), but access requires student login.

**Risks:** oversimplifying real consequences; source accuracy; content scope.

### M6B — Expansion module (recommended: business registration)

**Goal:** One expansion module, recommended as business registration for the small-business persona.

**Build:** `BusinessRegistrationController`; `BusinessRegistrationModel`; `BusinessRegistrationProcess`; views for start/step/show; step order DTI → barangay → mayor → BIR; generic LGU wording (“requirements vary; check your LGU”) unless a specific city is chosen; seed content with sources.

**Tables:** `business_registrations`, `persona_events`, `taxpayer_profiles`.

**Routes:** `business/index` GET; `business/start` POST; `business/step` POST; `business/show` GET. Student; business-owner persona only.

**How to check:** start registration → steps appear in order; out-of-order step rejected; each completed step recorded with sim date and event; final status completed; refresh → no duplicate; student A cannot access B’s registration → 404.

**Tests:** step-order validation; manual transaction/event check; `php -l`.

**Risks:** LGU rules vary; DTI/BIR requirements/fees; scope creep. If you prefer contributions instead, this milestone changes to SSS/PhilHealth/Pag-IBIG and their official rates.

### M7A — Scenario mode

**Goal:** Preset life scenarios with ordered steps that complete from real simulator events.

**Build:** `ScenarioController`; `ScenarioModel`, `ScenarioStepModel`, `ScenarioProgressModel`; `ScenarioService`; scenario index/show views; seed 3 scenarios (one per persona), 4 steps each, with `required_event_type` and action links.

**Tables:** `scenarios`, `scenario_steps`, `scenario_progress`, `persona_events`.

**Routes:** `scenario/index` GET; `scenario/start` POST; `scenario/show` GET; `scenario/finish` POST. Student.

**How to check:** start scenario for your persona → steps listed; perform the required action → step shows complete; finish only when all steps complete; progress page reflects it; another student cannot see your scenario progress.

**Tests:** `ScenarioService` step matching with fixed event arrays; manual end-to-end; `php -l`.

**Risks:** event matching, actions before scenario start, skipped steps, content accuracy, scenario reset behavior.

### M7B — Quizzes and progress

**Goal:** Short quiz per module and a progress page.

**Build:** `QuizController`, `ProgressController`; `QuizQuestionModel`, `QuizAttemptModel`, `ModuleProgressModel`; `QuizService`, `ProgressService`; quiz index/take/result and progress views; seed 5 questions per module (3/5 pass, unlimited retakes, best score); explanations cite rules.

**Tables:** `quiz_questions`, `quiz_attempts`, `module_progress`, plus read-only event data.

**Routes:** `quiz/index` GET; `quiz/take` GET; `quiz/submit` POST; `quiz/result` GET; `progress/index` GET. Student.

**How to check:** take a quiz → score and explanations; fail then retake → best score kept; progress page shows module status, best score, key actions, scenario status; refresh after submit → no duplicate attempt.

**Tests:** `QuizService` scoring with fixed answers; `ProgressService` status derivation; `php -l`.

**Risks:** answer-key accuracy, module naming consistency, retake logic, progress derivation edge cases.

### M8 — Admin pages, cleanup, docs, demo data

**Goal:** Admin can manage personas, reset passwords, view student progress; project is documented and demo-ready.

**Build:** `AdminController`; admin dashboard, persona CRUD/deactivate, user list/password reset, student progress list/detail; final seed content; README, TESTING.md, agent-log.md, PLAN.md updates; full regression.

**Tables:** all read; `personas` write; `users.password_hash` write.

**Routes:** `admin/dashboard` GET; `admin/personas` GET; `admin/personas/create` GET; `admin/personas/store` POST; `admin/personas/edit` GET; `admin/personas/update` POST; `admin/personas/toggle` POST; `admin/users` GET; `admin/users/reset-password` POST; `admin/progress` GET; `admin/progress/show` GET. All admin.

**How to check:** admin creates/edits/deactivates a persona; student sees only active personas; admin resets a student password and the new password works; admin views a student’s TIN, returns, payments, quiz scores; student opening any admin route → 403; deleted/inactive persona not selectable; full regression checklist passes.

**Tests:** full `php -l`; `php tests/run_tests.php`; manual admin authorization and password reset; final browser regression.

**Risks:** scope creep, accidental data deletion, password reset security, stale docs, demo data not matching rules.

## 7. Testing and workflow

- Run `php -l` on every changed PHP file. PowerShell:
  `Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName; if ($LASTEXITCODE -ne 0) { exit 1 } }`
- Run `php tests/run_tests.php` after M0 and every milestone that adds logic.
- `tests/run_tests.php` uses a tiny `TestRunner` class with `assertEquals`/`assertTrue`, no PHPUnit, no closures.
- Calculator tests show the arithmetic in comments and use the verified rules. Rules provenance test checks source/effective/verified fields.
- Manual browser checklist lives in `docs/TESTING.md` and is extended each milestone.
- Every milestone repeats the core security checks: logged-out protected route → login; student admin route → 403; GET on POST-only route → 405; student A edits an id for student B → 404; refresh after POST → no duplicate; output escaped.
- DB import commands (user runs; they wipe data):
  `& "C:\laragon\bin\postgresql\postgresql\bin\psql.exe" -U postgres -d gp_sim -f database/schema.sql`
  `& "C:\laragon\bin\postgresql\postgresql\bin\psql.exe" -U postgres -d gp_sim -f database/seed.sql`
- I can run PHP CLI checks and tests. I cannot run Apache/PostgreSQL lifecycle. Browser steps will be provided; I can run `Invoke-WebRequest` only if you give the local URL and a test account.
- Git: local only. One commit per milestone. No remote, no push. End each milestone with a summary, tests run, what I could not test, and open questions; then stop for approval.
- Update `docs/agent-log.md` with decisions, assumptions, problems/fixes, and rule verification URLs/dates. Update `docs/PLAN.md` status. Keep `README.md` current.

## 8. Questions for you

**Blocking before M0**

1. Database name/user/password for `config/config.php`? Recommended: `gp_sim` / `postgres` / your Laragon password. Should `config.php` be committed with local credentials, or use an ignored `config/config.local.php`?
2. Complete schema in M0 (recommended) or incremental schema per milestone?
3. App name/branding? Recommended original name **“Buwis Lab”**; no official BIR look.
4. Approve the M6A/M6B and M7A/M7B splits, and the two M0 checkpoints?
5. Tax year to simulate: **2026** (recommended) or 2025?
6. One taxpayer profile per user with confirmed “Change persona” reset (recommended), or multiple profiles?
7. TIN approval: auto-approve on submit (recommended), or a separate “simulate BIR approval” button?

**Before M3/M4**

8. Keep all personas non-VAT and include percentage tax for graduated/non-VAT freelancers (recommended), or exclude percentage tax and state the limitation?
9. Employee filing scope: annual return with 13th month, mandatory contributions, withholding (recommended). Anything else?
10. Penalties: surcharge + interest, plus compromise penalty only if the official schedule is clear; apply EOPT reduced rates if verified. Agree?

**Before M6/M7**

11. Expansion module: **business registration** (recommended: DTI + BIR + generic LGU checklist) or contributions?
12. Scenario/quiz scope: 3 scenarios × 4 steps; 5 questions per module, 3/5 pass, unlimited retakes, best score (recommended)?
13. Admin persona management: full CRUD + deactivate (recommended) or edit only?
14. Demo data: seed personas/scenarios/quizzes, no seeded student password (recommended), or also create a demo student script?
15. Language: English with Filipino terms in parentheses (recommended) or English only?

If you approve the plan without answering, I will use the recommended defaults and will not guess any tax rule; I will verify each one from official sources before coding it.

## 9. Approval checklist

- [ ] Approve milestone list and suggested splits.
- [ ] Approve complete-schema-in-M0 (or choose incremental).
- [ ] Answer blocking questions 1–7.
- [ ] Confirm defaults for questions 8–15 (or give changes).
- [ ] Switch to Build mode so I can save this as `docs/PLAN.md`, create `docs/agent-log.md` and `docs/TESTING.md`, and start M0 only.
