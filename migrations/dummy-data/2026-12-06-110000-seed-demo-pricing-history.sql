-- ArgoMi BestShop · F6-12 · úplná počáteční historie demo příplatků
-- Demo katalog již obsahuje 15 variant a jejich CZK/EUR ceny.
-- Tato migrace doplňuje chybějící počáteční auditní body zákaznických voleb.
-- Aktuální ceny ani existující auditní historii nikdy nepřepisuje.
-- DE zůstává neaktivní a žádné ceny se do něj nekopírují.

INSERT INTO option_value_price_history
    (product_option_value_id, sales_market_id, currency, delta_minor, tax_included,
     effective_at, change_source, note, admin_user_id)
SELECT
    current_price.product_option_value_id,
    current_price.sales_market_id,
    current_price.currency,
    current_price.delta_minor,
    current_price.tax_included,
    '2026-11-01 00:00:00.000000',
    'initial',
    'Počáteční demo cena zákaznické volby',
    NULL
FROM option_value_price AS current_price
INNER JOIN sales_market AS market
    ON market.id = current_price.sales_market_id
WHERE market.code = 'CZ'
  AND NOT EXISTS (
      SELECT 1
      FROM option_value_price_history AS history
      WHERE history.product_option_value_id = current_price.product_option_value_id
        AND history.sales_market_id = current_price.sales_market_id
        AND history.currency = current_price.currency
  );

DROP PROCEDURE IF EXISTS assert_demo_pricing_complete;

DELIMITER $$

CREATE PROCEDURE assert_demo_pricing_complete()
BEGIN
    DECLARE cz_market_id BIGINT UNSIGNED;

    SELECT id INTO cz_market_id
    FROM sales_market
    WHERE code = 'CZ'
      AND is_active = 1;

    IF cz_market_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Demo pricing requires the active CZ market.';
    END IF;

    IF (
        SELECT COUNT(*)
        FROM product_variant AS variant
        INNER JOIN product AS product ON product.id = variant.product_id
        WHERE product.id IN (1, 2, 3)
          AND product.status = 'active'
          AND variant.is_active = 1
    ) <> 15 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'The three demo products must contain exactly 15 active variants.';
    END IF;

    IF (
        SELECT COUNT(*)
        FROM variant_price AS price
        INNER JOIN product_variant AS variant ON variant.id = price.product_variant_id
        INNER JOIN product AS product ON product.id = variant.product_id
        WHERE product.id IN (1, 2, 3)
          AND variant.is_active = 1
          AND price.sales_market_id = cz_market_id
          AND price.currency IN ('CZK', 'EUR')
    ) <> 30 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Every active demo variant must have CZK and EUR prices on the CZ market.';
    END IF;

    IF (
        SELECT COUNT(*)
        FROM option_value_price AS price
        INNER JOIN product_option_value AS option_value
            ON option_value.id = price.product_option_value_id
        INNER JOIN product_option AS product_option
            ON product_option.id = option_value.product_option_id
        WHERE product_option.product_id = 1
          AND price.sales_market_id = cz_market_id
          AND price.currency IN ('CZK', 'EUR')
    ) <> 4 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Both demo print choices must have CZK and EUR price deltas.';
    END IF;

    IF (
        SELECT COUNT(*)
        FROM option_value_price_history AS history
        INNER JOIN product_option_value AS option_value
            ON option_value.id = history.product_option_value_id
        INNER JOIN product_option AS product_option
            ON product_option.id = option_value.product_option_id
        WHERE product_option.product_id = 1
          AND history.sales_market_id = cz_market_id
          AND history.currency IN ('CZK', 'EUR')
    ) <> 4 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Every demo customer-option price must have its initial audit history.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM variant_price AS price
        INNER JOIN sales_market AS market ON market.id = price.sales_market_id
        INNER JOIN product_variant AS variant ON variant.id = price.product_variant_id
        WHERE variant.product_id IN (1, 2, 3)
          AND market.code = 'DE'
    ) OR EXISTS (
        SELECT 1
        FROM option_value_price AS price
        INNER JOIN sales_market AS market ON market.id = price.sales_market_id
        INNER JOIN product_option_value AS option_value ON option_value.id = price.product_option_value_id
        INNER JOIN product_option AS product_option ON product_option.id = option_value.product_option_id
        WHERE product_option.product_id IN (1, 2, 3)
          AND market.code = 'DE'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Demo prices must not be copied to the inactive DE market.';
    END IF;
END$$

CALL assert_demo_pricing_complete()$$

DELIMITER ;

DROP PROCEDURE assert_demo_pricing_complete;
