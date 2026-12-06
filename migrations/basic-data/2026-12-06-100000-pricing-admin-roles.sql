-- F6-12 · Dedicated roles for pricing administration.
-- Existing role assignments are intentionally left unchanged.

INSERT INTO admin_role (code, name, is_system)
VALUES
    ('pricing_viewer', 'Pricing viewer', 1),
    ('pricing_manager', 'Pricing manager', 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    is_system = VALUES(is_system);
