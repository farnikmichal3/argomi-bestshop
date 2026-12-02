-- ArgoMi BestShop · F6-30d-02b · Explicitní backfill legacy dat na trh CZ
-- Tato migrace následuje po všech dosavadních dummy-data seedech.
-- CZ je přiřazeno podle schválené identity původního českého storefrontu,
-- nikdy podle měny. Historické částky a objednávkové snapshoty se nemění.

UPDATE variant_price AS price
INNER JOIN sales_market AS market ON market.code = 'CZ'
SET price.sales_market_id = market.id
WHERE price.sales_market_id IS NULL;

UPDATE variant_price_history AS price_history
INNER JOIN sales_market AS market ON market.code = 'CZ'
SET price_history.sales_market_id = market.id
WHERE price_history.sales_market_id IS NULL;

UPDATE option_value_price AS option_price
INNER JOIN sales_market AS market ON market.code = 'CZ'
SET option_price.sales_market_id = market.id
WHERE option_price.sales_market_id IS NULL;

UPDATE shipping_method_price AS shipping_price
INNER JOIN sales_market AS market ON market.code = 'CZ'
SET shipping_price.sales_market_id = market.id
WHERE shipping_price.sales_market_id IS NULL;

-- Legacy košíky vznikly v jediném dosavadním českém storefrontu.
UPDATE cart AS legacy_cart
INNER JOIN sales_market AS market ON market.code = 'CZ'
SET legacy_cart.sales_market_id = market.id
WHERE legacy_cart.sales_market_id IS NULL;

-- Objednávky se mapují výhradně podle čtyř schválených demo identit.
-- Neúplný adresní snapshot ani měna nejsou zdrojem tržní identity.
UPDATE shop_order AS legacy_order
INNER JOIN sales_market AS market ON market.code = 'CZ'
SET legacy_order.sales_market_id = market.id
WHERE legacy_order.order_number IN (
    '2026-000001',
    '2026-000002',
    '2026-000003',
    '2026-000004'
)
  AND legacy_order.is_demo = 1
  AND legacy_order.sales_market_id IS NULL;

DROP PROCEDURE IF EXISTS assert_sales_market_legacy_backfill;

DELIMITER $$

CREATE PROCEDURE assert_sales_market_legacy_backfill()
BEGIN
    DECLARE cz_market_id BIGINT UNSIGNED;

    SELECT id INTO cz_market_id
    FROM sales_market
    WHERE code = 'CZ';

    IF cz_market_id IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Legacy market backfill requires the approved CZ market.';
    END IF;

    IF (
        SELECT COUNT(*)
        FROM shop_order
        WHERE order_number IN (
            '2026-000001',
            '2026-000002',
            '2026-000003',
            '2026-000004'
        )
          AND is_demo = 1
          AND sales_market_id = cz_market_id
    ) <> 4 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'All four explicitly approved demo orders must map to the CZ market.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM shop_order
        WHERE sales_market_id IS NULL
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'An order has no explicit sales market mapping; migration stopped instead of guessing.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM variant_price
        WHERE sales_market_id IS NULL
    ) OR EXISTS (
        SELECT 1
        FROM variant_price_history
        WHERE sales_market_id IS NULL
    ) OR EXISTS (
        SELECT 1
        FROM option_value_price
        WHERE sales_market_id IS NULL
    ) OR EXISTS (
        SELECT 1
        FROM shipping_method_price
        WHERE sales_market_id IS NULL
    ) OR EXISTS (
        SELECT 1
        FROM cart
        WHERE sales_market_id IS NULL
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Every existing price, price history row and legacy cart must have an explicit market.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM cart AS legacy_cart
        INNER JOIN sales_market AS market ON market.id = legacy_cart.sales_market_id
        WHERE market.code <> 'CZ'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Legacy carts must remain on the original CZ storefront.';
    END IF;

    IF EXISTS (
        SELECT 1
        FROM variant_price AS price
        INNER JOIN sales_market AS market ON market.id = price.sales_market_id
        WHERE market.code <> 'CZ'
    ) OR EXISTS (
        SELECT 1
        FROM variant_price_history AS price_history
        INNER JOIN sales_market AS market ON market.id = price_history.sales_market_id
        WHERE market.code <> 'CZ'
    ) OR EXISTS (
        SELECT 1
        FROM option_value_price AS option_price
        INNER JOIN sales_market AS market ON market.id = option_price.sales_market_id
        WHERE market.code <> 'CZ'
    ) OR EXISTS (
        SELECT 1
        FROM shipping_method_price AS shipping_price
        INNER JOIN sales_market AS market ON market.id = shipping_price.sales_market_id
        WHERE market.code <> 'CZ'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Legacy catalogue prices must remain on CZ; no prices may be copied to DE.';
    END IF;
END$$

CALL assert_sales_market_legacy_backfill()$$

DELIMITER ;

DROP PROCEDURE assert_sales_market_legacy_backfill;
