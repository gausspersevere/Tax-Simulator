# PROJECT
A web simulator where students practice Philippine tax and government processes
(TIN registration, income tax filing, payments and penalties) using preset fictional
personas. Every action changes the persona's state and appears in a timeline, so the
student sees the effects of what they filed. Nothing is a real filing. No real
personal data is ever collected.

# GOAL FOR THE CODE
Simple and readable, NOT optimized or over-engineered. But it must work properly and
follow the MUST-HAVE RULES below. A student should be able to open any file and
understand it. Use object-oriented programming (see OOP RULES).

# STACK AND ENVIRONMENT
- PHP, PostgreSQL via PDO (pdo_pgsql), HTML, CSS, Bootstrap stored locally in
  assets/vendor/bootstrap. No framework. No Composer.
- Windows with Laragon. Shell is PowerShell. `php` must be on PATH. Use only commands
  that work in PowerShell (no rm, chmod, or other Linux-only commands).
- I run Apache and PostgreSQL from Laragon. Never start or stop them yourself.
  If you cannot run something, give me the exact command to run and tell me what to check.

# GIT
Git is local only. Commit to the local repository after each milestone.
Never push, never add a remote, never create a GitHub repository, never log in to any
service for git.

# CODE RULES
- NO namespaces. NO `use` statements. NO autoloader. NO traits. NO closures with `use`.
- Connect files only with require_once, using __DIR__ . '/../folder/File.php'.
  A class file requires its parent class file and the classes it depends on at the top.
- Class file name = class name, exact same casing (TinController.php holds TinController).
- Plain readable code. No clever tricks, no extra abstractions, no libraries I did not
  ask for. Do not add features outside the current milestone.
- Short comments in simple language explaining what each class and method does.

# STRUCTURE
/index.php                front controller: starts the session, requires config and core
                          classes, creates the Router, calls dispatch()
/config/config.php        DB settings and app constants
/config/routes.php        the route table (see ROUTER)
/config/tax_rules.php     tax and penalty rules as plain PHP arrays (see DOMAIN RULES)
/core/Database.php        class Database: one PDO connection (private), begin/commit/rollback
/core/Router.php          class Router: holds routes, dispatches, enforces access and method
/core/Session.php         class Session: start, regenerate id, flash messages, destroy
/core/Auth.php            class Auth: login, logout, currentUser(), isAdmin()
/core/Validator.php       class Validator: collects field errors for a form
/core/View.php            class View: render a page inside the layout
/core/BaseController.php  abstract class: render(), redirect() (always exits), flash(),
                          input helpers
/core/BaseModel.php       abstract class: find, all, insert, update, delete,
                          findOwned($id, $profileId). Abstract method tableName().
/controllers/             one class per area, each extends BaseController. They read
                          input, call models and services, then render a view or
                          redirect. No SQL in controllers.
/models/                  one class per table group, each extends BaseModel. ALL SQL
                          lives here, always as PDO prepared statements.
/services/                instance classes with the business logic: tax calculators,
                          penalty calculator, SimClock, EventLogger, TinGenerator,
                          filing processes.
/views/layout/            header.php, footer.php (banner, nav, flash messages)
/views/<area>/            page templates: HTML plus simple echo and loops only
/assets/css, /assets/js, /assets/vendor/bootstrap
/database/schema.sql, seed.sql, create_admin.php
/tests/run_tests.php      plain PHP script with a tiny TestRunner class (no PHPUnit)
/docs/PLAN.md, agent-log.md, TESTING.md
/README.md                setup steps for Laragon, default admin, known limitations

# OOP RULES (keep it simple, but make the OOP real and visible)
- Everything is a class. No loose functions. The only exception is one tiny helper
  function e() that escapes output inside view templates.
- Constructors set properties. Use type declarations on parameters and return types.
- ENCAPSULATION: properties are private or protected, accessed through public methods.
  The PDO connection is private to Database. Only Database and BaseModel touch PDO.
- INHERITANCE: every controller extends BaseController, every model extends BaseModel.
  Shared code lives in the parent, not copied into children.
- ABSTRACTION: BaseController and BaseModel are abstract. TaxCalculator is an abstract
  class with abstract method computeTax(array $input).
- POLYMORPHISM: EmployeeTaxCalculator and FreelancerTaxCalculator extend TaxCalculator
  and implement computeTax() their own way. Controllers call computeTax() without caring
  which one they hold. Also use a base class FilingProcess with subclasses such as
  TinApplicationProcess, TaxReturnProcess, PaymentProcess, each implementing submit()
  and its own effect on the persona's status and timeline.
- COMPOSITION: a class gets what it needs through its constructor (a controller creates
  its model, a service receives a model). No global variables. No singletons except the
  single Database connection.
- An interface is allowed only if two or more classes truly need it.
- Models return plain arrays for rows. Do not create an entity class for every table.
- No design patterns beyond the ones named here. No dependency-injection container, no
  event system, no repository layer on top of models. One clear job per class, short files.

# ROUTER (keep it tiny)
- URLs look like index.php?r=tin/create. No .htaccess and no rewrite rules.
- config/routes.php maps each route name to: controller class, method name, allowed HTTP
  method (GET or POST), and access level: 'public', 'any' (any logged-in user),
  'student', or 'admin'. Example: 'tin/create' => ['TinController', 'create', 'GET', 'student']
- Router::dispatch() requires the controller file, checks everything, then calls the method:
  * access level: not logged in -> redirect to login; wrong role -> 403 page
  * HTTP method: every route that creates, updates, deletes, files, pays, resets, or
    advances the simulated date is POST-only. Showing a page is GET.
  * unknown route -> 404 page
- Because the router does this, no page can "forget" the login check.

# MUST-HAVE RULES (these prevent the common problems)
1. OWNERSHIP: the logged-in user's profile id always comes from the session, never from
   the URL or a form. Every query on a student's data includes it
   (BaseModel::findOwned($id, $profileId), or WHERE id = ? AND profile_id = ?).
   If no row comes back, show 404. A student must never be able to view or change another
   student's data by editing an id in the URL.
2. POST FOR CHANGES: never use a link (GET) for add, edit, delete, file, pay. Delete
   buttons are small POST forms with a JavaScript confirm().
3. NO DUPLICATES ON REFRESH: after every successful POST, redirect to a GET page with the
   result in a flash message. redirect() always calls exit() right after header().
   If validation fails, re-show the form with the error messages and the user's typed values.
4. ALL-OR-NOTHING: when one action changes several tables (for example filing a return
   adds the return, adds a timeline event, and updates the persona's status), wrap it in
   one transaction: Database::begin(), commit(), rollback() inside try/catch.
5. LOGIC IN SERVICES: tax math, penalties, deadlines, and status changes live in services/,
   never in views or controllers.
6. VALIDATION: check every form on the server side with Validator and show friendly errors.
7. POSTGRESQL SYNTAX ONLY: GENERATED ... AS IDENTITY or SERIAL, no backticks, no
   AUTO_INCREMENT, TIMESTAMP DEFAULT NOW(). Add foreign keys and CHECK constraints on
   status columns.
8. PATHS: assets are always loaded as assets/... from index.php. Bootstrap is stored
   locally so the site works without internet.
9. PASSWORDS: password_hash / password_verify. Call session_regenerate_id(true) after
   login. Logout destroys the session.
10. OUTPUT: print all user-supplied values through e().
11. SQL: always prepared statements. Never put variables directly into a query string.

# LOGIN
Username + password only. NO email field anywhere. NO Gmail/Google/OAuth. NO email
verification. NO forgot-password; an admin can reset a password. Create the first admin
with database/create_admin.php (uses password_hash, no hash hardcoded). Roles: student, admin.

# DOMAIN RULES
- NEVER use tax rates, brackets, deadlines, penalty percentages, or form requirements
  from memory. Verify from current official BIR sources (web search) and put them in
  config/tax_rules.php with comments giving the source URL, the effective date, and the
  date you verified them. Show that "last verified" date in the UI.
- If you cannot verify a rule from an official source, stop and ask me. Do not guess.
- The TIN is a "Practice TIN" with a clearly fake format starting with "SIM-", stored in
  its own unique column. The primary key is a separate auto id.
- Every page shows a banner: "Practice only. This is a learning simulator, not a real
  government filing." Use original branding. Do not copy an official site's look.
- The simulated date lives on the persona's profile and is advanced with a
  "fast-forward to deadline" button (POST). Deadlines and penalties use the simulated date.

# DATA MODEL (starting point; schema.sql is the single source of truth)
users, personas (preset scenarios), taxpayer_profiles (user, persona, practice_tin,
status, sim_date), tin_applications, tax_returns, payments, notices, persona_events
(event type, details, sim_date), scenarios + scenario_steps, quiz_questions +
quiz_attempts, module_progress. Keep schema.sql complete and runnable on an empty
database. Keep seed.sql runnable after it. If a milestone changes the schema, tell me
clearly that I must re-import the database.

# FEATURES (full scope)
1. Register, login, logout; student and admin roles
2. Pick a preset persona (employee, freelancer, small business owner)
3. Dashboard with status, notices, and an event timeline
4. TIN application (full CRUD)
5. Employee income tax filing
6. Freelancer tax (graduated rates vs the 8% option, quarterly and annual)
7. Payments, late surcharge and interest, and notices on the dashboard
8. Mistake and recovery cases (wrong form, missing document, late payment) with a plain
   explanation of the real-world consequence and how to fix it
9. One or two expansion modules (for example business registration, contributions)
10. Scenario mode: the persona's life changes and the student handles processes in order
11. Short quiz per module and a progress page
12. Admin pages: manage personas, reset passwords, view student progress
13. Learning aids: field tooltips, document checklists, step-by-step guidance

# TESTING
- Run `php -l` on every file you change.
- tests/run_tests.php checks the tax and penalty calculators against hand-calculated
  examples (show the arithmetic in comments). Run it with `php tests/run_tests.php`.
- If you can run the app, do it. List manual browser steps in /docs/TESTING.md, including:
  * log in as student A, edit an id in the URL to student B's record -> must be 404
  * refresh after submitting a form -> must not create a duplicate
  * logged-out user opening a protected route -> redirected to login
  * student opening an admin route -> 403
  * GET request to a POST-only route -> rejected
- State clearly anything you could not test.

# WORKFLOW (agentic engineering)
- Work in small steps. One milestone per session.
- Keep /docs/agent-log.md (decisions, assumptions, problems and fixes) and /docs/PLAN.md
  (milestone status) updated.
- If anything is unclear, ask me. Do not guess, especially for tax rules.
- At the end of a milestone: summarize what changed, what you ran and tested, what you
  could not test, and what you are unsure about. Then STOP and wait for my approval.

# DONE MEANING (every milestone)
php -l passes on changed files, php tests/run_tests.php passes, the docs/TESTING.md
checklist for this milestone is walked (or I am told what I must check), agent-log.md and
PLAN.md are updated, the MUST-HAVE RULES hold, rules are cited, one local commit is made,
and then you stop for my approval.

# KNOWN LIMITATIONS (acceptable; mention in README)
No CSRF tokens, no email features, no password recovery, local use only.