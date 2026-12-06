-- F6-11b · Oddělená role pro správu cen dopravy.
-- Stávající přiřazení rolí administrátorům se záměrně nemění.

INSERT INTO admin_role (code, name, is_system)
VALUES ('shipping_manager', 'Shipping manager', 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    is_system = VALUES(is_system);
