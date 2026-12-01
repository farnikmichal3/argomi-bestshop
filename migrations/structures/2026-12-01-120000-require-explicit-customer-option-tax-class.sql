-- ArgoMi BestShop · F6-08 · Require explicit tax class on customer option values
-- Catalog writes the product's tax class explicitly for new values unless overridden.

ALTER TABLE product_option_value
    MODIFY COLUMN tax_class_id BIGINT UNSIGNED NOT NULL;
