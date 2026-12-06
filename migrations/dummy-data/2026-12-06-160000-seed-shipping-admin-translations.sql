-- F6-12b · Administration of shipping prices (cs/en).
-- Idempotent system translations; customized values are never overwritten.

SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO admin_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('admin.navigation.shipping', 'cs', 'Doprava', 'core', 0, NULL, 0),
    ('admin.navigation.shipping', 'en', 'Shipping', 'core', 0, NULL, 0),
    ('admin.navigation.shipping_prices', 'cs', 'Ceník dopravy', 'core', 0, NULL, 0),
    ('admin.navigation.shipping_prices', 'en', 'Shipping prices', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE
    id = id;

INSERT INTO catalog_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('shipping.prices.title', 'cs', 'Ceník dopravy', 'core', 0, NULL, 0),
    ('shipping.prices.title', 'en', 'Shipping prices', 'core', 0, NULL, 0),
    ('shipping.prices.description', 'cs', 'Správa ceny a hranice dopravy zdarma pro konkrétní aktivní trh a měnu.', 'core', 0, NULL, 0),
    ('shipping.prices.description', 'en', 'Manage the shipping price and free-shipping threshold for an explicit active market and currency.', 'core', 0, NULL, 0),
    ('shipping.prices.method', 'cs', 'Způsob dopravy', 'core', 0, NULL, 0),
    ('shipping.prices.method', 'en', 'Shipping method', 'core', 0, NULL, 0),
    ('shipping.prices.current_configuration', 'cs', 'Cenové nastavení', 'core', 0, NULL, 0),
    ('shipping.prices.current_configuration', 'en', 'Price configuration', 'core', 0, NULL, 0),
    ('shipping.prices.free_from', 'cs', 'Doprava zdarma od', 'core', 0, NULL, 0),
    ('shipping.prices.free_from', 'en', 'Free shipping from', 'core', 0, NULL, 0),
    ('shipping.prices.amount_help', 'cs', 'Zadej nezápornou částku v měně vybraného trhu.', 'core', 0, NULL, 0),
    ('shipping.prices.amount_help', 'en', 'Enter a non-negative amount in the selected market currency.', 'core', 0, NULL, 0),
    ('shipping.prices.free_from_help', 'cs', 'Nech prázdné, pokud metoda nemá hranici dopravy zdarma.', 'core', 0, NULL, 0),
    ('shipping.prices.free_from_help', 'en', 'Leave empty if this method has no free-shipping threshold.', 'core', 0, NULL, 0),
    ('shipping.prices.save_error', 'cs', 'Ceník dopravy se nepodařilo uložit. Zkontroluj částky a oprávnění.', 'core', 0, NULL, 0),
    ('shipping.prices.save_error', 'en', 'Shipping prices could not be saved. Check the amounts and permissions.', 'core', 0, NULL, 0),
    ('shipping.prices.save_success', 'cs', 'Ceník dopravy byl uložen.', 'core', 0, NULL, 0),
    ('shipping.prices.save_success', 'en', 'Shipping prices have been saved.', 'core', 0, NULL, 0),
    ('shipping.prices.view_only', 'cs', 'Nemáš oprávnění upravovat ceník dopravy.', 'core', 0, NULL, 0),
    ('shipping.prices.view_only', 'en', 'You do not have permission to edit shipping prices.', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE
    id = id;

COMMIT;
