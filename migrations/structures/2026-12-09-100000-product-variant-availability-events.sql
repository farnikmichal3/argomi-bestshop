-- ArgoMi BestShop · F6-27b · zachycení dostupnosti při každé změně katalogového stavu
-- Triggery pokrývají i seed/import a všechny aplikační zápisy, ne pouze jednu UI cestu.

DELIMITER $$

CREATE TRIGGER trg_product_variant_availability_ai
AFTER INSERT ON product_variant
FOR EACH ROW
BEGIN
    DECLARE v_product_status VARCHAR(16);

    SELECT status
      INTO v_product_status
      FROM product
     WHERE id = NEW.product_id;

    INSERT INTO product_variant_availability_history
        (product_variant_id, is_available, effective_at, change_reason)
    VALUES (
        NEW.id,
        IF(v_product_status = 'active' AND NEW.is_active = 1, 1, 0),
        UTC_TIMESTAMP(6),
        'variant_created'
    );
END$$

CREATE TRIGGER trg_product_variant_availability_au
AFTER UPDATE ON product
FOR EACH ROW
BEGIN
    IF OLD.status <> NEW.status THEN
        INSERT INTO product_variant_availability_history
            (product_variant_id, is_available, effective_at, change_reason)
        SELECT
            variant.id,
            IF(NEW.status = 'active' AND variant.is_active = 1, 1, 0),
            UTC_TIMESTAMP(6),
            CASE NEW.status
                WHEN 'active' THEN 'product_activated'
                WHEN 'archived' THEN 'product_archived'
                ELSE 'product_deactivated'
            END
        FROM product_variant AS variant
        WHERE variant.product_id = NEW.id;
    END IF;
END$$

DELIMITER ;
