-- F6-19 · Skladové pohyby jsou neměnnou účetní historií.
-- Opravy se provádějí novým kompenzačním pohybem, nikdy úpravou minulosti.

DELIMITER $$

CREATE TRIGGER trg_stock_movement_bu_append_only
BEFORE UPDATE ON stock_movement
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stock movements are append-only and cannot be updated.';
END$$

CREATE TRIGGER trg_stock_movement_bd_append_only
BEFORE DELETE ON stock_movement
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Stock movements are append-only and cannot be deleted.';
END$$

DELIMITER ;
