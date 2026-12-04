-- F6-30h-07 · System roles for tax administration.
-- Existing role assignments are untouched.

INSERT INTO admin_role (code, name, is_system)
VALUES
    ('tax_viewer', 'Tax viewer', 1),
    ('tax_manager', 'Tax manager', 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    is_system = VALUES(is_system);
