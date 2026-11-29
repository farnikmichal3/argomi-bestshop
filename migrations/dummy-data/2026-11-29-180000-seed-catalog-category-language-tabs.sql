-- ArgoMi BestShop · F5-41 · Category editor language tabs (cs/en)
-- Idempotent system translations; customized values are never overwritten.

SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO catalog_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('categories.editor.translations', 'cs', 'Obsah podle jazyka', 'core', 0, NULL, 0),
    ('categories.editor.translations', 'en', 'Localized content', 'core', 0, NULL, 0),
    ('categories.editor.translations_description', 'cs', 'Vyber jazyk a vyplň název a popis kategorie. Jazyk administrace zůstává beze změny.', 'core', 0, NULL, 0),
    ('categories.editor.translations_description', 'en', 'Choose a language to edit the category name and description. The administration language remains unchanged.', 'core', 0, NULL, 0),
    ('categories.editor.languages_count', 'cs', 'aktivních jazyků', 'core', 0, NULL, 0),
    ('categories.editor.languages_count', 'en', 'active languages', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE
    id = id;

COMMIT;
