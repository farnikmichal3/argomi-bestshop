-- ArgoMi BestShop · F5-35 · Demo product 4: localized book with one default variant
-- Idempotent demo data; existing customized rows are never overwritten.

SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO category (code, parent_id, sort_order, is_active)
VALUES ('books', NULL, 3, 1)
ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id);
SET @books_category_id = LAST_INSERT_ID();

INSERT INTO category_translation (category_id, locale, name, slug, description)
VALUES
    (@books_category_id, 'cs', 'Knihy', 'knihy', NULL),
    (@books_category_id, 'en', 'Books', 'books', NULL)
ON DUPLICATE KEY UPDATE id = id;

INSERT INTO attribute (code, type, unit_id, is_filterable, sort_order)
VALUES ('binding', 'enum', NULL, 0, 8)
ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id);
SET @binding_attribute_id = LAST_INSERT_ID();

INSERT INTO attribute_translation (attribute_id, locale, name)
VALUES
    (@binding_attribute_id, 'cs', 'Vazba'),
    (@binding_attribute_id, 'en', 'Binding')
ON DUPLICATE KEY UPDATE name = name;

INSERT INTO attribute_value (attribute_id, code, sort_order, meta)
VALUES (@binding_attribute_id, 'paperback', 1, NULL)
ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id);
SET @paperback_value_id = LAST_INSERT_ID();

INSERT INTO attribute_value_translation (attribute_value_id, locale, label)
VALUES
    (@paperback_value_id, 'cs', 'Brožovaná'),
    (@paperback_value_id, 'en', 'Paperback')
ON DUPLICATE KEY UPDATE label = label;

INSERT INTO product (code, status, type, tax_class_id)
VALUES ('book-online-retail', 'active', 'physical', 1)
ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id);
SET @book_product_id = LAST_INSERT_ID();

INSERT INTO product_translation
    (product_id, locale, name, slug, short_description, description, meta_title, meta_description)
VALUES
    (@book_product_id, 'cs', 'Základy online obchodu', 'zaklady-online-obchodu',
     'Praktická kniha o budování internetového obchodu.',
     '<p>Ukázkový produkt pro ověření jednoduchého katalogového detailu.</p>',
     'Základy online obchodu', 'Praktická kniha o internetovém obchodě.'),
    (@book_product_id, 'en', 'Foundations of Online Retail', 'foundations-of-online-retail',
     'A practical book about building an online store.',
     '<p>Demo product for testing a simple catalog detail.</p>',
     'Foundations of Online Retail', 'A practical book about online retail.')
ON DUPLICATE KEY UPDATE id = id;

INSERT INTO product_category (product_id, category_id, sort_order)
SELECT @book_product_id, @books_category_id, 0
WHERE NOT EXISTS (
    SELECT 1 FROM product_category
    WHERE product_id = @book_product_id AND category_id = @books_category_id
);

INSERT INTO product_variant_axis (product_id, attribute_id, sort_order)
SELECT @book_product_id, @binding_attribute_id, 1
WHERE NOT EXISTS (
    SELECT 1 FROM product_variant_axis
    WHERE product_id = @book_product_id AND attribute_id = @binding_attribute_id
);

INSERT INTO product_variant
    (product_id, sku, combination_hash, is_default, is_active, weight_g, sort_order)
SELECT @book_product_id, 'BOOK-ECOM-PB', SHA2('binding=paperback', 256), 1, 1, 420, 1
WHERE NOT EXISTS (
    SELECT 1 FROM product_variant
    WHERE product_id = @book_product_id
      AND combination_hash = SHA2('binding=paperback', 256)
)
AND NOT EXISTS (
    SELECT 1 FROM product_variant WHERE sku = 'BOOK-ECOM-PB'
);

SET @book_variant_id = (
    SELECT id FROM product_variant
    WHERE product_id = @book_product_id AND sku = 'BOOK-ECOM-PB'
);

INSERT INTO product_variant_attribute_value
    (product_variant_id, product_id, attribute_id, attribute_value_id, value_number, value_text)
SELECT @book_variant_id, @book_product_id, @binding_attribute_id, @paperback_value_id, NULL, NULL
WHERE @book_variant_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM product_variant_attribute_value
      WHERE product_variant_id = @book_variant_id
        AND attribute_id = @binding_attribute_id
  );

COMMIT;
