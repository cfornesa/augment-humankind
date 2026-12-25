-- Migration: give site_settings.footer_credit and copyright_line (TEXT) an
-- expression default.
-- Reason: MySQL strict mode rejects a literal default on a TEXT column
-- (error 1101), so a fresh setup stopped at the VARCHAR→TEXT steps. An
-- expression default is valid, and an insert that omits either column still
-- stores an empty string. Needs MySQL 8.0.13 or later.
-- Mechanism: probe-guarded steps in scripts/setup-database.php, which change
-- only a column that is not yet TEXT.

ALTER TABLE site_settings
    MODIFY COLUMN footer_credit TEXT NOT NULL DEFAULT ('');

ALTER TABLE site_settings
    MODIFY COLUMN copyright_line TEXT NOT NULL DEFAULT ('');
