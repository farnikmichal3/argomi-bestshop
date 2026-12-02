-- ArgoMi BestShop · F6-30d-02a · Přidání identity trhu do obchodních záznamů
-- Sloupce jsou dočasně nullable kvůli kompatibilitě dosavadní aplikační vrstvy
-- a starších demo seedů. F6-30d-03/04 doplní market context do zápisů
-- a teprve poté vynutí NOT NULL a tržní unikátní klíče.
--
-- Historické částky, měny, ID a časové údaje se touto migrací nemění.
-- Povolená kombinace trhu a měny je kontrolována složeným FK.

ALTER TABLE variant_price
    ADD COLUMN sales_market_id BIGINT UNSIGNED NULL AFTER product_variant_id,
    ADD KEY idx_variant_price_market_currency (sales_market_id, currency),
    ADD CONSTRAINT fk_variant_price_market_currency
        FOREIGN KEY (sales_market_id, currency)
        REFERENCES sales_market_currency (sales_market_id, currency_code)
        ON DELETE RESTRICT;

ALTER TABLE variant_price_history
    ADD COLUMN sales_market_id BIGINT UNSIGNED NULL AFTER product_variant_id,
    ADD KEY idx_variant_price_history_market_currency (sales_market_id, currency),
    ADD CONSTRAINT fk_variant_price_history_market_currency
        FOREIGN KEY (sales_market_id, currency)
        REFERENCES sales_market_currency (sales_market_id, currency_code)
        ON DELETE RESTRICT;

ALTER TABLE option_value_price
    ADD COLUMN sales_market_id BIGINT UNSIGNED NULL AFTER product_option_value_id,
    ADD KEY idx_option_value_price_market_currency (sales_market_id, currency),
    ADD CONSTRAINT fk_option_value_price_market_currency
        FOREIGN KEY (sales_market_id, currency)
        REFERENCES sales_market_currency (sales_market_id, currency_code)
        ON DELETE RESTRICT;

ALTER TABLE shipping_method_price
    ADD COLUMN sales_market_id BIGINT UNSIGNED NULL AFTER shipping_method_id,
    ADD KEY idx_shipping_method_price_market_currency (sales_market_id, currency),
    ADD CONSTRAINT fk_shipping_method_price_market_currency
        FOREIGN KEY (sales_market_id, currency)
        REFERENCES sales_market_currency (sales_market_id, currency_code)
        ON DELETE RESTRICT;

ALTER TABLE cart
    ADD COLUMN sales_market_id BIGINT UNSIGNED NULL AFTER customer_id,
    ADD KEY idx_cart_market_currency (sales_market_id, currency),
    ADD CONSTRAINT fk_cart_market_currency
        FOREIGN KEY (sales_market_id, currency)
        REFERENCES sales_market_currency (sales_market_id, currency_code)
        ON DELETE RESTRICT;

ALTER TABLE shop_order
    ADD COLUMN sales_market_id BIGINT UNSIGNED NULL AFTER customer_id,
    ADD KEY idx_shop_order_market_currency (sales_market_id, currency),
    ADD CONSTRAINT fk_shop_order_market_currency
        FOREIGN KEY (sales_market_id, currency)
        REFERENCES sales_market_currency (sales_market_id, currency_code)
        ON DELETE RESTRICT;
