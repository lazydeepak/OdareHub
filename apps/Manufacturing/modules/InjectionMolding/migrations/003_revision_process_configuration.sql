-- IPM-033: additive revision-owned production engineering configuration.
-- The existing mold-revision lifecycle remains the sole draft/release authority.
ALTER TABLE ipm_mold_revisions
    ADD COLUMN effective_cavity_count INT NULL AFTER cavity_count,
    ADD COLUMN setup_duration_sec DECIMAL(12,2) NULL AFTER cycle_time_sec,
    ADD COLUMN mold_changeover_duration_sec DECIMAL(12,2) NULL AFTER setup_duration_sec,
    ADD COLUMN expected_process_loss_pct DECIMAL(8,4) NULL AFTER mold_changeover_duration_sec,
    ADD COLUMN part_weight_g DECIMAL(12,4) NULL AFTER expected_process_loss_pct,
    ADD COLUMN runner_sprue_weight_g DECIMAL(12,4) NULL AFTER part_weight_g,
    ADD CONSTRAINT chk_ipm_revision_effective_cavity_positive
        CHECK (effective_cavity_count IS NULL OR effective_cavity_count > 0),
    ADD CONSTRAINT chk_ipm_revision_effective_cavity_bound
        CHECK (effective_cavity_count IS NULL OR cavity_count IS NULL OR effective_cavity_count <= cavity_count),
    ADD CONSTRAINT chk_ipm_revision_process_loss_range
        CHECK (expected_process_loss_pct IS NULL OR (expected_process_loss_pct >= 0 AND expected_process_loss_pct <= 100)),
    ADD CONSTRAINT chk_ipm_revision_process_durations_nonnegative
        CHECK (
            (setup_duration_sec IS NULL OR setup_duration_sec >= 0)
            AND (mold_changeover_duration_sec IS NULL OR mold_changeover_duration_sec >= 0)
        ),
    ADD CONSTRAINT chk_ipm_revision_process_weights_nonnegative
        CHECK (
            (part_weight_g IS NULL OR part_weight_g > 0)
            AND (runner_sprue_weight_g IS NULL OR runner_sprue_weight_g >= 0)
        );
