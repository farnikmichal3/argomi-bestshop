-- F6-12 · administration of variant and customer-option prices (cs/en)
-- System defaults are inserted without overwriting customized translations.

SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO catalog_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('products.pricing.title', 'cs', 'Ceny produktu', 'core', 0, NULL, 0),
    ('products.pricing.title', 'en', 'Product pricing', 'core', 0, NULL, 0),
    ('products.pricing.description', 'cs', 'Správa cen variant a cenových rozdílů zákaznických voleb pro konkrétní prodejní trh a měnu.', 'core', 0, NULL, 0),
    ('products.pricing.description', 'en', 'Manage variant prices and customer-option price deltas for an explicit sales market and currency.', 'core', 0, NULL, 0),
    ('products.pricing.back_to_product', 'cs', 'Zpět na produkt', 'core', 0, NULL, 0),
    ('products.pricing.back_to_product', 'en', 'Back to product', 'core', 0, NULL, 0),
    ('products.pricing.market_currency', 'cs', 'Prodejní trh a měna', 'core', 0, NULL, 0),
    ('products.pricing.market_currency', 'en', 'Sales market and currency', 'core', 0, NULL, 0),
    ('products.pricing.apply_market', 'cs', 'Zobrazit ceník', 'core', 0, NULL, 0),
    ('products.pricing.apply_market', 'en', 'Show price list', 'core', 0, NULL, 0),
    ('products.pricing.default_currency', 'cs', 'výchozí', 'core', 0, NULL, 0),
    ('products.pricing.default_currency', 'en', 'default', 'core', 0, NULL, 0),
    ('products.pricing.invalid_market', 'cs', 'Vybraný trh nebo měna již nejsou dostupné.', 'core', 0, NULL, 0),
    ('products.pricing.invalid_market', 'en', 'The selected market or currency is no longer available.', 'core', 0, NULL, 0),
    ('products.pricing.variant_prices', 'cs', 'Ceny variant', 'core', 0, NULL, 0),
    ('products.pricing.variant_prices', 'en', 'Variant prices', 'core', 0, NULL, 0),
    ('products.pricing.option_deltas', 'cs', 'Příplatky a slevy zákaznických voleb', 'core', 0, NULL, 0),
    ('products.pricing.option_deltas', 'en', 'Customer-option surcharges and discounts', 'core', 0, NULL, 0),
    ('products.pricing.variant', 'cs', 'Varianta', 'core', 0, NULL, 0),
    ('products.pricing.variant', 'en', 'Variant', 'core', 0, NULL, 0),
    ('products.pricing.sku', 'cs', 'SKU', 'core', 0, NULL, 0),
    ('products.pricing.sku', 'en', 'SKU', 'core', 0, NULL, 0),
    ('products.pricing.amount', 'cs', 'Cena', 'core', 0, NULL, 0),
    ('products.pricing.amount', 'en', 'Price', 'core', 0, NULL, 0),
    ('products.pricing.delta', 'cs', 'Cenový rozdíl', 'core', 0, NULL, 0),
    ('products.pricing.delta', 'en', 'Price delta', 'core', 0, NULL, 0),
    ('products.pricing.tax_included', 'cs', 'Cena včetně DPH', 'core', 0, NULL, 0),
    ('products.pricing.tax_included', 'en', 'Price includes tax', 'core', 0, NULL, 0),
    ('products.pricing.status', 'cs', 'Stav', 'core', 0, NULL, 0),
    ('products.pricing.status', 'en', 'Status', 'core', 0, NULL, 0),
    ('products.pricing.option', 'cs', 'Zákaznická volba', 'core', 0, NULL, 0),
    ('products.pricing.option', 'en', 'Customer option', 'core', 0, NULL, 0),
    ('products.pricing.value', 'cs', 'Hodnota', 'core', 0, NULL, 0),
    ('products.pricing.value', 'en', 'Value', 'core', 0, NULL, 0),
    ('products.pricing.missing', 'cs', 'Cena chybí', 'core', 0, NULL, 0),
    ('products.pricing.missing', 'en', 'Price missing', 'core', 0, NULL, 0),
    ('products.pricing.configured', 'cs', 'Nastaveno', 'core', 0, NULL, 0),
    ('products.pricing.configured', 'en', 'Configured', 'core', 0, NULL, 0),
    ('products.pricing.audit_note', 'cs', 'Poznámka k cenové změně', 'core', 0, NULL, 0),
    ('products.pricing.audit_note', 'en', 'Price change note', 'core', 0, NULL, 0),
    ('products.pricing.audit_note_help', 'cs', 'Poznámka se uloží do neměnné historie každé skutečné změny.', 'core', 0, NULL, 0),
    ('products.pricing.audit_note_help', 'en', 'The note is stored in the immutable history of every actual change.', 'core', 0, NULL, 0),
    ('products.pricing.save', 'cs', 'Uložit všechny ceny', 'core', 0, NULL, 0),
    ('products.pricing.save', 'en', 'Save all prices', 'core', 0, NULL, 0),
    ('products.pricing.save_error', 'cs', 'Ceny se nepodařilo uložit. Zkontroluj částky a oprávnění a zkus to znovu.', 'core', 0, NULL, 0),
    ('products.pricing.save_error', 'en', 'Prices could not be saved. Check the amounts and permissions, then try again.', 'core', 0, NULL, 0),
    ('products.pricing.save_success', 'cs', 'Ceník byl uložen.', 'core', 0, NULL, 0),
    ('products.pricing.save_success', 'en', 'The price list has been saved.', 'core', 0, NULL, 0),
    ('products.pricing.no_variants', 'cs', 'Produkt zatím nemá žádné vytvořené varianty.', 'core', 0, NULL, 0),
    ('products.pricing.no_variants', 'en', 'This product has no generated variants yet.', 'core', 0, NULL, 0),
    ('products.pricing.view_only', 'cs', 'Máš pouze oprávnění k prohlížení ceníku.', 'core', 0, NULL, 0),
    ('products.pricing.view_only', 'en', 'You have read-only access to this price list.', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE
    id = id;

COMMIT;
