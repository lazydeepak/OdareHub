-- Pass 245: status transition reasons/notes for governed completion
-- and cancellation. Additive nullable columns; existing rows keep
-- NULL. Rollback: ALTER TABLE production_plans DROP COLUMN status_note,
-- DROP COLUMN status_reason.

ALTER TABLE production_plans
    ADD COLUMN status_reason VARCHAR(500) NULL AFTER approval_note,
    ADD COLUMN status_note TEXT NULL AFTER status_reason;
