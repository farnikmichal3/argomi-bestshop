-- ArgoMi BestShop · F5-36 · Demo product 5: custom printed mug
-- Idempotent demo data; existing customized rows are never overwritten.
-- Option surcharges are stored here; final price calculation belongs to Pricing (F6-08).

SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO product (code, status, type, tax_class_id)
VALUES ('mug-custom-print', 'active', 'physical', 1)
ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id);
SET @mug_product_id = LAST_INSERT_ID();

INSERT INTO product_translation
    (product_id, locale, name, slug, short_description, description, meta_title, meta_description)
VALUES
    (@mug_product_id, 'cs', 'Hrnek s vlastním potiskem', 'hrnek-s-vlastnim-potiskem',
     'Keramický hrnek s potiskem podle vašeho přání.',
     '<p>Vytvořte si vlastní hrnek. Zvolte umístění potisku a zadejte vlastní text.</p>',
     'Hrnek s vlastním potiskem', 'Keramický hrnek s vlastním potiskem.'),
    (@mug_product_id, 'en', 'Custom Printed Mug', 'custom-printed-mug',
     'A ceramic mug printed with your own design.',
     '<p>Create your own mug. Choose the print placement and enter your custom text.</p>',
     'Custom Printed Mug', 'Ceramic mug with your own print.')
ON DUPLICATE KEY UPDATE id = id;

INSERT INTO product_variant
    (product_id, sku, combination_hash, is_default, is_active, weight_g, sort_order)
SELECT @mug_product_id, 'MUG-CUSTOM-PRINT', SHA2('simple-product', 256), 1, 1, 350, 1
WHERE NOT EXISTS (
    SELECT 1 FROM product_variant
    WHERE product_id = @mug_product_id
      AND combination_hash = SHA2('simple-product', 256)
)
AND NOT EXISTS (
    SELECT 1 FROM product_variant WHERE sku = 'MUG-CUSTOM-PRINT'
);

SET @mug_variant_id = (
    SELECT id FROM product_variant
    WHERE product_id = @mug_product_id AND sku = 'MUG-CUSTOM-PRINT'
);

INSERT INTO variant_price (product_variant_id, currency, amount_minor, tax_included)
SELECT @mug_variant_id, 'CZK', 24900, 1
WHERE @mug_variant_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM variant_price
      WHERE product_variant_id = @mug_variant_id AND currency = 'CZK'
  );

INSERT INTO variant_price (product_variant_id, currency, amount_minor, tax_included)
SELECT @mug_variant_id, 'EUR', 990, 1
WHERE @mug_variant_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM variant_price
      WHERE product_variant_id = @mug_variant_id AND currency = 'EUR'
  );

INSERT INTO variant_price_history
    (product_variant_id, currency, amount_minor, tax_included, effective_at, change_source, note)
SELECT @mug_variant_id, 'CZK', 24900, 1, '2026-11-29 00:00:00.000000', 'initial', 'Počáteční demo cena hrnku'
WHERE @mug_variant_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM variant_price_history
      WHERE product_variant_id = @mug_variant_id
        AND currency = 'CZK'
        AND effective_at = '2026-11-29 00:00:00.000000'
  );

INSERT INTO variant_price_history
    (product_variant_id, currency, amount_minor, tax_included, effective_at, change_source, note)
SELECT @mug_variant_id, 'EUR', 990, 1, '2026-11-29 00:00:00.000000', 'initial', 'Počáteční demo cena hrnku'
WHERE @mug_variant_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM variant_price_history
      WHERE product_variant_id = @mug_variant_id
        AND currency = 'EUR'
        AND effective_at = '2026-11-29 00:00:00.000000'
  );

INSERT INTO stock_item
    (product_variant_id, track_stock, allow_backorder, quantity_on_hand, quantity_reserved)
SELECT @mug_variant_id, 1, 0, 30, 0
WHERE @mug_variant_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM stock_item WHERE product_variant_id = @mug_variant_id
  );

INSERT INTO product_option (product_id, code, type, is_required, sort_order)
VALUES
    (@mug_product_id, 'print_placement', 'choice', 1, 1),
    (@mug_product_id, 'print_text', 'text', 1, 2),
    (@mug_product_id, 'gift_wrap', 'choice', 0, 3)
ON DUPLICATE KEY UPDATE id = id;

SET @print_placement_option_id = (
    SELECT id FROM product_option WHERE product_id = @mug_product_id AND code = 'print_placement'
);
SET @print_text_option_id = (
    SELECT id FROM product_option WHERE product_id = @mug_product_id AND code = 'print_text'
);
SET @gift_wrap_option_id = (
    SELECT id FROM product_option WHERE product_id = @mug_product_id AND code = 'gift_wrap'
);

INSERT INTO product_option_translation (product_option_id, locale, name)
VALUES
    (@print_placement_option_id, 'cs', 'Umístění potisku'),
    (@print_placement_option_id, 'en', 'Print placement'),
    (@print_text_option_id, 'cs', 'Vlastní text potisku'),
    (@print_text_option_id, 'en', 'Custom print text'),
    (@gift_wrap_option_id, 'cs', 'Dárkové balení'),
    (@gift_wrap_option_id, 'en', 'Gift wrapping')
ON DUPLICATE KEY UPDATE id = id;

INSERT INTO product_option_value (product_option_id, code, sort_order)
VALUES
    (@print_placement_option_id, 'single_side', 1),
    (@print_placement_option_id, 'double_side', 2),
    (@gift_wrap_option_id, 'none', 1),
    (@gift_wrap_option_id, 'kraft_box', 2)
ON DUPLICATE KEY UPDATE id = id;

SET @single_side_value_id = (
    SELECT id FROM product_option_value WHERE product_option_id = @print_placement_option_id AND code = 'single_side'
);
SET @double_side_value_id = (
    SELECT id FROM product_option_value WHERE product_option_id = @print_placement_option_id AND code = 'double_side'
);
SET @no_wrap_value_id = (
    SELECT id FROM product_option_value WHERE product_option_id = @gift_wrap_option_id AND code = 'none'
);
SET @kraft_box_value_id = (
    SELECT id FROM product_option_value WHERE product_option_id = @gift_wrap_option_id AND code = 'kraft_box'
);

INSERT INTO product_option_value_translation (product_option_value_id, locale, label)
VALUES
    (@single_side_value_id, 'cs', 'Jednostranný potisk'),
    (@single_side_value_id, 'en', 'Single-sided print'),
    (@double_side_value_id, 'cs', 'Oboustranný potisk'),
    (@double_side_value_id, 'en', 'Double-sided print'),
    (@no_wrap_value_id, 'cs', 'Bez dárkového balení'),
    (@no_wrap_value_id, 'en', 'No gift wrapping'),
    (@kraft_box_value_id, 'cs', 'Dárková krabička'),
    (@kraft_box_value_id, 'en', 'Gift box')
ON DUPLICATE KEY UPDATE id = id;

INSERT INTO option_value_price (product_option_value_id, currency, delta_minor)
SELECT values_to_price.value_id, values_to_price.currency, values_to_price.delta_minor
FROM (
    SELECT @single_side_value_id AS value_id, 'CZK' AS currency, 0 AS delta_minor
    UNION ALL SELECT @single_side_value_id, 'EUR', 0
    UNION ALL SELECT @double_side_value_id, 'CZK', 5000
    UNION ALL SELECT @double_side_value_id, 'EUR', 200
    UNION ALL SELECT @no_wrap_value_id, 'CZK', 0
    UNION ALL SELECT @no_wrap_value_id, 'EUR', 0
    UNION ALL SELECT @kraft_box_value_id, 'CZK', 2500
    UNION ALL SELECT @kraft_box_value_id, 'EUR', 100
) AS values_to_price
WHERE values_to_price.value_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM option_value_price existing_price
      WHERE existing_price.product_option_value_id = values_to_price.value_id
        AND existing_price.currency = values_to_price.currency
  );

COMMIT;
