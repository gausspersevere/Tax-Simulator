-- Practice Tax Simulator — PostgreSQL schema
-- WARNING: This script drops the simulator tables before creating them.
-- Run it only on your local practice database.

BEGIN;

DROP TABLE IF EXISTS business_registrations CASCADE;
DROP TABLE IF EXISTS module_progress CASCADE;
DROP TABLE IF EXISTS quiz_attempts CASCADE;
DROP TABLE IF EXISTS quiz_questions CASCADE;
DROP TABLE IF EXISTS scenario_progress CASCADE;
DROP TABLE IF EXISTS scenario_steps CASCADE;
DROP TABLE IF EXISTS scenarios CASCADE;
DROP TABLE IF EXISTS persona_events CASCADE;
DROP TABLE IF EXISTS payments CASCADE;
DROP TABLE IF EXISTS notices CASCADE;
DROP TABLE IF EXISTS tax_returns CASCADE;
DROP TABLE IF EXISTS tin_applications CASCADE;
DROP TABLE IF EXISTS taxpayer_profiles CASCADE;
DROP TABLE IF EXISTS personas CASCADE;
DROP TABLE IF EXISTS users CASCADE;

CREATE TABLE users (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role VARCHAR(10) NOT NULL CHECK (role IN ('student', 'admin')),
    last_login_at TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE personas (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    slug VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    taxpayer_type VARCHAR(20) NOT NULL CHECK (taxpayer_type IN ('employee', 'freelancer', 'business_owner')),
    description TEXT NOT NULL DEFAULT '',
    address TEXT NOT NULL DEFAULT '',
    business_name VARCHAR(150),
    annual_gross_income NUMERIC(14, 2) NOT NULL DEFAULT 0,
    annual_expenses NUMERIC(14, 2) NOT NULL DEFAULT 0,
    annual_contributions NUMERIC(14, 2) NOT NULL DEFAULT 0,
    annual_tax_withheld NUMERIC(14, 2) NOT NULL DEFAULT 0,
    thirteenth_month NUMERIC(14, 2) NOT NULL DEFAULT 0,
    is_vat_registered BOOLEAN NOT NULL DEFAULT FALSE,
    default_tax_option VARCHAR(20) CHECK (default_tax_option IN ('graduated', 'eight_percent')),
    start_sim_date DATE NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE taxpayer_profiles (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id INTEGER NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
    persona_id INTEGER NOT NULL REFERENCES personas(id),
    practice_tin VARCHAR(20) UNIQUE,
    status VARCHAR(20) NOT NULL DEFAULT 'no_tin'
        CHECK (status IN ('no_tin', 'tin_pending', 'tin_registered', 'tax_filed', 'tax_paid', 'delinquent')),
    tax_option VARCHAR(20) CHECK (tax_option IN ('graduated', 'eight_percent')),
    sim_date DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    CHECK (practice_tin IS NULL OR practice_tin LIKE 'SIM-%')
);

CREATE TABLE tin_applications (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    profile_id INTEGER NOT NULL REFERENCES taxpayer_profiles(id) ON DELETE CASCADE,
    application_type VARCHAR(20) NOT NULL CHECK (application_type IN ('employee', 'self_employed')),
    form_type VARCHAR(20) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'submitted', 'approved', 'rejected')),
    full_name VARCHAR(150) NOT NULL,
    address TEXT NOT NULL,
    business_name VARCHAR(150),
    requirements JSONB NOT NULL DEFAULT '{}'::jsonb,
    form_data JSONB NOT NULL DEFAULT '{}'::jsonb,
    submitted_sim_date DATE,
    approved_sim_date DATE,
    rejected_sim_date DATE,
    rejection_reason TEXT,
    issued_tin VARCHAR(20),
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE UNIQUE INDEX tin_applications_one_active
    ON tin_applications (profile_id)
    WHERE status IN ('draft', 'submitted');

CREATE INDEX tin_applications_profile_idx ON tin_applications (profile_id);

CREATE TABLE tax_returns (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    profile_id INTEGER NOT NULL REFERENCES taxpayer_profiles(id) ON DELETE CASCADE,
    tax_year INTEGER NOT NULL CHECK (tax_year BETWEEN 2000 AND 2100),
    period_type VARCHAR(10) NOT NULL CHECK (period_type IN ('annual', 'quarterly')),
    quarter SMALLINT NOT NULL DEFAULT 0 CHECK (quarter BETWEEN 0 AND 4),
    form_type VARCHAR(20) NOT NULL,
    tax_type VARCHAR(20) NOT NULL DEFAULT 'income' CHECK (tax_type IN ('income', 'percentage')),
    tax_option VARCHAR(20) CHECK (tax_option IN ('graduated', 'eight_percent')),
    gross_income NUMERIC(14, 2) NOT NULL DEFAULT 0,
    deductions NUMERIC(14, 2) NOT NULL DEFAULT 0,
    taxable_income NUMERIC(14, 2) NOT NULL DEFAULT 0,
    tax_due NUMERIC(14, 2) NOT NULL DEFAULT 0,
    tax_withheld NUMERIC(14, 2) NOT NULL DEFAULT 0,
    prior_payments NUMERIC(14, 2) NOT NULL DEFAULT 0,
    amount_payable NUMERIC(14, 2) NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'filed', 'paid', 'amended')),
    due_date DATE NOT NULL,
    filed_sim_date DATE,
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW(),
    CHECK (
        (period_type = 'annual' AND quarter = 0)
        OR (period_type = 'quarterly' AND quarter BETWEEN 1 AND 4)
    ),
    UNIQUE (profile_id, tax_year, quarter, form_type)
);

CREATE INDEX tax_returns_profile_idx ON tax_returns (profile_id);

CREATE TABLE notices (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    profile_id INTEGER NOT NULL REFERENCES taxpayer_profiles(id) ON DELETE CASCADE,
    notice_type VARCHAR(30) NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'unread' CHECK (status IN ('unread', 'read', 'resolved')),
    due_date DATE,
    tax_return_id INTEGER REFERENCES tax_returns(id) ON DELETE SET NULL,
    created_sim_date DATE NOT NULL,
    resolved_sim_date DATE,
    created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE INDEX notices_profile_idx ON notices (profile_id);

CREATE TABLE payments (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    profile_id INTEGER NOT NULL REFERENCES taxpayer_profiles(id) ON DELETE CASCADE,
    tax_return_id INTEGER REFERENCES tax_returns(id) ON DELETE SET NULL,
    notice_id INTEGER REFERENCES notices(id) ON DELETE SET NULL,
    principal_amount NUMERIC(14, 2) NOT NULL DEFAULT 0,
    surcharge_amount NUMERIC(14, 2) NOT NULL DEFAULT 0,
    interest_amount NUMERIC(14, 2) NOT NULL DEFAULT 0,
    total_amount NUMERIC(14, 2) NOT NULL DEFAULT 0,
    payment_date DATE NOT NULL,
    method VARCHAR(30) NOT NULL,
    reference_no VARCHAR(50) NOT NULL UNIQUE,
    status VARCHAR(20) NOT NULL DEFAULT 'completed' CHECK (status IN ('completed', 'void')),
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    CHECK (tax_return_id IS NOT NULL OR notice_id IS NOT NULL)
);

CREATE INDEX payments_profile_idx ON payments (profile_id);

CREATE TABLE persona_events (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    profile_id INTEGER NOT NULL REFERENCES taxpayer_profiles(id) ON DELETE CASCADE,
    event_type VARCHAR(50) NOT NULL,
    details TEXT NOT NULL DEFAULT '',
    sim_date DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE INDEX persona_events_profile_date_idx ON persona_events (profile_id, sim_date DESC, id DESC);

CREATE TABLE scenarios (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    slug VARCHAR(50) NOT NULL UNIQUE,
    persona_type VARCHAR(20) NOT NULL CHECK (persona_type IN ('employee', 'freelancer', 'business_owner')),
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE scenario_steps (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    scenario_id INTEGER NOT NULL REFERENCES scenarios(id) ON DELETE CASCADE,
    step_no INTEGER NOT NULL CHECK (step_no > 0),
    title VARCHAR(150) NOT NULL,
    instructions TEXT NOT NULL,
    required_event_type VARCHAR(50) NOT NULL,
    action_route VARCHAR(100),
    UNIQUE (scenario_id, step_no)
);

CREATE TABLE scenario_progress (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    profile_id INTEGER NOT NULL REFERENCES taxpayer_profiles(id) ON DELETE CASCADE,
    scenario_id INTEGER NOT NULL REFERENCES scenarios(id) ON DELETE CASCADE,
    started_sim_date DATE NOT NULL,
    completed_sim_date DATE,
    UNIQUE (profile_id, scenario_id)
);

CREATE TABLE quiz_questions (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    slug VARCHAR(60) NOT NULL UNIQUE,
    module VARCHAR(50) NOT NULL,
    question TEXT NOT NULL,
    choices JSONB NOT NULL,
    correct_index SMALLINT NOT NULL CHECK (correct_index >= 0),
    explanation TEXT NOT NULL DEFAULT '',
    source_url TEXT,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE quiz_attempts (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    profile_id INTEGER NOT NULL REFERENCES taxpayer_profiles(id) ON DELETE CASCADE,
    module VARCHAR(50) NOT NULL,
    score INTEGER NOT NULL CHECK (score >= 0),
    total INTEGER NOT NULL CHECK (total > 0),
    answers JSONB NOT NULL DEFAULT '{}'::jsonb,
    sim_date DATE NOT NULL,
    attempted_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE INDEX quiz_attempts_profile_idx ON quiz_attempts (profile_id, module);

CREATE TABLE module_progress (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    profile_id INTEGER NOT NULL REFERENCES taxpayer_profiles(id) ON DELETE CASCADE,
    module VARCHAR(50) NOT NULL,
    best_score INTEGER,
    attempts INTEGER NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'not_started'
        CHECK (status IN ('not_started', 'in_progress', 'completed')),
    completed_at TIMESTAMP,
    UNIQUE (profile_id, module)
);

CREATE TABLE business_registrations (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    profile_id INTEGER NOT NULL UNIQUE REFERENCES taxpayer_profiles(id) ON DELETE CASCADE,
    business_name VARCHAR(150) NOT NULL,
    business_type VARCHAR(100) NOT NULL DEFAULT '',
    dti_reference VARCHAR(50),
    dti_date DATE,
    barangay_permit_date DATE,
    mayor_permit_date DATE,
    bir_registration_date DATE,
    status VARCHAR(20) NOT NULL DEFAULT 'not_started'
        CHECK (status IN ('not_started', 'in_progress', 'completed')),
    started_sim_date DATE,
    completed_sim_date DATE,
    created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

COMMIT;
