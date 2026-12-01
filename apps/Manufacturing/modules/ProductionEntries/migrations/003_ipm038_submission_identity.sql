-- IPM-038: explicit identity for new IPM-linked submissions only.
-- Legacy and unlinked ProductionEntries remain NULL and are not backfilled.
ALTER TABLE production_entries
    ADD COLUMN submission_identity VARCHAR(128) NULL AFTER organization_id,
    ADD COLUMN submission_fingerprint CHAR(64) NULL AFTER submission_identity,
    ADD UNIQUE KEY uq_pe_organization_submission (organization_id, submission_identity);
