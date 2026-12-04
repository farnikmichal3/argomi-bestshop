-- =============================================================================
-- ArgoMi BestShop · F6-30e-03f · Controlled HMAC blind-index reindex
-- MySQL 8.0.16+ · InnoDB
--
-- A reindex changes only the HMAC blind index and its key version. AEAD
-- ciphertext, nonce and encryption-key version remain immutable. Each change
-- must reference an append-only audit event created in the same transaction.
-- =============================================================================

CREATE TABLE tax_registration_blind_index_reindex_event (
    id                              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tax_registration_id             BIGINT UNSIGNED NOT NULL,
    previous_key_version            VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    new_key_version                 VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    recorded_at                     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tax_registration_reindex_event_id_registration (id, tax_registration_id),
    KEY idx_tax_registration_reindex_history (tax_registration_id, recorded_at, id),
    CONSTRAINT fk_tax_registration_reindex_event_registration
        FOREIGN KEY (tax_registration_id) REFERENCES tax_registration (id) ON DELETE RESTRICT,
    CONSTRAINT ck_tax_registration_reindex_versions
        CHECK (previous_key_version <> new_key_version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE tax_registration
    ADD COLUMN last_blind_index_reindex_event_id BIGINT UNSIGNED NULL
        AFTER blind_index_key_version,
    ADD CONSTRAINT fk_tax_registration_last_reindex_event
        FOREIGN KEY (last_blind_index_reindex_event_id, id)
        REFERENCES tax_registration_blind_index_reindex_event (id, tax_registration_id)
        ON DELETE RESTRICT;

DROP TRIGGER trg_tax_registration_bu_identity;

DELIMITER $$

CREATE TRIGGER trg_tax_registration_bu_identity
BEFORE UPDATE ON tax_registration
FOR EACH ROW
BEGIN
    DECLARE v_matching_reindex_event_count INT DEFAULT 0;

    -- Identita registrace a AEAD obálka jsou neměnné i během rotace HMAC.
    IF NOT (NEW.public_id <=> OLD.public_id)
        OR NOT (NEW.scheme_code <=> OLD.scheme_code)
        OR NOT (NEW.issuing_country_code <=> OLD.issuing_country_code)
        OR NOT (NEW.identifier_ciphertext <=> OLD.identifier_ciphertext)
        OR NOT (NEW.identifier_nonce <=> OLD.identifier_nonce)
        OR NOT (NEW.encryption_key_version <=> OLD.encryption_key_version)
        OR NOT (NEW.valid_from <=> OLD.valid_from)
        OR NOT (NEW.valid_to <=> OLD.valid_to)
        OR NOT (NEW.supersedes_registration_id <=> OLD.supersedes_registration_id)
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Tax registration identity is immutable; create a superseding registration.';
    END IF;

    -- Změna HMAC indexu je povolena pouze jako úplná dvojice a s novým
    -- auditním ID, které dokládá přesný přechod mezi verzemi pro tento řádek.
    IF NOT (NEW.identifier_blind_index <=> OLD.identifier_blind_index)
        OR NOT (NEW.blind_index_key_version <=> OLD.blind_index_key_version)
        OR NOT (NEW.last_blind_index_reindex_event_id <=> OLD.last_blind_index_reindex_event_id)
    THEN
        IF NEW.identifier_blind_index <=> OLD.identifier_blind_index
            OR NEW.blind_index_key_version <=> OLD.blind_index_key_version
            OR NEW.last_blind_index_reindex_event_id IS NULL
            OR NEW.last_blind_index_reindex_event_id <=> OLD.last_blind_index_reindex_event_id
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'HMAC blind-index changes require a complete audited reindex operation.';
        END IF;

        SELECT COUNT(*) INTO v_matching_reindex_event_count
          FROM tax_registration_blind_index_reindex_event
         WHERE id = NEW.last_blind_index_reindex_event_id
           AND tax_registration_id = OLD.id
           AND previous_key_version = OLD.blind_index_key_version
           AND new_key_version = NEW.blind_index_key_version;

        IF v_matching_reindex_event_count <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'HMAC blind-index reindex audit event is missing or inconsistent.';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_tax_registration_blind_index_reindex_event_bu_append_only
BEFORE UPDATE ON tax_registration_blind_index_reindex_event
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax registration blind-index reindex events are append-only.';
END$$

CREATE TRIGGER trg_tax_registration_blind_index_reindex_event_bd_append_only
BEFORE DELETE ON tax_registration_blind_index_reindex_event
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax registration blind-index reindex events cannot be deleted.';
END$$

DELIMITER ;
