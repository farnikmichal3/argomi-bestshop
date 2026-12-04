-- F6-30e · Dedicated privilege for viewing decrypted tax identifiers.
-- Intentionally does not grant this role to existing administrators.

INSERT INTO admin_role (code, name, is_system)
VALUES ('tax_identifier_revealer', 'Tax identifier revealer', 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    is_system = VALUES(is_system);
