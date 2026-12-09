-- IPM-036: opt-in InjectionMolding revision pinning for new ProductionPlans.
-- Existing plans remain NULL-owned and are not backfilled.
ALTER TABLE production_plans
    ADD COLUMN organization_id INT NULL AFTER product_id,
    ADD COLUMN mold_revision_id BIGINT UNSIGNED NULL AFTER organization_id,
    ADD COLUMN mold_id INT NULL AFTER mold_revision_id,
    ADD COLUMN mold_revision_no INT NULL AFTER mold_id,
    ADD COLUMN ipm_revision_released_at DATETIME NULL AFTER mold_revision_no,
    ADD COLUMN ipm_revision_released_by_user_id INT NULL AFTER ipm_revision_released_at,
    ADD COLUMN ipm_contract_version VARCHAR(40) NULL AFTER ipm_revision_released_by_user_id,
    ADD COLUMN ipm_engineering_snapshot LONGTEXT NULL AFTER ipm_contract_version,
    ADD COLUMN ipm_assumptions_snapshot LONGTEXT NULL AFTER ipm_engineering_snapshot,
    ADD COLUMN ipm_calculation_snapshot LONGTEXT NULL AFTER ipm_assumptions_snapshot,
    ADD KEY idx_pp_organization_revision (organization_id, mold_revision_id);
