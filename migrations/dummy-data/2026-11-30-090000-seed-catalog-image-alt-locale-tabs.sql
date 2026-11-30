-- ArgoMi BestShop · F5-41 · ALT text locale editor guidance (cs/en)
-- Idempotent system translations; customized values are never overwritten.

SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO admin_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('media.assign.alt_text_description', 'cs', 'Vyplň alternativní text obrázku samostatně pro každý aktivní jazyk. Text se uloží k přiřazení obrázku k produktu.', 'core', 0, NULL, 0),
    ('media.assign.alt_text_description', 'en', 'Enter the image alternative text separately for each active language. The text is stored with the product image assignment.', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE
    id = id;

INSERT INTO catalog_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('products.images.form.alt_text_description', 'cs', 'Uprav alternativní text vybraného obrázku pro jednotlivé aktivní jazyky.', 'core', 0, NULL, 0),
    ('products.images.form.alt_text_description', 'en', 'Edit the selected image alternative text for each active language.', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE
    id = id;

COMMIT;
