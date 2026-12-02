-- Adds the practice Form 1901/1902 answers column to an existing database.
-- Run this once instead of re-importing schema.sql, so accounts and drafts stay.
-- Command:
--   php database/upgrade_m2_5.php

ALTER TABLE tin_applications
    ADD COLUMN IF NOT EXISTS form_data JSONB NOT NULL DEFAULT '{}'::jsonb;
