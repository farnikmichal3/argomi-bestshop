-- F6-18 · Atomické převedení fyzické rezervace na prodejní odpis.
-- Rezervace je svázána s konkrétní neměnnou položkou umístěné živé objednávky.

ALTER TABLE stock_reservation
    MODIFY status ENUM('active','released','expired','consumed') NOT NULL DEFAULT 'active',
    ADD COLUMN shop_order_item_id BIGINT UNSIGNED NULL AFTER product_variant_id,
    ADD UNIQUE KEY uq_stock_reservation_order_item (shop_order_item_id),
    ADD CONSTRAINT fk_stock_reservation_order_item
        FOREIGN KEY (shop_order_item_id) REFERENCES shop_order_item (id) ON DELETE RESTRICT;

ALTER TABLE stock_reservation
    DROP CHECK ck_stock_reservation_lifecycle,
    ADD CONSTRAINT ck_stock_reservation_lifecycle CHECK (
        (status = 'active' AND finished_at IS NULL AND shop_order_item_id IS NULL)
        OR (status IN ('released','expired') AND finished_at IS NOT NULL AND shop_order_item_id IS NULL)
        OR (status = 'consumed' AND finished_at IS NOT NULL AND shop_order_item_id IS NOT NULL)
    );

DELIMITER $$

CREATE TRIGGER trg_stock_movement_bi_demo_order_item
BEFORE INSERT ON stock_movement
FOR EACH ROW
BEGIN
    IF NEW.reference_type = 'shop_order_item' AND NEW.reference_id IS NOT NULL
        AND EXISTS (
            SELECT 1
              FROM shop_order_item AS i
              INNER JOIN shop_order AS o ON o.id = i.shop_order_id
             WHERE i.id = NEW.reference_id
               AND o.is_demo = 1
        )
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Demo orders cannot create operational stock movements.';
    END IF;
END$$

CREATE TRIGGER trg_stock_movement_bu_demo_order_item
BEFORE UPDATE ON stock_movement
FOR EACH ROW
BEGIN
    IF NEW.reference_type = 'shop_order_item' AND NEW.reference_id IS NOT NULL
        AND EXISTS (
            SELECT 1
              FROM shop_order_item AS i
              INNER JOIN shop_order AS o ON o.id = i.shop_order_id
             WHERE i.id = NEW.reference_id
               AND o.is_demo = 1
        )
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Demo orders cannot create operational stock movements.';
    END IF;
END$$

DELIMITER ;
