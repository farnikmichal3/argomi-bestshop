-- ArgoMi BestShop · F6-08 · Customer option value tax class labels (cs/en)
-- Idempotent system translations; customized values are never overwritten.

SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO catalog_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('products.customer_options.value.tax_class', 'cs', 'Daňová třída příplatku', 'core', 0, NULL, 0),
    ('products.customer_options.value.tax_class', 'en', 'Surcharge tax class', 'core', 0, NULL, 0),
    ('products.customer_options.value.tax_class_default', 'cs', 'Použít daňovou třídu produktu', 'core', 0, NULL, 0),
    ('products.customer_options.value.tax_class_default', 'en', 'Use product tax class', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE id = id;

COMMIT;
