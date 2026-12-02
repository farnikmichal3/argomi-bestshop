-- Základní evidence prodejních trhů a jejich povolených měn.
-- Měna zůstává globálním ISO katalogem; výchozí měna je vlastností trhu.
-- DE se zakládá jako nepřipravený trh a nesmí být zatím použit k prodeji.

CREATE TABLE sales_market (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code           VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    country_code   CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    name           VARCHAR(100) NOT NULL,
    default_locale VARCHAR(10) NULL,
    is_active      TINYINT(1) NOT NULL DEFAULT 0,
    sort_order     INT NOT NULL DEFAULT 0,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sales_market_code (code),
    KEY idx_sales_market_country (country_code),
    KEY idx_sales_market_default_locale (default_locale),
    CONSTRAINT fk_sales_market_default_locale
        FOREIGN KEY (default_locale) REFERENCES language (code) ON DELETE RESTRICT,
    CONSTRAINT ck_sales_market_is_active CHECK (is_active IN (0, 1)),
    CONSTRAINT ck_sales_market_active_locale CHECK (is_active = 0 OR default_locale IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE sales_market_currency (
    sales_market_id BIGINT UNSIGNED NOT NULL,
    currency_code   CHAR(3) NOT NULL,
    is_default      TINYINT(1) NOT NULL DEFAULT 0,
    default_market_id BIGINT UNSIGNED
        GENERATED ALWAYS AS (IF(is_default = 1, sales_market_id, NULL)) STORED,
    PRIMARY KEY (sales_market_id, currency_code),
    UNIQUE KEY uq_sales_market_currency_default (default_market_id),
    KEY idx_sales_market_currency_currency (currency_code),
    CONSTRAINT fk_sales_market_currency_market
        FOREIGN KEY (sales_market_id) REFERENCES sales_market (id) ON DELETE RESTRICT,
    CONSTRAINT fk_sales_market_currency_currency
        FOREIGN KEY (currency_code) REFERENCES currency (code) ON DELETE RESTRICT,
    CONSTRAINT ck_sales_market_currency_is_default CHECK (is_default IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- CZ je dosavadní obchodní trh. cs je dostupný a aktivní jazyk.
-- DE se eviduje hned, ale zůstává neaktivní; jazyk de není zatím zaveden.
INSERT INTO sales_market (code, country_code, name, default_locale, is_active, sort_order)
VALUES
    ('CZ', 'CZ', 'Česká republika', 'cs', 1, 1),
    ('DE', 'DE', 'Deutschland', NULL, 0, 2);

INSERT INTO sales_market_currency (sales_market_id, currency_code, is_default)
SELECT id, 'CZK', 1 FROM sales_market WHERE code = 'CZ';

INSERT INTO sales_market_currency (sales_market_id, currency_code, is_default)
SELECT id, 'EUR', 0 FROM sales_market WHERE code = 'CZ';

INSERT INTO sales_market_currency (sales_market_id, currency_code, is_default)
SELECT id, 'EUR', 1 FROM sales_market WHERE code = 'DE';

DROP PROCEDURE IF EXISTS assert_sales_market_foundation;

DELIMITER $$

CREATE PROCEDURE assert_sales_market_foundation()
BEGIN
    IF (SELECT COUNT(*) FROM sales_market) <> 2
        OR (SELECT COUNT(*) FROM sales_market_currency) <> 3
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Sales market foundation must contain CZ, DE and exactly three allowed market currencies.';
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM sales_market AS market
        INNER JOIN sales_market_currency AS market_currency
            ON market_currency.sales_market_id = market.id
        WHERE market.code = 'CZ'
          AND market.country_code = 'CZ'
          AND market.is_active = 1
          AND market.default_locale = 'cs'
          AND market_currency.currency_code = 'CZK'
          AND market_currency.is_default = 1
    ) OR NOT EXISTS (
        SELECT 1
        FROM sales_market AS market
        INNER JOIN sales_market_currency AS market_currency
            ON market_currency.sales_market_id = market.id
        WHERE market.code = 'CZ'
          AND market_currency.currency_code = 'EUR'
          AND market_currency.is_default = 0
    ) OR NOT EXISTS (
        SELECT 1
        FROM sales_market AS market
        INNER JOIN sales_market_currency AS market_currency
            ON market_currency.sales_market_id = market.id
        WHERE market.code = 'DE'
          AND market.country_code = 'DE'
          AND market.is_active = 0
          AND market.default_locale IS NULL
          AND market_currency.currency_code = 'EUR'
          AND market_currency.is_default = 1
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Sales market currencies or activation defaults do not match the approved CZ/DE configuration.';
    END IF;
END$$

CALL assert_sales_market_foundation()$$

DELIMITER ;

DROP PROCEDURE assert_sales_market_foundation;
