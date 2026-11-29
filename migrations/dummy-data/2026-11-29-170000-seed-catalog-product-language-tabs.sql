-- ArgoMi BestShop · F5-41 · Product editor language tabs (cs/en)
-- Idempotent system translations; customized values are never overwritten.

SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO catalog_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('products.editor.translations', 'cs', 'Obsah podle jazyka', 'core', 0, NULL, 0),
    ('products.editor.translations', 'en', 'Localized content', 'core', 0, NULL, 0),
    ('products.editor.translations_description', 'cs', 'Vyber jazyk a vyplň název, popisy a SEO údaje. Jazyk administrace zůstává beze změny.', 'core', 0, NULL, 0),
    ('products.editor.translations_description', 'en', 'Choose a language to edit its name, descriptions and SEO fields. The administration language remains unchanged.', 'core', 0, NULL, 0),
    ('products.editor.languages_count', 'cs', 'aktivních jazyků', 'core', 0, NULL, 0),
    ('products.editor.languages_count', 'en', 'active languages', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE
    id = id;

COMMIT;
