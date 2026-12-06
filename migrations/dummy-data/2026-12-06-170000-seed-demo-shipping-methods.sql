-- F6-12b · Rozšířená demo nabídka způsobů dopravy.
-- Přidává tři aktivní metody a jejich ceny pro aktivní CZ trh.
-- Opakované spuštění zachovává existující překlady i ručně upravené ceny.
-- Neaktivní DE trh zůstává bez demo cen; žádný FX přepočet se neprovádí.

SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO shipping_method (code, tax_class_id, is_active, sort_order)
VALUES
    ('express_courier', 1, 1, 4),
    ('postal_delivery', 1, 1, 5),
    ('freight_delivery', 1, 1, 6)
ON DUPLICATE KEY UPDATE
    id = id;

INSERT INTO shipping_method_translation (shipping_method_id, locale, name)
SELECT method.id, seed.locale, seed.name
FROM (
    SELECT 'express_courier' AS code, 'cs' AS locale, 'Expresní kurýr' AS name
    UNION ALL SELECT 'express_courier', 'en', 'Express courier'
    UNION ALL SELECT 'postal_delivery', 'cs', 'Balíková služba'
    UNION ALL SELECT 'postal_delivery', 'en', 'Parcel delivery'
    UNION ALL SELECT 'freight_delivery', 'cs', 'Paletová přeprava'
    UNION ALL SELECT 'freight_delivery', 'en', 'Freight delivery'
) AS seed
INNER JOIN shipping_method AS method ON method.code = seed.code
WHERE NOT EXISTS (
    SELECT 1
    FROM shipping_method_translation AS existing
    WHERE existing.shipping_method_id = method.id
      AND existing.locale = seed.locale
);

INSERT INTO shipping_method_price
    (shipping_method_id, sales_market_id, currency, amount_minor, tax_included, free_from_minor)
SELECT
    method.id,
    market.id,
    seed.currency,
    seed.amount_minor,
    1,
    seed.free_from_minor
FROM (
    SELECT 'express_courier' AS code, 'CZK' AS currency, 15900 AS amount_minor, 350000 AS free_from_minor
    UNION ALL SELECT 'express_courier', 'EUR', 650, 14000
    UNION ALL SELECT 'postal_delivery', 'CZK', 5900, 120000
    UNION ALL SELECT 'postal_delivery', 'EUR', 250, 5000
    UNION ALL SELECT 'freight_delivery', 'CZK', 29900, NULL
    UNION ALL SELECT 'freight_delivery', 'EUR', 1190, NULL
) AS seed
INNER JOIN shipping_method AS method ON method.code = seed.code
INNER JOIN sales_market AS market
    ON market.code = 'CZ'
   AND market.is_active = 1
INNER JOIN sales_market_currency AS market_currency
    ON market_currency.sales_market_id = market.id
   AND market_currency.currency_code = seed.currency
WHERE NOT EXISTS (
    SELECT 1
    FROM shipping_method_price AS existing
    WHERE existing.shipping_method_id = method.id
      AND existing.sales_market_id = market.id
      AND existing.currency = seed.currency
);

DROP PROCEDURE IF EXISTS assert_demo_shipping_methods;

DELIMITER $$

CREATE PROCEDURE assert_demo_shipping_methods()
BEGIN
    DECLARE active_method_count INT DEFAULT 0;
    DECLARE active_price_count INT DEFAULT 0;
    DECLARE cz_market_id BIGINT UNSIGNED;

    SELECT id INTO cz_market_id
    FROM sales_market
    WHERE code = 'CZ'
      AND is_active = 1;

    IF cz_market_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Demo shipping requires the active CZ sales market.';
    END IF;

    SELECT COUNT(*) INTO active_method_count
    FROM shipping_method
    WHERE code IN ('personal_pickup', 'pickup_point', 'courier',
                   'express_courier', 'postal_delivery', 'freight_delivery')
      AND is_active = 1;

    IF active_method_count <> 6 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Demo shipping must contain six active shipping methods.';
    END IF;

    SELECT COUNT(*) INTO active_price_count
    FROM shipping_method_price AS price
    INNER JOIN shipping_method AS method ON method.id = price.shipping_method_id
    WHERE method.code IN ('express_courier', 'postal_delivery', 'freight_delivery')
      AND price.sales_market_id = cz_market_id
      AND price.currency IN ('CZK', 'EUR');

    IF active_price_count <> 6 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Every added demo shipping method must have CZK and EUR prices on the active CZ market.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM shipping_method_price AS price
        INNER JOIN shipping_method AS method ON method.id = price.shipping_method_id
        INNER JOIN sales_market AS market ON market.id = price.sales_market_id
        WHERE method.code IN ('express_courier', 'postal_delivery', 'freight_delivery')
          AND market.code = 'DE'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Demo shipping prices must not be copied to the inactive DE market.';
    END IF;
END$$

CALL assert_demo_shipping_methods()$$

DELIMITER ;

DROP PROCEDURE assert_demo_shipping_methods;

COMMIT;
