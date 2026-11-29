-- IPM-030A: archived rows may represent abandoned drafts or released history.
-- Released and superseded revisions retain the release-evidence requirement.
ALTER TABLE ipm_mold_revisions
    DROP CHECK chk_ipm_revision_release_evidence,
    ADD CONSTRAINT chk_ipm_revision_release_evidence
        CHECK (
            status NOT IN ('released', 'superseded')
            OR released_at IS NOT NULL
        );
