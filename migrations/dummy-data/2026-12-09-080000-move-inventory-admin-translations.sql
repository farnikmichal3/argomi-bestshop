-- F6-24 · Move Inventory administration messages to the Admin owner domain.
-- Preserve every translation value and metadata field; the source rows are removed
-- only after the target insert succeeds. A target-key collision aborts the migration.

SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO admin_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated, updated_at, updated_by)
SELECT
    message_key, locale, message_text, source, is_customized, default_hash, is_outdated, updated_at, updated_by
FROM catalog_message_translation
WHERE message_key LIKE 'inventory.%';

DELETE FROM catalog_message_translation
WHERE message_key LIKE 'inventory.%';

COMMIT;
