-- ArgoMi BestShop · F6-08a · tax classification of customer option values
-- Tax class belongs to the selected value, not to its currency-specific price.
-- Existing values inherit the tax class of their owning product.
-- Existing option price rows keep gross-price semantics for compatibility.

ALTER TABLE product_option_value
    ADD COLUMN tax_class_id BIGINT UNSIGNED NULL AFTER product_option_id;

UPDATE product_option_value AS option_value
INNER JOIN product_option AS product_option
    ON product_option.id = option_value.product_option_id
INNER JOIN product AS product
    ON product.id = product_option.product_id
SET option_value.tax_class_id = product.tax_class_id;

ALTER TABLE product_option_value
    MODIFY COLUMN tax_class_id BIGINT UNSIGNED NOT NULL DEFAULT 1,
    ADD KEY idx_product_option_value_tax_class (tax_class_id),
    ADD CONSTRAINT fk_product_option_value_tax_class
        FOREIGN KEY (tax_class_id) REFERENCES tax_class (id) ON DELETE RESTRICT;

ALTER TABLE option_value_price
    ADD COLUMN tax_included TINYINT(1) NOT NULL DEFAULT 1 AFTER delta_minor,
    ADD CONSTRAINT ck_option_value_price_tax_included CHECK (tax_included IN (0, 1));
