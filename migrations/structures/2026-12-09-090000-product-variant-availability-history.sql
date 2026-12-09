-- ArgoMi BestShop · F6-27b · historická dostupnost veřejných variant
-- Baseline se zapisuje až v okamžiku migrace. Nesmí se zpětně vydávat
-- za důkaz veřejné nabídky před tímto okamžikem.

CREATE TABLE product_variant_availability_history (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_variant_id BIGINT UNSIGNED NOT NULL,
    is_available       TINYINT(1) NOT NULL,
    effective_at       DATETIME(6) NOT NULL,
    change_reason      ENUM(
                           'baseline',
                           'product_activated',
                           'product_deactivated',
                           'product_archived',
                           'variant_created'
                       ) NOT NULL,
    created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_product_variant_availability_point (product_variant_id, effective_at),
    KEY idx_product_variant_availability_effective (product_variant_id, effective_at),
    CONSTRAINT fk_product_variant_availability_variant
        FOREIGN KEY (product_variant_id) REFERENCES product_variant (id) ON DELETE RESTRICT,
    CONSTRAINT ck_product_variant_availability_state CHECK (is_available IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO product_variant_availability_history
    (product_variant_id, is_available, effective_at, change_reason)
SELECT
    variant.id,
    IF(product.status = 'active' AND variant.is_active = 1, 1, 0),
    UTC_TIMESTAMP(6),
    'baseline'
FROM product_variant AS variant
INNER JOIN product ON product.id = variant.product_id;

DELIMITER $$

CREATE TRIGGER trg_product_variant_availability_history_no_update
BEFORE UPDATE ON product_variant_availability_history
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Product variant availability history is append-only.';
END$$

CREATE TRIGGER trg_product_variant_availability_history_no_delete
BEFORE DELETE ON product_variant_availability_history
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Product variant availability history is append-only.';
END$$

DELIMITER ;
