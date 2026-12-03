-- IPM-040: exact QC-entry to recorded ProductionEntry linkage.
-- Existing QC rows remain NULL-linked and are never backfilled.
ALTER TABLE qc_entries
    ADD COLUMN production_entry_id INT NULL AFTER production_plan_id,
    ADD KEY idx_qc_entries_production_entry (production_entry_id);
