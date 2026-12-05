-- ArgoMi BestShop · F6-08d · explicit tax-supply relationship for customer option values
-- Legacy and new values remain UNCLASSIFIED until a responsible admin classifies them.
-- The role is independent from tax_class_id and must never be inferred from price or option metadata.

ALTER TABLE product_option_value
    ADD COLUMN tax_supply_role VARCHAR(32) NOT NULL DEFAULT 'UNCLASSIFIED' AFTER tax_class_id,
    ADD CONSTRAINT ck_product_option_value_tax_supply_role
        CHECK (tax_supply_role IN (
            'UNCLASSIFIED',
            'ANCILLARY_TO_MAIN',
            'COMPOSITE_COMPONENT',
            'INDEPENDENT_SUPPLY'
        ));
