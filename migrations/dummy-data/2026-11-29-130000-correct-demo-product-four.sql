-- ArgoMi BestShop · F5-35 · correct demo product 4 to a simple book
-- Forward-only correction: the original seed may already be applied locally.
-- Existing customized prices and stock records are never overwritten.

SET NAMES utf8mb4;

START TRANSACTION;

SET @book_product_id = (
    SELECT id FROM product WHERE code = 'book-online-retail'
);

SET @book_variant_id = (
    SELECT id FROM product_variant
    WHERE product_id = @book_product_id AND sku = 'BOOK-ECOM-PB'
);

-- A simple product has no variant axes or variant attribute values.
-- Remove dependent values explicitly; this also makes the correction robust
-- if a database has legacy rows that were not removed by FK cascade.
DELETE FROM product_variant_attribute_value
WHERE product_id = @book_product_id
  AND attribute_id = (
      SELECT id FROM attribute WHERE code = 'binding'
  );

DELETE FROM product_variant_axis
WHERE product_id = @book_product_id
  AND attribute_id = (
      SELECT id FROM attribute WHERE code = 'binding'
  );

-- Use a stable hash for the single, non-configurable variant.
UPDATE product_variant
SET combination_hash = SHA2('simple-product', 256)
WHERE id = @book_variant_id
  AND combination_hash <> SHA2('simple-product', 256);

-- Fixed catalog prices in both currencies already used by the demo catalog.
INSERT INTO variant_price (product_variant_id, currency, amount_minor, tax_included)
SELECT @book_variant_id, prices.currency, prices.amount_minor, 1
FROM (
    SELECT 'CZK' AS currency, 29900 AS amount_minor
    UNION ALL
    SELECT 'EUR', 1199
) AS prices
WHERE @book_variant_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1
      FROM variant_price existing
      WHERE existing.product_variant_id = @book_variant_id
        AND existing.currency = prices.currency
  );

-- Record the initial price point without duplicating an existing history entry.
INSERT INTO variant_price_history
    (product_variant_id, currency, amount_minor, tax_included, effective_at, change_source, note)
SELECT vp.product_variant_id, vp.currency, vp.amount_minor, vp.tax_included,
       '2026-11-29 00:00:00.000000', 'initial', 'F5-35 demo book initial price'
FROM variant_price vp
WHERE vp.product_variant_id = @book_variant_id
  AND NOT EXISTS (
      SELECT 1
      FROM variant_price_history history
      WHERE history.product_variant_id = vp.product_variant_id
        AND history.currency = vp.currency
        AND history.effective_at = '2026-11-29 00:00:00.000000'
  );

-- Initial stock: 25 copies. Never overwrite an existing stock record.
INSERT INTO stock_item
    (product_variant_id, track_stock, allow_backorder, quantity_on_hand, quantity_reserved)
SELECT @book_variant_id, 1, 0, 25.000, 0.000
WHERE @book_variant_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM stock_item WHERE product_variant_id = @book_variant_id
  );

COMMIT;
