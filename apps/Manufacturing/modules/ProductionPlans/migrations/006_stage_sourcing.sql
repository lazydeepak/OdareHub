-- Pass 380: per-plan stage sourcing (in-house vs third-party per stage).
-- Empty string = inherit the product route defaults (PartExecutionRouteResolver).
-- Rollback: ALTER TABLE production_plans DROP COLUMN dispatch_by, DROP COLUMN processing_by, DROP COLUMN production_by;
ALTER TABLE production_plans ADD COLUMN production_by VARCHAR(20) NOT NULL DEFAULT '' AFTER product_id;
ALTER TABLE production_plans ADD COLUMN processing_by VARCHAR(20) NOT NULL DEFAULT '' AFTER production_by;
ALTER TABLE production_plans ADD COLUMN dispatch_by VARCHAR(20) NOT NULL DEFAULT '' AFTER processing_by;
