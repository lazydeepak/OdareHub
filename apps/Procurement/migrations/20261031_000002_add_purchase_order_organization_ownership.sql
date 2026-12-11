-- OH-AUTO4-PROC-006: authoritative Procurement purchase-order organization ownership.
-- Existing purchase orders remain NULL/unowned; no historical tenant backfill.
-- New request-linked rows must carry the exact organization of their request.
ALTER TABLE procurement_requests
    ADD UNIQUE KEY uq_procurement_request_organization (id, organization_id);

ALTER TABLE procurement_purchase_orders
    ADD COLUMN organization_id INT NULL AFTER id,
    ADD KEY idx_procurement_purchase_orders_organization (organization_id),
    ADD CONSTRAINT fk_procurement_purchase_orders_organization
        FOREIGN KEY (organization_id) REFERENCES org_companies(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    ADD CONSTRAINT fk_procurement_purchase_orders_request_organization
        FOREIGN KEY (request_id, organization_id)
        REFERENCES procurement_requests(id, organization_id)
        ON DELETE RESTRICT ON UPDATE CASCADE;
