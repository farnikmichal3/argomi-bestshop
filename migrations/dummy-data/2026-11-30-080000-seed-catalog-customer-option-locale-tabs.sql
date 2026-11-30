-- ArgoMi BestShop · F5-41 · Customer option locale tabs (cs/en)
-- Idempotent system translations; customized values are never overwritten.

SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO catalog_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('products.customer_options.option.title', 'cs', 'Volba zákazníka', 'core', 0, NULL, 0),
    ('products.customer_options.option.title', 'en', 'Customer option', 'core', 0, NULL, 0),
    ('products.customer_options.values.title', 'cs', 'Hodnoty volby', 'core', 0, NULL, 0),
    ('products.customer_options.values.title', 'en', 'Option values', 'core', 0, NULL, 0),
    ('products.customer_options.value.new', 'cs', 'Přidat hodnotu', 'core', 0, NULL, 0),
    ('products.customer_options.value.new', 'en', 'Add value', 'core', 0, NULL, 0),
    ('products.customer_options.option.new', 'cs', 'Přidat volbu', 'core', 0, NULL, 0),
    ('products.customer_options.option.new', 'en', 'Add option', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE
    id = id;

COMMIT;
