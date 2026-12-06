-- F6-10c · safe customer message for a missing exact market/currency price (cs/en)
-- System defaults are inserted without overwriting customized translations.

SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO catalog_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('pricing.price_unavailable', 'cs', 'Cena není pro vybraný trh a měnu dostupná.', 'core', 0, NULL, 0),
    ('pricing.price_unavailable', 'en', 'A price is not available for the selected market and currency.', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE
    id = id;

COMMIT;
