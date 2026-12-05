-- ArgoMi BestShop · F6-08d · customer option tax supply role labels (cs/en)
-- Idempotent system translations; customized values are never overwritten.

SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO catalog_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('products.customer_options.value.tax_supply_role', 'cs', 'Vztah k hlavnímu plnění', 'core', 0, NULL, 0),
    ('products.customer_options.value.tax_supply_role', 'en', 'Relationship to main supply', 'core', 0, NULL, 0),
    ('products.customer_options.value.tax_supply_role_help', 'cs', 'Určete podle skutečné obchodní povahy volby. Neodvozujte ji z ceny ani daňové třídy. Neurčeno blokuje automatické daňové rozhodnutí.', 'core', 0, NULL, 0),
    ('products.customer_options.value.tax_supply_role_help', 'en', 'Classify the actual commercial relationship. Do not infer it from price or tax class. Unclassified blocks automatic tax decisions.', 'core', 0, NULL, 0),
    ('products.customer_options.value.tax_supply_role.unclassified', 'cs', 'Neurčeno – blokuje automatické zdanění', 'core', 0, NULL, 0),
    ('products.customer_options.value.tax_supply_role.unclassified', 'en', 'Unclassified – blocks automatic tax calculation', 'core', 0, NULL, 0),
    ('products.customer_options.value.tax_supply_role.ancillary_to_main', 'cs', 'Vedlejší plnění k hlavnímu produktu', 'core', 0, NULL, 0),
    ('products.customer_options.value.tax_supply_role.ancillary_to_main', 'en', 'Ancillary to the main supply', 'core', 0, NULL, 0),
    ('products.customer_options.value.tax_supply_role.composite_component', 'cs', 'Součást jediného složeného plnění', 'core', 0, NULL, 0),
    ('products.customer_options.value.tax_supply_role.composite_component', 'en', 'Component of a single composite supply', 'core', 0, NULL, 0),
    ('products.customer_options.value.tax_supply_role.independent_supply', 'cs', 'Samostatné plnění', 'core', 0, NULL, 0),
    ('products.customer_options.value.tax_supply_role.independent_supply', 'en', 'Independent supply', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE id = id;

COMMIT;
