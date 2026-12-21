-- Durable ownership for contextual QC progress entries (OH-MFG-QC-PROGRESS-OWNERSHIP-IMPLEMENT-01).
-- One progress-owned QC entry per QC plan. The marker table never adopts
-- admin-created rows: absence of a marker keeps the existing fail-closed
-- ambiguity handling. Cascades clean the marker when the plan or entry is
-- removed; no backfill is performed.
CREATE TABLE IF NOT EXISTS qc_progress_entry_ownership (
    qc_plan_id INT NOT NULL PRIMARY KEY,
    qc_entry_id INT NOT NULL,
    created_by VARCHAR(190) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_qc_progress_entry (qc_entry_id),
    CONSTRAINT fk_qc_progress_plan FOREIGN KEY (qc_plan_id)
        REFERENCES qc_plans (id) ON DELETE CASCADE,
    CONSTRAINT fk_qc_progress_entry FOREIGN KEY (qc_entry_id)
        REFERENCES qc_entries (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
