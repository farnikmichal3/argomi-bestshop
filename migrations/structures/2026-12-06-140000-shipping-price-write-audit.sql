-- F6-11b · Neměnná historie administrátorských cen dopravy.
-- Každá skutečná změna ceny nebo hranice dopravy zdarma má autora.
-- Historie je append-only a je součástí stejné transakce jako aktuální cena.

CREATE TABLE shipping_method_price_history (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shipping_method_id BIGINT UNSIGNED NOT NULL,
    sales_market_id    BIGINT UNSIGNED NOT NULL,
    currency           CHAR(3) NOT NULL,
    amount_minor       BIGINT NOT NULL,
    tax_included       TINYINT(1) NOT NULL,
    free_from_minor    BIGINT NULL,
    effective_at       DATETIME(6) NOT NULL,
    change_source      ENUM('initial','manual','promotion','import','system') NOT NULL,
    note               VARCHAR(500) NULL,
    admin_user_id      BIGINT UNSIGNED NOT NULL,
    created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_shipping_price_history_point (shipping_method_id, sales_market_id, currency, effective_at),
    KEY idx_shipping_price_history_admin (admin_user_id),
    KEY idx_shipping_price_history_market_time (sales_market_id, currency, effective_at),
    CONSTRAINT fk_shipping_price_history_method FOREIGN KEY (shipping_method_id)
        REFERENCES shipping_method (id) ON DELETE RESTRICT,
    CONSTRAINT fk_shipping_price_history_market FOREIGN KEY (sales_market_id)
        REFERENCES sales_market (id) ON DELETE RESTRICT,
    CONSTRAINT fk_shipping_price_history_currency FOREIGN KEY (currency)
        REFERENCES currency (code) ON DELETE RESTRICT,
    CONSTRAINT fk_shipping_price_history_admin FOREIGN KEY (admin_user_id)
        REFERENCES admin_user (id) ON DELETE RESTRICT,
    CONSTRAINT ck_shipping_price_history_amount CHECK (amount_minor >= 0),
    CONSTRAINT ck_shipping_price_history_free_from CHECK (free_from_minor IS NULL OR free_from_minor >= 0),
    CONSTRAINT ck_shipping_price_history_tax_included CHECK (tax_included IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

DELIMITER $$

CREATE TRIGGER trg_shipping_price_history_no_update
BEFORE UPDATE ON shipping_method_price_history
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Shipping price history is append-only.';
END$$

CREATE TRIGGER trg_shipping_price_history_no_delete
BEFORE DELETE ON shipping_method_price_history
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Shipping price history is append-only.';
END$$

DELIMITER ;
