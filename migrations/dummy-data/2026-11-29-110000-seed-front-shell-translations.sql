-- F11-01 · Front shell translations (cs/en)
-- Idempotent seed; never overwrites customized or existing system translations.

SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO catalog_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('front.brand.name', 'cs', 'ArgoMi BestShop', 'core', 0, NULL, 0),
    ('front.brand.name', 'en', 'ArgoMi BestShop', 'core', 0, NULL, 0),
    ('front.skip', 'cs', 'Přejít na hlavní obsah', 'core', 0, NULL, 0),
    ('front.skip', 'en', 'Skip to main content', 'core', 0, NULL, 0),
    ('front.search.label', 'cs', 'Vyhledávání produktů', 'core', 0, NULL, 0),
    ('front.search.label', 'en', 'Product search', 'core', 0, NULL, 0),
    ('front.search.placeholder', 'cs', 'Vyhledávání bude dostupné po spuštění katalogu', 'core', 0, NULL, 0),
    ('front.search.placeholder', 'en', 'Search will be available when the catalog launches', 'core', 0, NULL, 0),
    ('front.menu.open', 'cs', 'Otevřít navigaci', 'core', 0, NULL, 0),
    ('front.menu.open', 'en', 'Open navigation', 'core', 0, NULL, 0),
    ('front.menu.close', 'cs', 'Zavřít navigaci', 'core', 0, NULL, 0),
    ('front.menu.close', 'en', 'Close navigation', 'core', 0, NULL, 0),
    ('front.navigation.label', 'cs', 'Hlavní navigace', 'core', 0, NULL, 0),
    ('front.navigation.label', 'en', 'Main navigation', 'core', 0, NULL, 0),
    ('front.navigation.home', 'cs', 'Domů', 'core', 0, NULL, 0),
    ('front.navigation.home', 'en', 'Home', 'core', 0, NULL, 0),
    ('front.footer.tagline', 'cs', 'Prostor pro váš budoucí online nákup.', 'core', 0, NULL, 0),
    ('front.footer.tagline', 'en', 'A place for your future online shopping.', 'core', 0, NULL, 0),
    ('front.home.meta_title', 'cs', 'Váš online obchod', 'core', 0, NULL, 0),
    ('front.home.meta_title', 'en', 'Your online shop', 'core', 0, NULL, 0),
    ('front.home.eyebrow', 'cs', 'ArgoMi BestShop', 'core', 0, NULL, 0),
    ('front.home.eyebrow', 'en', 'ArgoMi BestShop', 'core', 0, NULL, 0),
    ('front.home.title', 'cs', 'Váš nový prostor pro online nákupy.', 'core', 0, NULL, 0),
    ('front.home.title', 'en', 'Your new place for online shopping.', 'core', 0, NULL, 0),
    ('front.home.lead', 'cs', 'Připravujeme přehledný obchod, ve kterém snadno najdete to, co hledáte. Základem je kvalitní katalog, srozumitelné informace a pohodlný nákup.', 'core', 0, NULL, 0),
    ('front.home.lead', 'en', 'We are building a clear and convenient shop where you can easily find what you need, with a carefully structured catalog and useful product information.', 'core', 0, NULL, 0),
    ('front.home.note', 'cs', 'Veřejný katalog a nákupní funkce budeme zapojovat v dalších krocích vývoje.', 'core', 0, NULL, 0),
    ('front.home.note', 'en', 'The public catalog and shopping features will be connected in upcoming development steps.', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE
    id = id;

COMMIT;
