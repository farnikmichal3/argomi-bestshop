-- F6-22 · Autorství skladových pohybů a ochrana identity aktéra.
-- Historické pohyby zůstávají označené jako legacy: jejich autora nelze zpětně
-- spolehlivě určit. Nové manuální pohyby vyžadují aktivního administrátora.
-- Prodejní odpis vzniká pouze ze spotřeby rezervace umístěné objednávky.

ALTER TABLE stock_movement
    ADD COLUMN actor_type ENUM('admin','system','order','legacy') NOT NULL DEFAULT 'legacy' AFTER reason,
    ADD COLUMN admin_user_id BIGINT UNSIGNED NULL AFTER actor_type,
    ADD KEY idx_stock_movement_admin_user (admin_user_id),
    ADD CONSTRAINT fk_stock_movement_admin_user
        FOREIGN KEY (admin_user_id) REFERENCES admin_user (id) ON DELETE RESTRICT,
    ADD CONSTRAINT ck_stock_movement_actor_identity CHECK (
        (actor_type = 'admin' AND admin_user_id IS NOT NULL)
        OR (actor_type IN ('system','order','legacy') AND admin_user_id IS NULL)
    );

DELIMITER $$

CREATE TRIGGER trg_stock_movement_bi_actor
BEFORE INSERT ON stock_movement
FOR EACH ROW
BEGIN
    DECLARE v_admin_status VARCHAR(16) DEFAULT NULL;

    IF NEW.actor_type = 'legacy' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Legacy actor is reserved for historical stock movements.';
    END IF;

    IF NEW.reason IN ('receipt','return','adjustment') THEN
        IF NEW.actor_type <> 'admin' OR NEW.admin_user_id IS NULL OR NEW.delta = 0
            OR (NEW.reason IN ('receipt','return') AND NEW.delta <= 0)
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Manual stock movements require a valid administrator actor and quantity.';
        END IF;

        SELECT status INTO v_admin_status
          FROM admin_user
         WHERE id = NEW.admin_user_id;

        IF v_admin_status IS NULL OR v_admin_status <> 'active' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Stock movement administrator must be active.';
        END IF;
    ELSEIF NEW.reason = 'sale' THEN
        IF NEW.actor_type <> 'order'
            OR NEW.admin_user_id IS NOT NULL
            OR NOT (NEW.reference_type <=> 'shop_order_item')
            OR NEW.reference_id IS NULL
            OR NEW.delta >= 0
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Sale movements must originate from a negative order-item stock consumption.';
        END IF;

        IF NOT EXISTS (
            SELECT 1
              FROM shop_order_item AS i
              INNER JOIN shop_order AS o ON o.id = i.shop_order_id
              INNER JOIN stock_reservation AS r
                      ON r.shop_order_item_id = i.id
                     AND r.status = 'consumed'
                     AND r.product_variant_id = i.product_variant_id
                     AND r.quantity = ABS(NEW.delta)
             WHERE i.id = NEW.reference_id
               AND i.product_variant_id = NEW.product_variant_id
               AND o.placed_at IS NOT NULL
               AND o.is_demo = 0
        ) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Sale movements require a consumed reservation for a placed live order item.';
        END IF;
    ELSEIF NEW.reason IN ('reservation','release') THEN
        IF NEW.actor_type <> 'system' OR NEW.admin_user_id IS NOT NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Reservation movements require a system actor.';
        END IF;
    END IF;
END$$

DELIMITER ;
