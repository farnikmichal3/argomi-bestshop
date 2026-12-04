-- =============================================================================
-- ArgoMi BestShop · F6-30e-03f · Normalize reindex audit FK naming
-- MySQL 8.0.16+ · InnoDB
--
-- Forward-only correction: the FK column follows the repository convention
-- <referenced_table>_id. The original migration remains immutable.
-- =============================================================================

DROP TRIGGER trg_tax_registration_bu_identity;

ALTER TABLE tax_registration
    DROP FOREIGN KEY fk_tax_registration_last_reindex_event;

ALTER TABLE tax_registration
    CHANGE COLUMN last_blind_index_reindex_event_id
        tax_registration_blind_index_reindex_event_id BIGINT UNSIGNED NULL;

ALTER TABLE tax_registration
    ADD CONSTRAINT fk_tax_registration_reindex_event
        FOREIGN KEY (tax_registration_blind_index_reindex_event_id, id)
        REFERENCES tax_registration_blind_index_reindex_event (id, tax_registration_id)
        ON DELETE RESTRICT;

DELIMITER $$

CREATE TRIGGER trg_tax_registration_bu_identity
BEFORE UPDATE ON tax_registration
FOR EACH ROW
BEGIN
    DECLARE v_matching_reindex_event_count INT DEFAULT 0;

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

    IF NOT (NEW.identifier_blind_index <=> OLD.identifier_blind_index)
        OR NOT (NEW.blind_index_key_version <=> OLD.blind_index_key_version)
        OR NOT (NEW.tax_registration_blind_index_reindex_event_id <=> OLD.tax_registration_blind_index_reindex_event_id)
    THEN
        IF NEW.identifier_blind_index <=> OLD.identifier_blind_index
            OR NEW.blind_index_key_version <=> OLD.blind_index_key_version
            OR NEW.tax_registration_blind_index_reindex_event_id IS NULL
            OR NEW.tax_registration_blind_index_reindex_event_id <=> OLD.tax_registration_blind_index_reindex_event_id
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'HMAC blind-index changes require a complete audited reindex operation.';
        END IF;

        SELECT COUNT(*) INTO v_matching_reindex_event_count
          FROM tax_registration_blind_index_reindex_event
         WHERE id = NEW.tax_registration_blind_index_reindex_event_id
           AND tax_registration_id = OLD.id
           AND previous_key_version = OLD.blind_index_key_version
           AND new_key_version = NEW.blind_index_key_version;

        IF v_matching_reindex_event_count <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'HMAC blind-index reindex audit event is missing or inconsistent.';
        END IF;
    END IF;
END$$

DELIMITER ;
