-- Shared Items BOM / Recipe adoption: ProductionPlan reference to Manufacturing BOM
-- References manufacturing_bom table (session A added 013 migration for BOM foundation)
-- Adds optional pinning fields; does not alter existing plan identity.
-- NOTE: bom_version/bom_revision are added by 005_add_bom_version_revision.sql;
-- this file adds only the bom_ref FK/identity column to keep migrations additive and unique.
ALTER TABLE production_plans
    ADD COLUMN bom_ref INT NULL DEFAULT NULL,
    ADD KEY idx_production_plans_bom_ref (bom_ref);
