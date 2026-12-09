-- ArgoMi BestShop · F6-27b · historie aktivního stavu varianty
-- Změny is_active jsou součástí veřejné dostupnosti a musí být auditovatelné.
-- Více změn stejné varianty může nastat v jednom mikrosekundovém okamžiku;
-- pořadí při shodném effective_at určuje neměnné ID záznamu.

ALTER TABLE product_variant_availability_history
    MODIFY change_reason ENUM(
        'baseline',
        'product_activated',
        'product_deactivated',
        'product_archived',
        'variant_created',
        'variant_activated',
        'variant_deactivated'
    ) NOT NULL,
    DROP INDEX uq_product_variant_availability_point;

DELIMITER $$

CREATE TRIGGER trg_product_variant_availability_variant_au
AFTER UPDATE ON product_variant
FOR EACH ROW
BEGIN
    DECLARE v_product_status VARCHAR(16);

    IF OLD.is_active <> NEW.is_active THEN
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
            IF(NEW.is_active = 1, 'variant_activated', 'variant_deactivated')
        );
    END IF;
END$$

DELIMITER ;
