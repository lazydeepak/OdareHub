-- IPM-034: additive revision-owned material engineering configuration.
-- MaterialManagement remains the canonical material/mapping owner. The mapping
-- reference is validated through the organization-owned Product relationship;
-- no FK is added to the runtime-DDL-owned part_material_map table.
ALTER TABLE ipm_mold_revisions
    ADD COLUMN material_mapping_id INT NULL AFTER runner_sprue_weight_g,
    ADD COLUMN material_loss_mode ENUM('combined','decomposed') NULL AFTER material_mapping_id,
    ADD COLUMN material_rejection_pct DECIMAL(8,4) NULL AFTER material_loss_mode,
    ADD COLUMN material_regrind_ratio_pct DECIMAL(8,4) NULL AFTER material_rejection_pct,
    ADD CONSTRAINT chk_ipm_revision_material_mapping_positive
        CHECK (material_mapping_id IS NULL OR material_mapping_id > 0),
    ADD CONSTRAINT chk_ipm_revision_material_mode_required
        CHECK (
            (material_mapping_id IS NULL AND material_loss_mode IS NULL)
            OR (material_mapping_id IS NOT NULL AND material_loss_mode IS NOT NULL)
        ),
    ADD CONSTRAINT chk_ipm_revision_material_rejection_decomposed
        CHECK (
            material_rejection_pct IS NULL
            OR (material_loss_mode = 'decomposed'
                AND material_rejection_pct >= 0
                AND material_rejection_pct <= 100)
        ),
    ADD CONSTRAINT chk_ipm_revision_material_regrind_range
        CHECK (
            material_regrind_ratio_pct IS NULL
            OR (material_mapping_id IS NOT NULL
                AND material_regrind_ratio_pct >= 0
                AND material_regrind_ratio_pct <= 100)
        );
