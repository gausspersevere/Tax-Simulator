# SPEC: FEATURES AND DATA MODEL
(Keep this file in docs/SPEC.md. AGENTS.md has the rules. This file has what to build.)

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
11. Quizzes: a short quiz per module, plus a pre-test and post-test that can be taken
    before and after using the system. Quiz attempts are stored per student.
12. Progress page for students
13. Admin pages: manage personas, reset passwords, view student progress, and export quiz
    results and progress as CSV
14. Learning aids: field tooltips, document checklists, step-by-step guidance

# DATA RULES FOR RESEARCH USE
- Each student gets an anonymous participant code (for example P001) in addition to the
  username. The CSV export uses the participant code, not the username or any name.
- Keep pre-test and post-test attempts distinguishable (a column such as quiz_type).
- All persona and form data is fictional. No real personal data is collected.

# DATA MODEL (starting point; database/schema.sql is the single source of truth)
users (id, username unique, password_hash, role, participant_code unique, created_at)
personas (preset scenarios)
taxpayer_profiles (user, persona, practice_tin, status, sim_date)
tin_applications
tax_returns
payments
notices
persona_events (event type, details, sim_date)
scenarios, scenario_steps
quiz_questions, quiz_attempts (quiz_type: module / pre / post)
module_progress

Use surrogate auto ids for primary keys, foreign keys, and CHECK constraints on status
columns. Keep schema.sql complete and runnable on an empty database, and seed.sql runnable
after it. If a task changes the schema, say clearly that I must re-import the database.