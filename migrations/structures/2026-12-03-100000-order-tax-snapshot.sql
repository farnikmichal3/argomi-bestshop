-- =============================================================================
-- ArgoMi BestShop · F6-30f-02 · Neměnný daňový snapshot objednávky
-- MySQL 8.0.16+ · InnoDB
--
-- Historické uzavřené objednávky nemají kompletní TaxContext ani rozhodnutí.
-- Označíme je LEGACY_UNAVAILABLE; žádné daňové údaje zpětně nedopočítáváme.
-- Nové objednávky lze uzavřít pouze s kompletním snapshotem a rozpadovými řádky.
-- =============================================================================

ALTER TABLE shop_order
    ADD COLUMN tax_snapshot_status ENUM('PENDING', 'COMPLETE', 'LEGACY_UNAVAILABLE')
        NOT NULL DEFAULT 'PENDING' AFTER prices_include_tax,
    ADD COLUMN tax_snapshot_version SMALLINT UNSIGNED NULL
        AFTER tax_snapshot_status,
    ADD COLUMN tax_context_snapshot JSON NULL
        AFTER tax_snapshot_version,
    ADD COLUMN tax_resolution_snapshot JSON NULL
        AFTER tax_context_snapshot,
    ADD COLUMN tax_snapshot_hash BINARY(32) NULL
        AFTER tax_resolution_snapshot,
    ADD COLUMN tax_snapshot_created_at DATETIME NULL
        AFTER tax_snapshot_hash;

-- Zachováme všechny historické částky a objednávkové údaje beze změny.
UPDATE shop_order
SET tax_snapshot_status = 'LEGACY_UNAVAILABLE'
WHERE placed_at IS NOT NULL;

ALTER TABLE shop_order
    ADD CONSTRAINT ck_shop_order_tax_snapshot_complete
        CHECK (
            tax_snapshot_status <> 'COMPLETE'
            OR (
                tax_snapshot_version IS NOT NULL
                AND tax_context_snapshot IS NOT NULL
                AND JSON_TYPE(tax_context_snapshot) = 'OBJECT'
                AND tax_resolution_snapshot IS NOT NULL
                AND JSON_TYPE(tax_resolution_snapshot) = 'OBJECT'
                AND tax_snapshot_hash IS NOT NULL
                AND tax_snapshot_created_at IS NOT NULL
            )
        ),
    ADD CONSTRAINT ck_shop_order_tax_snapshot_legacy
        CHECK (
            tax_snapshot_status <> 'LEGACY_UNAVAILABLE'
            OR placed_at IS NOT NULL
        ),
    ADD CONSTRAINT ck_shop_order_tax_snapshot_pending
        CHECK (
            tax_snapshot_status <> 'PENDING'
            OR placed_at IS NULL
        );

-- Složené unikátní klíče umožní vynutit, že zdroj daňové komponenty
-- patří do stejné objednávky jako samotná komponenta.
ALTER TABLE shop_order_item
    ADD UNIQUE KEY uq_shop_order_item_id_order (id, shop_order_id);

ALTER TABLE shop_order_adjustment
    ADD UNIQUE KEY uq_shop_order_adjustment_id_order (id, shop_order_id);

CREATE TABLE shop_order_tax_component (
    id                          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    shop_order_id               BIGINT UNSIGNED NOT NULL,
    shop_order_item_id          BIGINT UNSIGNED NULL,
    shop_order_adjustment_id    BIGINT UNSIGNED NULL,
    component_no                SMALLINT UNSIGNED NOT NULL,
    supply_group_key            CHAR(26) NOT NULL,
    supply_role                 ENUM(
                                    'MAIN_SUPPLY',
                                    'ANCILLARY_TO_MAIN',
                                    'COMPOSITE_COMPONENT',
                                    'INDEPENDENT_SUPPLY'
                                ) NOT NULL,
    jurisdiction_code           CHAR(2) NOT NULL,
    tax_regime_code             VARCHAR(40) NOT NULL,
    tax_treatment_code          VARCHAR(40) NOT NULL,
    tax_class_code_snapshot     VARCHAR(64) NOT NULL,
    tax_profile_code_snapshot   VARCHAR(64) NULL,
    tax_profile_version_no      INT UNSIGNED NULL,
    tax_rule_code_snapshot      VARCHAR(64) NOT NULL,
    tax_point_date              DATE NOT NULL,
    tax_rate_bp                 INT UNSIGNED NOT NULL,
    tax_included                 TINYINT(1) NOT NULL,
    taxable_net_minor           BIGINT NOT NULL,
    tax_minor                   BIGINT NOT NULL,
    gross_minor                 BIGINT NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_order_tax_component_item (shop_order_item_id, component_no),
    UNIQUE KEY uq_order_tax_component_adjustment (shop_order_adjustment_id, component_no),
    KEY idx_order_tax_component_order (shop_order_id),
    CONSTRAINT fk_order_tax_component_item
        FOREIGN KEY (shop_order_item_id, shop_order_id)
        REFERENCES shop_order_item (id, shop_order_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_order_tax_component_adjustment
        FOREIGN KEY (shop_order_adjustment_id, shop_order_id)
        REFERENCES shop_order_adjustment (id, shop_order_id)
        ON DELETE CASCADE,
    CONSTRAINT ck_order_tax_component_single_source
        CHECK (
            (shop_order_item_id IS NOT NULL AND shop_order_adjustment_id IS NULL)
            OR
            (shop_order_item_id IS NULL AND shop_order_adjustment_id IS NOT NULL)
        ),
    CONSTRAINT ck_order_tax_component_tax_included
        CHECK (tax_included IN (0, 1)),
    CONSTRAINT ck_order_tax_component_amounts
        CHECK (gross_minor = taxable_net_minor + tax_minor)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

DELIMITER $$

CREATE TRIGGER trg_shop_order_bu_tax_snapshot
BEFORE UPDATE ON shop_order
FOR EACH ROW
BEGIN
    DECLARE v_invalid_items BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_invalid_adjustments BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_components_tax DECIMAL(65,0) DEFAULT 0;

    IF OLD.placed_at IS NOT NULL THEN
        IF NOT (NEW.tax_snapshot_status <=> OLD.tax_snapshot_status)
            OR NOT (NEW.tax_snapshot_version <=> OLD.tax_snapshot_version)
            OR NOT (NEW.tax_context_snapshot <=> OLD.tax_context_snapshot)
            OR NOT (NEW.tax_resolution_snapshot <=> OLD.tax_resolution_snapshot)
            OR NOT (NEW.tax_snapshot_hash <=> OLD.tax_snapshot_hash)
            OR NOT (NEW.tax_snapshot_created_at <=> OLD.tax_snapshot_created_at)
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'The tax snapshot of a placed order is immutable.';
        END IF;
    ELSEIF NEW.placed_at IS NOT NULL THEN
        IF NEW.tax_snapshot_status <> 'COMPLETE'
            OR NEW.tax_snapshot_version IS NULL
            OR NEW.tax_context_snapshot IS NULL
            OR NEW.tax_resolution_snapshot IS NULL
            OR NEW.tax_snapshot_hash IS NULL
            OR NEW.tax_snapshot_created_at IS NULL
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'A new order requires a complete tax snapshot before placement.';
        END IF;

        SELECT COUNT(*)
          INTO v_invalid_items
          FROM shop_order_item AS item
          LEFT JOIN (
              SELECT
                  shop_order_item_id,
                  COUNT(*) AS component_count,
                  SUM(taxable_net_minor) AS net_minor,
                  SUM(tax_minor) AS tax_minor,
                  SUM(gross_minor) AS gross_minor
              FROM shop_order_tax_component
              WHERE shop_order_item_id IS NOT NULL
              GROUP BY shop_order_item_id
          ) AS component ON component.shop_order_item_id = item.id
         WHERE item.shop_order_id = OLD.id
           AND (
               component.component_count IS NULL
               OR component.net_minor <> item.line_net_minor
               OR component.tax_minor <> item.line_tax_minor
               OR component.gross_minor <> item.line_gross_minor
           );

        IF v_invalid_items > 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Order item tax components do not match the item snapshot.';
        END IF;

        SELECT COUNT(*)
          INTO v_invalid_adjustments
          FROM shop_order_adjustment AS adjustment
          LEFT JOIN (
              SELECT
                  shop_order_adjustment_id,
                  COUNT(*) AS component_count,
                  SUM(taxable_net_minor) AS net_minor,
                  SUM(tax_minor) AS tax_minor,
                  SUM(gross_minor) AS gross_minor
              FROM shop_order_tax_component
              WHERE shop_order_adjustment_id IS NOT NULL
              GROUP BY shop_order_adjustment_id
          ) AS component ON component.shop_order_adjustment_id = adjustment.id
         WHERE adjustment.shop_order_id = OLD.id
           AND (
               component.component_count IS NULL
               OR component.net_minor <> adjustment.amount_net_minor
               OR component.tax_minor <> adjustment.amount_tax_minor
               OR component.gross_minor <> adjustment.amount_gross_minor
           );

        IF v_invalid_adjustments > 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Order adjustment tax components do not match the adjustment snapshot.';
        END IF;

        SELECT COALESCE(SUM(tax_minor), 0)
          INTO v_components_tax
          FROM shop_order_tax_component
         WHERE shop_order_id = OLD.id;

        IF v_components_tax <> NEW.tax_total_minor THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Order tax components do not match the order tax total.';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_order_tax_component_bi_snapshot
BEFORE INSERT ON shop_order_tax_component
FOR EACH ROW
BEGIN
    DECLARE v_placed_at DATETIME;
    DECLARE v_snapshot_status VARCHAR(32);

    SELECT placed_at, tax_snapshot_status
      INTO v_placed_at, v_snapshot_status
      FROM shop_order
     WHERE id = NEW.shop_order_id
     FOR UPDATE;

    IF v_placed_at IS NOT NULL OR v_snapshot_status = 'LEGACY_UNAVAILABLE' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Tax components cannot be added to a closed or legacy order.';
    END IF;
END$$

CREATE TRIGGER trg_order_tax_component_bu_snapshot
BEFORE UPDATE ON shop_order_tax_component
FOR EACH ROW
BEGIN
    DECLARE v_placed_at DATETIME;

    IF NEW.shop_order_id <> OLD.shop_order_id THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'A tax component cannot be moved to another order.';
    END IF;

    SELECT placed_at
      INTO v_placed_at
      FROM shop_order
     WHERE id = OLD.shop_order_id
     FOR UPDATE;

    IF v_placed_at IS NOT NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Tax components of a placed order are immutable.';
    END IF;
END$$

CREATE TRIGGER trg_order_tax_component_bd_snapshot
BEFORE DELETE ON shop_order_tax_component
FOR EACH ROW
BEGIN
    DECLARE v_placed_at DATETIME;

    SELECT placed_at
      INTO v_placed_at
      FROM shop_order
     WHERE id = OLD.shop_order_id
     FOR UPDATE;

    IF v_placed_at IS NOT NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Tax components of a placed order are immutable.';
    END IF;
END$$

DELIMITER ;
