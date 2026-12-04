-- F6-30h-07-01 · Tax administration overview messages (cs/en).
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO admin_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('admin.navigation.tax', 'cs', 'Daně', 'core', 0, NULL, 0),
    ('admin.navigation.tax', 'en', 'Tax', 'core', 0, NULL, 0),
    ('tax.title', 'cs', 'Daňové profily', 'core', 0, NULL, 0),
    ('tax.title', 'en', 'Tax profiles', 'core', 0, NULL, 0),
    ('tax.market.title', 'cs', 'Obchodní kontext', 'core', 0, NULL, 0),
    ('tax.market.title', 'en', 'Sales context', 'core', 0, NULL, 0),
    ('tax.market.code', 'cs', 'Kód trhu', 'core', 0, NULL, 0),
    ('tax.market.code', 'en', 'Market code', 'core', 0, NULL, 0),
    ('tax.market.currency', 'cs', 'Měna', 'core', 0, NULL, 0),
    ('tax.market.currency', 'en', 'Currency', 'core', 0, NULL, 0),
    ('tax.market.apply', 'cs', 'Zobrazit', 'core', 0, NULL, 0),
    ('tax.market.apply', 'en', 'Show', 'core', 0, NULL, 0),
    ('tax.market.help', 'cs', 'Trh musí být aktivní a měna povolená pro tento trh. Neaktivní trhy nelze použít.', 'core', 0, NULL, 0),
    ('tax.market.help', 'en', 'The market must be active and the currency must be allowed for that market. Inactive markets cannot be used.', 'core', 0, NULL, 0),
    ('tax.market.invalid', 'cs', 'Vybraný trh nebo měna nejsou dostupné. Zkontroluj kód trhu a povolenou měnu.', 'core', 0, NULL, 0),
    ('tax.market.invalid', 'en', 'The selected market or currency is unavailable. Check the market code and allowed currency.', 'core', 0, NULL, 0),
    ('tax.market.unavailable', 'cs', 'Daňové profily se nyní nepodařilo načíst.', 'core', 0, NULL, 0),
    ('tax.market.unavailable', 'en', 'Tax profiles could not be loaded right now.', 'core', 0, NULL, 0),
    ('tax.profiles.title', 'cs', 'Profily a jejich verze', 'core', 0, NULL, 0),
    ('tax.profiles.title', 'en', 'Profiles and versions', 'core', 0, NULL, 0),
    ('tax.profiles.description', 'cs', 'Přehled konceptů a publikovaných verzí vybraného trhu.', 'core', 0, NULL, 0),
    ('tax.profiles.description', 'en', 'Draft and published versions for the selected market.', 'core', 0, NULL, 0),
    ('tax.profiles.code', 'cs', 'Kód profilu', 'core', 0, NULL, 0),
    ('tax.profiles.code', 'en', 'Profile code', 'core', 0, NULL, 0),
    ('tax.profiles.name', 'cs', 'Název', 'core', 0, NULL, 0),
    ('tax.profiles.name', 'en', 'Name', 'core', 0, NULL, 0),
    ('tax.profiles.scenario', 'cs', 'Scénář', 'core', 0, NULL, 0),
    ('tax.profiles.scenario', 'en', 'Scenario', 'core', 0, NULL, 0),
    ('tax.profiles.versions', 'cs', 'Verze', 'core', 0, NULL, 0),
    ('tax.profiles.versions', 'en', 'Versions', 'core', 0, NULL, 0),
    ('tax.profiles.empty', 'cs', 'Pro vybraný trh zatím nejsou vytvořeny žádné daňové profily.', 'core', 0, NULL, 0),
    ('tax.profiles.empty', 'en', 'No tax profiles have been created for this market yet.', 'core', 0, NULL, 0),
    ('tax.version.published', 'cs', 'Publikováno', 'core', 0, NULL, 0),
    ('tax.version.published', 'en', 'Published', 'core', 0, NULL, 0),
    ('tax.version.draft', 'cs', 'Koncept', 'core', 0, NULL, 0),
    ('tax.version.draft', 'en', 'Draft', 'core', 0, NULL, 0),
    ('tax.version.enabled', 'cs', 'Aktivní', 'core', 0, NULL, 0),
    ('tax.version.enabled', 'en', 'Enabled', 'core', 0, NULL, 0),
    ('tax.version.disabled', 'cs', 'Vypnuto', 'core', 0, NULL, 0),
    ('tax.version.disabled', 'en', 'Disabled', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE
    id = id;

COMMIT;
