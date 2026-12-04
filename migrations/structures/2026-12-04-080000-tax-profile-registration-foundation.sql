-- =============================================================================
-- ArgoMi BestShop · F6-30e · Tax profiles, registrations and verification history
-- MySQL 8.0.16+ · InnoDB
--
-- Stores stable profile identities, immutable published versions, protected
-- registration identifiers and append-only verification evidence.
-- Tax rules remain relational follow-up work; no arbitrary configuration JSON.
-- =============================================================================

CREATE TABLE tax_profile (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sales_market_id BIGINT UNSIGNED NOT NULL,
    code            VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    scenario_code   VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    name            VARCHAR(120) NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tax_profile_market_code (sales_market_id, code),
    KEY idx_tax_profile_market_scenario (sales_market_id, scenario_code),
    CONSTRAINT fk_tax_profile_market
        FOREIGN KEY (sales_market_id) REFERENCES sales_market (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_profile_version (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tax_profile_id  BIGINT UNSIGNED NOT NULL,
    version_no      INT UNSIGNED NOT NULL,
    status          ENUM('DRAFT', 'PUBLISHED') NOT NULL DEFAULT 'DRAFT',
    effective_from  DATE NULL,
    is_enabled      TINYINT(1) NOT NULL DEFAULT 1,
    change_reason   VARCHAR(500) NULL,
    published_at    DATETIME NULL,
    published_by    BIGINT UNSIGNED NULL,
    published_effective_from DATE NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tax_profile_version_no (tax_profile_id, version_no),
    UNIQUE KEY uq_tax_profile_published_effective_from (tax_profile_id, published_effective_from),
    KEY idx_tax_profile_version_effective (tax_profile_id, status, effective_from),
    CONSTRAINT fk_tax_profile_version_profile
        FOREIGN KEY (tax_profile_id) REFERENCES tax_profile (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_profile_version_published_by
        FOREIGN KEY (published_by) REFERENCES admin_user (id) ON DELETE RESTRICT,
    CONSTRAINT ck_tax_profile_version_number CHECK (version_no > 0),
    CONSTRAINT ck_tax_profile_version_enabled CHECK (is_enabled IN (0, 1)),
    CONSTRAINT ck_tax_profile_version_publication CHECK (
        (status = 'DRAFT' AND published_at IS NULL AND published_by IS NULL)
        OR
        (status = 'PUBLISHED' AND effective_from IS NOT NULL AND published_at IS NOT NULL AND published_by IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_registration (
    id                          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    public_id                   CHAR(26) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    scheme_code                 VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    issuing_country_code        CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    identifier_ciphertext       VARBINARY(144) NOT NULL,
    identifier_nonce            BINARY(24) NOT NULL,
    encryption_key_version      VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    identifier_blind_index      BINARY(32) NOT NULL,
    blind_index_key_version     VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    valid_from                  DATE NOT NULL,
    valid_to                    DATE NULL,
    verification_status         ENUM('PENDING', 'VERIFIED', 'REJECTED', 'SUSPENDED') NOT NULL DEFAULT 'PENDING',
    verified_at                 DATETIME NULL,
    last_checked_at             DATETIME NULL,
    supersedes_registration_id  BIGINT UNSIGNED NULL,
    created_at                  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at                  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tax_registration_public_id (public_id),
    UNIQUE KEY uq_tax_registration_identifier (
        scheme_code,
        issuing_country_code,
        blind_index_key_version,
        identifier_blind_index
    ),
    UNIQUE KEY uq_tax_registration_id_public (id, public_id),
    KEY idx_tax_registration_validity (scheme_code, issuing_country_code, valid_from, valid_to),
    KEY idx_tax_registration_status (verification_status, last_checked_at),
    KEY idx_tax_registration_supersedes (supersedes_registration_id),
    CONSTRAINT fk_tax_registration_supersedes
        FOREIGN KEY (supersedes_registration_id) REFERENCES tax_registration (id) ON DELETE RESTRICT,
    CONSTRAINT ck_tax_registration_scheme CHECK (CHAR_LENGTH(scheme_code) BETWEEN 1 AND 32),
    CONSTRAINT ck_tax_registration_country CHECK (issuing_country_code REGEXP '^[A-Z]{2}$'),
    CONSTRAINT ck_tax_registration_dates CHECK (valid_to IS NULL OR valid_to >= valid_from),
    CONSTRAINT ck_tax_registration_verified_at CHECK (
        (verification_status = 'VERIFIED' AND verified_at IS NOT NULL)
        OR
        (verification_status <> 'VERIFIED' AND verified_at IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_profile_version_registration (
    tax_profile_version_id BIGINT UNSIGNED NOT NULL,
    tax_registration_id    BIGINT UNSIGNED NOT NULL,
    usage_code             ENUM(
                               'SELLER_VAT',
                               'OSS_IDENTIFICATION',
                               'INTERMEDIARY',
                               'FISCAL_REPRESENTATIVE'
                           ) NOT NULL,
    created_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (tax_profile_version_id, tax_registration_id, usage_code),
    KEY idx_tax_profile_version_registration_registration (tax_registration_id),
    CONSTRAINT fk_tax_profile_version_registration_version
        FOREIGN KEY (tax_profile_version_id) REFERENCES tax_profile_version (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_profile_version_registration_registration
        FOREIGN KEY (tax_registration_id) REFERENCES tax_registration (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_registration_verification_event (
    id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tax_registration_id   BIGINT UNSIGNED NOT NULL,
    verification_schema   VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    event_status          ENUM(
                              'PENDING',
                              'VERIFIED',
                              'REJECTED',
                              'SUSPENDED',
                              'UNAVAILABLE',
                              'MANUAL_REVIEW',
                              'CORRECTION'
                          ) NOT NULL,
    result_code           VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    requested_at          DATETIME NOT NULL,
    responded_at          DATETIME NULL,
    provider_code         VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    external_reference    VARCHAR(191) NULL,
    actor_type            ENUM('SYSTEM', 'INTEGRATION', 'ADMIN') NOT NULL,
    actor_admin_user_id   BIGINT UNSIGNED NULL,
    correction_of_event_id BIGINT UNSIGNED NULL,
    metadata              JSON NULL,
    recorded_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tax_registration_verification_event_registration (id, tax_registration_id),
    KEY idx_tax_registration_verification_history (tax_registration_id, recorded_at, id),
    KEY idx_tax_registration_verification_status (tax_registration_id, event_status),
    CONSTRAINT fk_tax_registration_verification_event_registration
        FOREIGN KEY (tax_registration_id) REFERENCES tax_registration (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_registration_verification_event_actor
        FOREIGN KEY (actor_admin_user_id) REFERENCES admin_user (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_registration_verification_event_correction
        FOREIGN KEY (correction_of_event_id, tax_registration_id)
        REFERENCES tax_registration_verification_event (id, tax_registration_id) ON DELETE RESTRICT,
    CONSTRAINT ck_tax_registration_verification_actor CHECK (
        (actor_type = 'ADMIN' AND actor_admin_user_id IS NOT NULL)
        OR
        (actor_type <> 'ADMIN' AND actor_admin_user_id IS NULL)
    ),
    CONSTRAINT ck_tax_registration_verification_correction CHECK (
        (event_status = 'CORRECTION' AND correction_of_event_id IS NOT NULL)
        OR
        (event_status <> 'CORRECTION' AND correction_of_event_id IS NULL)
    ),
    CONSTRAINT ck_tax_registration_verification_metadata CHECK (
        metadata IS NULL OR JSON_TYPE(metadata) = 'OBJECT'
    ),
    CONSTRAINT ck_tax_registration_verification_times CHECK (
        responded_at IS NULL OR responded_at >= requested_at
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

DELIMITER $$

CREATE TRIGGER trg_tax_profile_version_bi_published_date
BEFORE INSERT ON tax_profile_version
FOR EACH ROW
BEGIN
    SET NEW.published_effective_from = IF(NEW.status = 'PUBLISHED', NEW.effective_from, NULL);
END$$

CREATE TRIGGER trg_tax_profile_version_bu_published_date
BEFORE UPDATE ON tax_profile_version
FOR EACH ROW
BEGIN
    SET NEW.published_effective_from = IF(NEW.status = 'PUBLISHED', NEW.effective_from, NULL);
END$$

CREATE TRIGGER trg_tax_registration_ai_no_self_supersedes
AFTER INSERT ON tax_registration
FOR EACH ROW
BEGIN
    IF NEW.supersedes_registration_id IS NOT NULL
        AND NEW.supersedes_registration_id = NEW.id
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'A tax registration cannot supersede itself.';
    END IF;
END$$

CREATE TRIGGER trg_tax_profile_version_bu_published
BEFORE UPDATE ON tax_profile_version
FOR EACH ROW
BEGIN
    IF OLD.status = 'PUBLISHED' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Published tax profile versions are immutable.';
    END IF;
END$$

CREATE TRIGGER trg_tax_profile_version_bd_published
BEFORE DELETE ON tax_profile_version
FOR EACH ROW
BEGIN
    IF OLD.status = 'PUBLISHED' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Published tax profile versions cannot be deleted.';
    END IF;
END$$

CREATE TRIGGER trg_tax_profile_version_registration_bi_draft
BEFORE INSERT ON tax_profile_version_registration
FOR EACH ROW
BEGIN
    DECLARE v_status VARCHAR(16);
    SELECT status INTO v_status
      FROM tax_profile_version
     WHERE id = NEW.tax_profile_version_id
     FOR UPDATE;
    IF v_status <> 'DRAFT' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Registrations can only be linked to a draft tax profile version.';
    END IF;
END$$

CREATE TRIGGER trg_tax_profile_version_registration_bu_draft
BEFORE UPDATE ON tax_profile_version_registration
FOR EACH ROW
BEGIN
    DECLARE v_status VARCHAR(16);
    SELECT status INTO v_status
      FROM tax_profile_version
     WHERE id = OLD.tax_profile_version_id
     FOR UPDATE;
    IF v_status <> 'DRAFT' OR NEW.tax_profile_version_id <> OLD.tax_profile_version_id THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Published tax profile registration links are immutable.';
    END IF;
END$$

CREATE TRIGGER trg_tax_profile_version_registration_bd_draft
BEFORE DELETE ON tax_profile_version_registration
FOR EACH ROW
BEGIN
    DECLARE v_status VARCHAR(16);
    SELECT status INTO v_status
      FROM tax_profile_version
     WHERE id = OLD.tax_profile_version_id
     FOR UPDATE;
    IF v_status <> 'DRAFT' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Published tax profile registration links cannot be deleted.';
    END IF;
END$$

CREATE TRIGGER trg_tax_registration_bu_identity
BEFORE UPDATE ON tax_registration
FOR EACH ROW
BEGIN
    IF NOT (NEW.public_id <=> OLD.public_id)
        OR NOT (NEW.scheme_code <=> OLD.scheme_code)
        OR NOT (NEW.issuing_country_code <=> OLD.issuing_country_code)
        OR NOT (NEW.identifier_ciphertext <=> OLD.identifier_ciphertext)
        OR NOT (NEW.identifier_nonce <=> OLD.identifier_nonce)
        OR NOT (NEW.encryption_key_version <=> OLD.encryption_key_version)
        OR NOT (NEW.identifier_blind_index <=> OLD.identifier_blind_index)
        OR NOT (NEW.blind_index_key_version <=> OLD.blind_index_key_version)
        OR NOT (NEW.valid_from <=> OLD.valid_from)
        OR NOT (NEW.valid_to <=> OLD.valid_to)
        OR NOT (NEW.supersedes_registration_id <=> OLD.supersedes_registration_id)
    THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Tax registration identity is immutable; create a superseding registration.';
    END IF;
END$$

CREATE TRIGGER trg_tax_registration_bd_immutable
BEFORE DELETE ON tax_registration
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax registration identities cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_registration_verification_event_bu_append_only
BEFORE UPDATE ON tax_registration_verification_event
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax registration verification events are append-only.';
END$$

CREATE TRIGGER trg_tax_registration_verification_event_bd_append_only
BEFORE DELETE ON tax_registration_verification_event
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax registration verification events cannot be deleted.';
END$$

DELIMITER ;
