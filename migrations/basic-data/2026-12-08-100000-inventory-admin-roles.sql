-- F6-22 · Oddělené role pro čtení a správu skladu.
-- Existující přiřazení rolí administrátorům se záměrně nemění.

INSERT INTO admin_role (code, name, is_system)
VALUES
    ('inventory_viewer', 'Inventory viewer', 1),
    ('inventory_manager', 'Inventory manager', 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    is_system = VALUES(is_system);
