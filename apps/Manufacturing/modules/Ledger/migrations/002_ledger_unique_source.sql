ALTER TABLE stock_ledger_entries ADD UNIQUE KEY uniq_source (source_module, source_id, movement_type);
