-- Migration: 2026-12-24 add reference image columns to art_piece_versions (S3-05)
--
-- The reference image attached to an AI run is kept with that run's record:
-- the image bytes, the image type and the users.id of the runner. Additive
-- only; existing rows keep NULL in all three.
--
-- Apply with the guarded step, which adds only what is missing:
--   php scripts/apply-art-piece-version-reference-image-schema.php

ALTER TABLE art_piece_versions
    ADD COLUMN reference_image_data MEDIUMBLOB NULL,
    ADD COLUMN reference_image_mime VARCHAR(64) NULL,
    ADD COLUMN reference_image_user_id VARCHAR(191) NULL;
