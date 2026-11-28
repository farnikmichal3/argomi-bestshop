-- ArgoMi BestShop · F5-32 · Catalog product image management messages (cs/en)
-- Idempotent seed; existing system and customized translations remain unchanged.

SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO catalog_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('products.images.title', 'cs', 'Obrázky produktu', 'core', 0, NULL, 0),
    ('products.images.title', 'en', 'Product images', 'core', 0, NULL, 0),
    ('products.images.description', 'cs', 'Spravujte obrázky přiřazené k produktu a jeho variantám. Soubory a jejich publikování zůstávají ve správě knihovny médií.', 'core', 0, NULL, 0),
    ('products.images.description', 'en', 'Manage images assigned to the product and its variants. Files and publication remain managed by the media library.', 'core', 0, NULL, 0),
    ('products.images.manage', 'cs', 'Spravovat obrázky', 'core', 0, NULL, 0),
    ('products.images.manage', 'en', 'Manage images', 'core', 0, NULL, 0),
    ('products.images.empty', 'cs', 'K produktu zatím nejsou přiřazeny žádné obrázky.', 'core', 0, NULL, 0),
    ('products.images.empty', 'en', 'No images have been assigned to this product yet.', 'core', 0, NULL, 0),
    ('products.images.primary', 'cs', 'Hlavní obrázek', 'core', 0, NULL, 0),
    ('products.images.primary', 'en', 'Primary image', 'core', 0, NULL, 0),
    ('products.images.product_level', 'cs', 'Obrázek produktu', 'core', 0, NULL, 0),
    ('products.images.product_level', 'en', 'Product image', 'core', 0, NULL, 0),
    ('products.images.variant', 'cs', 'Obrázek varianty', 'core', 0, NULL, 0),
    ('products.images.variant', 'en', 'Variant image', 'core', 0, NULL, 0),
    ('products.images.form.title', 'cs', 'Upravit přiřazení obrázku', 'core', 0, NULL, 0),
    ('products.images.form.title', 'en', 'Edit image assignment', 'core', 0, NULL, 0),
    ('products.images.form.image', 'cs', 'Přiřazený obrázek', 'core', 0, NULL, 0),
    ('products.images.form.image', 'en', 'Assigned image', 'core', 0, NULL, 0),
    ('products.images.form.alt_text', 'cs', 'Alternativní text (ALT)', 'core', 0, NULL, 0),
    ('products.images.form.alt_text', 'en', 'Alternative text (ALT)', 'core', 0, NULL, 0),
    ('products.images.form.sort_order', 'cs', 'Pořadí zobrazení', 'core', 0, NULL, 0),
    ('products.images.form.sort_order', 'en', 'Display order', 'core', 0, NULL, 0),
    ('products.images.form.action', 'cs', 'Akce', 'core', 0, NULL, 0),
    ('products.images.form.action', 'en', 'Action', 'core', 0, NULL, 0),
    ('products.images.form.action.update', 'cs', 'Upravit údaje', 'core', 0, NULL, 0),
    ('products.images.form.action.update', 'en', 'Update details', 'core', 0, NULL, 0),
    ('products.images.form.action.primary', 'cs', 'Nastavit jako hlavní', 'core', 0, NULL, 0),
    ('products.images.form.action.primary', 'en', 'Set as primary', 'core', 0, NULL, 0),
    ('products.images.form.action.remove', 'cs', 'Odebrat přiřazení', 'core', 0, NULL, 0),
    ('products.images.form.action.remove', 'en', 'Remove assignment', 'core', 0, NULL, 0),
    ('products.images.form.submit', 'cs', 'Provést akci', 'core', 0, NULL, 0),
    ('products.images.form.submit', 'en', 'Apply action', 'core', 0, NULL, 0),
    ('products.images.form.error.invalid', 'cs', 'Údaje o obrázku nejsou platné. Zkontrolujte výběr a pořadí zobrazení.', 'core', 0, NULL, 0),
    ('products.images.form.error.invalid', 'en', 'The image details are invalid. Check the selection and display order.', 'core', 0, NULL, 0),
    ('products.images.form.removed', 'cs', 'Přiřazení obrázku bylo odebráno.', 'core', 0, NULL, 0),
    ('products.images.form.removed', 'en', 'The image assignment was removed.', 'core', 0, NULL, 0),
    ('products.images.form.primary_set', 'cs', 'Hlavní obrázek byl změněn.', 'core', 0, NULL, 0),
    ('products.images.form.primary_set', 'en', 'The primary image was changed.', 'core', 0, NULL, 0),
    ('products.images.form.updated', 'cs', 'Údaje obrázku byly uloženy.', 'core', 0, NULL, 0),
    ('products.images.form.updated', 'en', 'Image details have been saved.', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE
    id = id;

COMMIT;
