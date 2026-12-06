-- Remove tables reserved for milestones after M5.
-- Back up the database first. This permanently deletes data in these tables.
-- The M0-M5 tables used by the current simulator are kept.

BEGIN;

DROP TABLE IF EXISTS business_registrations;
DROP TABLE IF EXISTS module_progress;
DROP TABLE IF EXISTS quiz_attempts;
DROP TABLE IF EXISTS quiz_questions;
DROP TABLE IF EXISTS scenario_progress;
DROP TABLE IF EXISTS scenario_steps;
DROP TABLE IF EXISTS scenarios;

COMMIT;
