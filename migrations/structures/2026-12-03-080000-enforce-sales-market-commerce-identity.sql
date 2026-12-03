-- ArgoMi BestShop · F6-30d-04 · Vynucení identity trhu v obchodních datech
-- Předchozí migrace a backfill již přiřadily každý existující záznam ke konkrétnímu trhu.
-- MODIFY ... NOT NULL záměrně zastaví migraci, pokud by se objevil nezmapovaný řádek.
-- Historické částky, měny, ID, časové údaje a objednávkové snapshoty se nemění.
--
-- Ceny jsou unikátní v rozsahu položka × trh × měna. Stejná položka tak může
-- mít nezávislou cenu v CZ/EUR a DE/EUR, ale ne dvě ceny v jednom trhu a měně.

ALTER TABLE variant_price
    MODIFY COLUMN sales_market_id BIGINT UNSIGNED NOT NULL,
    DROP INDEX uq_variant_price,
    ADD UNIQUE KEY uq_variant_price (product_variant_id, sales_market_id, currency);

ALTER TABLE variant_price_history
    MODIFY COLUMN sales_market_id BIGINT UNSIGNED NOT NULL,
    DROP INDEX uq_price_history_point,
    ADD UNIQUE KEY uq_price_history_point (product_variant_id, sales_market_id, currency, effective_at);

ALTER TABLE option_value_price
    MODIFY COLUMN sales_market_id BIGINT UNSIGNED NOT NULL,
    DROP INDEX uq_option_value_price,
    ADD UNIQUE KEY uq_option_value_price (product_option_value_id, sales_market_id, currency);

ALTER TABLE shipping_method_price
    MODIFY COLUMN sales_market_id BIGINT UNSIGNED NOT NULL,
    DROP INDEX uq_shipping_method_price,
    ADD UNIQUE KEY uq_shipping_method_price (shipping_method_id, sales_market_id, currency);

ALTER TABLE cart
    MODIFY COLUMN sales_market_id BIGINT UNSIGNED NOT NULL;

ALTER TABLE shop_order
    MODIFY COLUMN sales_market_id BIGINT UNSIGNED NOT NULL;
