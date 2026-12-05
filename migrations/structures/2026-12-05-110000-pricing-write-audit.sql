-- ArgoMi BestShop · F6-12 · transakční historie zápisů cen
-- Každá administrátorská změna ceny varianty i příplatku musí mít autora.
-- Historické záznamy variant zůstávají zachovány; starší autor není zpětně domýšlen.

ALTER TABLE variant_price_history
    ADD COLUMN changed_by_admin_user_id BIGINT UNSIGNED NULL AFTER note,
    ADD KEY idx_variant_price_history_admin (changed_by_admin_user_id),
    ADD CONSTRAINT fk_variant_price_history_admin
        FOREIGN KEY (changed_by_admin_user_id) REFERENCES admin_user (id) ON DELETE RESTRICT;

CREATE TABLE option_value_price_history (
    id                      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_option_value_id BIGINT UNSIGNED NOT NULL,
    sales_market_id         BIGINT UNSIGNED NOT NULL,
    currency                CHAR(3) NOT NULL,
    delta_minor             BIGINT NOT NULL,
    tax_included            TINYINT(1) NOT NULL,
    effective_at            DATETIME(6) NOT NULL,
    change_source           ENUM('initial','manual','promotion','import','system') NOT NULL,
    note                    VARCHAR(500) NULL,
    changed_by_admin_user_id BIGINT UNSIGNED NULL,
    created_at              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_option_price_history_point (product_option_value_id, sales_market_id, currency, effective_at),
    KEY idx_option_price_history_admin (changed_by_admin_user_id),
    KEY idx_option_price_history_market_time (sales_market_id, currency, effective_at),
    CONSTRAINT fk_option_price_history_value FOREIGN KEY (product_option_value_id)
        REFERENCES product_option_value (id) ON DELETE RESTRICT,
    CONSTRAINT fk_option_price_history_market FOREIGN KEY (sales_market_id)
        REFERENCES sales_market (id) ON DELETE RESTRICT,
    CONSTRAINT fk_option_price_history_currency FOREIGN KEY (currency)
        REFERENCES currency (code) ON DELETE RESTRICT,
    CONSTRAINT fk_option_price_history_admin FOREIGN KEY (changed_by_admin_user_id)
        REFERENCES admin_user (id) ON DELETE RESTRICT,
    CONSTRAINT ck_option_price_history_tax_included CHECK (tax_included IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

DELIMITER $$

CREATE TRIGGER trg_variant_price_history_no_update
BEFORE UPDATE ON variant_price_history
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Variant price history is append-only.';
END$$

CREATE TRIGGER trg_variant_price_history_no_delete
BEFORE DELETE ON variant_price_history
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Variant price history is append-only.';
END$$

CREATE TRIGGER trg_option_value_price_history_no_update
BEFORE UPDATE ON option_value_price_history
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Customer option price history is append-only.';
END$$

CREATE TRIGGER trg_option_value_price_history_no_delete
BEFORE DELETE ON option_value_price_history
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Customer option price history is append-only.';
END$$

DELIMITER ;
