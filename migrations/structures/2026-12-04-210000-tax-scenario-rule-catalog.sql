-- =============================================================================
-- ArgoMi BestShop · F6-30h-04 · typed, immutable Tax scenario rule catalog
-- MySQL 8.0.16+ · InnoDB
--
-- Legal configuration is introduced only by reviewed, forward-only migrations.
-- No scenario, jurisdiction, regime or registration requirement is guessed here.
-- A published enabled profile pins the exact immutable rule-set version.
-- =============================================================================

CREATE TABLE tax_jurisdiction_catalog (
    code              VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    jurisdiction_kind ENUM('COUNTRY', 'UNION') NOT NULL,
    country_code      CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NULL,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (code),
    UNIQUE KEY uq_tax_jurisdiction_country (country_code),
    CONSTRAINT ck_tax_jurisdiction_country CHECK (
        (jurisdiction_kind = 'COUNTRY' AND country_code IS NOT NULL AND country_code REGEXP '^[A-Z]{2}
        OR
        (jurisdiction_kind = 'UNION' AND country_code IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_regime_catalog (
    code         VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    regime_kind  ENUM(
                     'DOMESTIC_STANDARD',
                     'OSS_UNION',
                     'INTRA_COMMUNITY_SUPPLY',
                     'REVERSE_CHARGE',
                     'OTHER'
                 ) NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (code),
    CONSTRAINT ck_tax_regime_catalog_code CHECK (code REGEXP '^[A-Z][A-Z0-9_]{0,63} (
    id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    scenario_code        VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    version_no           INT UNSIGNED NOT NULL,
    supply_kind          ENUM('GOODS', 'SERVICES', 'ELECTRONIC_SERVICES', 'OTHER') NOT NULL,
    customer_status      ENUM('B2C', 'B2B', 'ANY', 'UNKNOWN') NOT NULL,
    support_status       ENUM('CONFIGURABLE', 'MANUAL_REVIEW', 'UNSUPPORTED') NOT NULL,
    registration_policy  ENUM('NONE', 'OPTIONAL', 'REQUIRED') NOT NULL,
    effective_from       DATE NOT NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tax_scenario_rule_set_version (scenario_code, version_no),
    UNIQUE KEY uq_tax_scenario_rule_set_effective (scenario_code, effective_from),
    CONSTRAINT ck_tax_scenario_rule_set_version CHECK (version_no > 0),
    CONSTRAINT ck_tax_scenario_rule_set_code CHECK (scenario_code REGEXP '^[A-Z][A-Z0-9_]{0,63}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_scenario_rule_set_jurisdiction (
    tax_scenario_rule_set_id BIGINT UNSIGNED NOT NULL,
    jurisdiction_code       VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    jurisdiction_role       ENUM(
                                'TAXING',
                                'DISPATCH',
                                'ARRIVAL',
                                'SELLER_ESTABLISHMENT',
                                'CUSTOMER'
                            ) NOT NULL,
    is_required             TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (tax_scenario_rule_set_id, jurisdiction_code, jurisdiction_role),
    KEY idx_tax_scenario_jurisdiction_catalog (jurisdiction_code),
    CONSTRAINT fk_tax_scenario_jurisdiction_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id) REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_scenario_jurisdiction_catalog
        FOREIGN KEY (jurisdiction_code) REFERENCES tax_jurisdiction_catalog (code) ON DELETE RESTRICT,
    CONSTRAINT ck_tax_scenario_jurisdiction_required CHECK (is_required IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_scenario_rule_set_regime (
    tax_scenario_rule_set_id BIGINT UNSIGNED NOT NULL,
    regime_code              VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (tax_scenario_rule_set_id, regime_code),
    KEY idx_tax_scenario_regime_catalog (regime_code),
    CONSTRAINT fk_tax_scenario_regime_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id) REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_scenario_regime_catalog
        FOREIGN KEY (regime_code) REFERENCES tax_regime_catalog (code) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_scenario_rule_set_registration_requirement (
    id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tax_scenario_rule_set_id BIGINT UNSIGNED NOT NULL,
    usage_code               ENUM(
                                 'SELLER_VAT',
                                 'OSS_IDENTIFICATION',
                                 'INTERMEDIARY',
                                 'FISCAL_REPRESENTATIVE'
                             ) NOT NULL,
    requirement_status       ENUM('REQUIRED', 'OPTIONAL') NOT NULL,
    issuing_country_code     CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NULL,
    issuing_country_scope    CHAR(2) CHARACTER SET ascii COLLATE ascii_bin
        GENERATED ALWAYS AS (COALESCE(issuing_country_code, '**')) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tax_scenario_registration_requirement (
        tax_scenario_rule_set_id,
        usage_code,
        issuing_country_scope
    ),
    KEY idx_tax_scenario_registration_rule_set (tax_scenario_rule_set_id),
    CONSTRAINT fk_tax_scenario_registration_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id) REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT,
    CONSTRAINT ck_tax_scenario_registration_country CHECK (
        issuing_country_code IS NULL OR issuing_country_code REGEXP '^[A-Z]{2}$'
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE tax_profile_version
    ADD COLUMN tax_scenario_rule_set_id BIGINT UNSIGNED NULL
        AFTER published_effective_from,
    ADD KEY idx_tax_profile_version_scenario_rule_set (tax_scenario_rule_set_id),
    ADD CONSTRAINT fk_tax_profile_version_scenario_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id)
        REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT;

DELIMITER $$

CREATE TRIGGER trg_tax_jurisdiction_catalog_bu_immutable
BEFORE UPDATE ON tax_jurisdiction_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax jurisdiction catalog entries are immutable.';
END$$

CREATE TRIGGER trg_tax_jurisdiction_catalog_bd_immutable
BEFORE DELETE ON tax_jurisdiction_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax jurisdiction catalog entries cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_regime_catalog_bu_immutable
BEFORE UPDATE ON tax_regime_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax regime catalog entries are immutable.';
END$$

CREATE TRIGGER trg_tax_regime_catalog_bd_immutable
BEFORE DELETE ON tax_regime_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax regime catalog entries cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_rule_set_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario rule sets are immutable; create a new version.';
END$$

CREATE TRIGGER trg_tax_scenario_rule_set_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario rule sets cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_jurisdiction_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set_jurisdiction
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario jurisdiction rules are immutable.';
END$$

CREATE TRIGGER trg_tax_scenario_jurisdiction_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set_jurisdiction
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario jurisdiction rules cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_regime_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set_regime
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario regime rules are immutable.';
END$$

CREATE TRIGGER trg_tax_scenario_regime_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set_regime
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario regime rules cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_registration_requirement_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set_registration_requirement
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario registration requirements are immutable.';
END$$

CREATE TRIGGER trg_tax_scenario_registration_requirement_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set_registration_requirement
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario registration requirements cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_profile_version_bu_scenario_rule_set
BEFORE UPDATE ON tax_profile_version
FOR EACH ROW
BEGIN
    DECLARE v_scenario_code VARCHAR(64);
    DECLARE v_rule_scenario_code VARCHAR(64);
    DECLARE v_rule_effective_from DATE;
    DECLARE v_rule_support_status VARCHAR(20);
    DECLARE v_registration_policy VARCHAR(16);
    DECLARE v_required_taxing_count INT DEFAULT 0;
    DECLARE v_regime_count INT DEFAULT 0;
    DECLARE v_requirement_count INT DEFAULT 0;
    DECLARE v_required_requirement_count INT DEFAULT 0;
    DECLARE v_missing_required_count INT DEFAULT 0;
    DECLARE v_ambiguous_required_count INT DEFAULT 0;
    DECLARE v_invalid_assignment_count INT DEFAULT 0;
    DECLARE v_unallowed_assignment_count INT DEFAULT 0;

    IF NEW.status = 'PUBLISHED' AND NEW.is_enabled = 1 THEN
        IF NEW.tax_scenario_rule_set_id IS NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Enabled tax profile publication requires a scenario rule set.';
        END IF;

        SELECT scenario_code, effective_from, support_status, registration_policy
          INTO v_rule_scenario_code, v_rule_effective_from, v_rule_support_status, v_registration_policy
          FROM tax_scenario_rule_set
         WHERE id = NEW.tax_scenario_rule_set_id;

        SELECT scenario_code
          INTO v_scenario_code
          FROM tax_profile
         WHERE id = NEW.tax_profile_id;

        IF v_rule_scenario_code <> v_scenario_code
            OR v_rule_effective_from > NEW.effective_from
            OR v_rule_support_status <> 'CONFIGURABLE'
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Tax scenario rule set does not match the profile, date or support status.';
        END IF;

        SELECT COUNT(*) INTO v_required_taxing_count
          FROM tax_scenario_rule_set_jurisdiction
         WHERE tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
           AND jurisdiction_role = 'TAXING'
           AND is_required = 1;

        SELECT COUNT(*) INTO v_regime_count
          FROM tax_scenario_rule_set_regime scenario_regime
          JOIN tax_regime_catalog regime
            ON regime.code = scenario_regime.regime_code
         WHERE scenario_regime.tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
           AND regime.regime_kind <> 'OTHER';

        SELECT COUNT(*), SUM(requirement_status = 'REQUIRED')
          INTO v_requirement_count, v_required_requirement_count
          FROM tax_scenario_rule_set_registration_requirement
         WHERE tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id;

        SET v_required_requirement_count = COALESCE(v_required_requirement_count, 0);

        IF v_required_taxing_count = 0 OR v_regime_count = 0
            OR (v_registration_policy = 'NONE' AND v_requirement_count <> 0)
            OR (v_registration_policy = 'OPTIONAL' AND (v_requirement_count = 0 OR v_required_requirement_count <> 0))
            OR (v_registration_policy = 'REQUIRED' AND v_required_requirement_count = 0)
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Tax scenario rule set is incomplete.';
        END IF;

        SELECT COUNT(*) INTO v_invalid_assignment_count
          FROM tax_profile_version_registration assignment
          JOIN tax_registration registration
            ON registration.id = assignment.tax_registration_id
         WHERE assignment.tax_profile_version_id = OLD.id
           AND (
                registration.verification_status <> 'VERIFIED'
                OR registration.verified_at IS NULL
                OR registration.valid_from > NEW.effective_from
                OR (registration.valid_to IS NOT NULL AND registration.valid_to < NEW.effective_from)
           );

        SELECT COUNT(*) INTO v_unallowed_assignment_count
          FROM tax_profile_version_registration assignment
          JOIN tax_registration registration
            ON registration.id = assignment.tax_registration_id
         WHERE assignment.tax_profile_version_id = OLD.id
           AND NOT EXISTS (
                SELECT 1
                  FROM tax_scenario_rule_set_registration_requirement requirement
                 WHERE requirement.tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
                   AND requirement.usage_code = assignment.usage_code
                   AND (
                        requirement.issuing_country_code IS NULL
                        OR requirement.issuing_country_code = registration.issuing_country_code
                   )
           );

        SELECT COUNT(*) INTO v_missing_required_count
          FROM tax_scenario_rule_set_registration_requirement requirement
         WHERE requirement.tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
           AND requirement.requirement_status = 'REQUIRED'
           AND (
                SELECT COUNT(*)
                  FROM tax_profile_version_registration assignment
                  JOIN tax_registration registration
                    ON registration.id = assignment.tax_registration_id
                 WHERE assignment.tax_profile_version_id = OLD.id
                   AND assignment.usage_code = requirement.usage_code
                   AND (
                        requirement.issuing_country_code IS NULL
                        OR requirement.issuing_country_code = registration.issuing_country_code
                   )
                   AND registration.verification_status = 'VERIFIED'
                   AND registration.verified_at IS NOT NULL
                   AND registration.valid_from <= NEW.effective_from
                   AND (registration.valid_to IS NULL OR registration.valid_to >= NEW.effective_from)
           ) = 0;

        SELECT COUNT(*) INTO v_ambiguous_required_count
          FROM tax_scenario_rule_set_registration_requirement requirement
         WHERE requirement.tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
           AND requirement.requirement_status = 'REQUIRED'
           AND (
                SELECT COUNT(*)
                  FROM tax_profile_version_registration assignment
                  JOIN tax_registration registration
                    ON registration.id = assignment.tax_registration_id
                 WHERE assignment.tax_profile_version_id = OLD.id
                   AND assignment.usage_code = requirement.usage_code
                   AND (
                        requirement.issuing_country_code IS NULL
                        OR requirement.issuing_country_code = registration.issuing_country_code
                   )
                   AND registration.verification_status = 'VERIFIED'
                   AND registration.verified_at IS NOT NULL
                   AND registration.valid_from <= NEW.effective_from
                   AND (registration.valid_to IS NULL OR registration.valid_to >= NEW.effective_from)
           ) > 1;

        IF v_invalid_assignment_count <> 0
            OR v_unallowed_assignment_count <> 0
            OR v_missing_required_count <> 0
            OR v_ambiguous_required_count <> 0
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Tax scenario registration requirements are not satisfied.';
        END IF;
    END IF;
END$$

DELIMITER ;
 AND code = country_code)
        OR
        (jurisdiction_kind = 'UNION' AND country_code IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_regime_catalog (
    code         VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    regime_kind  ENUM(
                     'DOMESTIC_STANDARD',
                     'OSS_UNION',
                     'INTRA_COMMUNITY_SUPPLY',
                     'REVERSE_CHARGE',
                     'OTHER'
                 ) NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_scenario_rule_set (
    id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    scenario_code        VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    version_no           INT UNSIGNED NOT NULL,
    supply_kind          ENUM('GOODS', 'SERVICES', 'ELECTRONIC_SERVICES', 'OTHER') NOT NULL,
    customer_status      ENUM('B2C', 'B2B', 'ANY', 'UNKNOWN') NOT NULL,
    support_status       ENUM('CONFIGURABLE', 'MANUAL_REVIEW', 'UNSUPPORTED') NOT NULL,
    registration_policy  ENUM('NONE', 'OPTIONAL', 'REQUIRED') NOT NULL,
    effective_from       DATE NOT NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tax_scenario_rule_set_version (scenario_code, version_no),
    UNIQUE KEY uq_tax_scenario_rule_set_effective (scenario_code, effective_from),
    CONSTRAINT ck_tax_scenario_rule_set_version CHECK (version_no > 0),
    CONSTRAINT ck_tax_scenario_rule_set_code CHECK (scenario_code REGEXP '^[A-Z][A-Z0-9_]{0,63}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_scenario_rule_set_jurisdiction (
    tax_scenario_rule_set_id BIGINT UNSIGNED NOT NULL,
    jurisdiction_code       VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    jurisdiction_role       ENUM(
                                'TAXING',
                                'DISPATCH',
                                'ARRIVAL',
                                'SELLER_ESTABLISHMENT',
                                'CUSTOMER'
                            ) NOT NULL,
    is_required             TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (tax_scenario_rule_set_id, jurisdiction_code, jurisdiction_role),
    KEY idx_tax_scenario_jurisdiction_catalog (jurisdiction_code),
    CONSTRAINT fk_tax_scenario_jurisdiction_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id) REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_scenario_jurisdiction_catalog
        FOREIGN KEY (jurisdiction_code) REFERENCES tax_jurisdiction_catalog (code) ON DELETE RESTRICT,
    CONSTRAINT ck_tax_scenario_jurisdiction_required CHECK (is_required IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_scenario_rule_set_regime (
    tax_scenario_rule_set_id BIGINT UNSIGNED NOT NULL,
    regime_code              VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (tax_scenario_rule_set_id, regime_code),
    KEY idx_tax_scenario_regime_catalog (regime_code),
    CONSTRAINT fk_tax_scenario_regime_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id) REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_scenario_regime_catalog
        FOREIGN KEY (regime_code) REFERENCES tax_regime_catalog (code) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_scenario_rule_set_registration_requirement (
    id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tax_scenario_rule_set_id BIGINT UNSIGNED NOT NULL,
    usage_code               ENUM(
                                 'SELLER_VAT',
                                 'OSS_IDENTIFICATION',
                                 'INTERMEDIARY',
                                 'FISCAL_REPRESENTATIVE'
                             ) NOT NULL,
    requirement_status       ENUM('REQUIRED', 'OPTIONAL') NOT NULL,
    issuing_country_code     CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NULL,
    issuing_country_scope    CHAR(2) CHARACTER SET ascii COLLATE ascii_bin
        GENERATED ALWAYS AS (COALESCE(issuing_country_code, '**')) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tax_scenario_registration_requirement (
        tax_scenario_rule_set_id,
        usage_code,
        issuing_country_scope
    ),
    KEY idx_tax_scenario_registration_rule_set (tax_scenario_rule_set_id),
    CONSTRAINT fk_tax_scenario_registration_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id) REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT,
    CONSTRAINT ck_tax_scenario_registration_country CHECK (
        issuing_country_code IS NULL OR issuing_country_code REGEXP '^[A-Z]{2}$'
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE tax_profile_version
    ADD COLUMN tax_scenario_rule_set_id BIGINT UNSIGNED NULL
        AFTER published_effective_from,
    ADD KEY idx_tax_profile_version_scenario_rule_set (tax_scenario_rule_set_id),
    ADD CONSTRAINT fk_tax_profile_version_scenario_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id)
        REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT;

DELIMITER $$

CREATE TRIGGER trg_tax_jurisdiction_catalog_bu_immutable
BEFORE UPDATE ON tax_jurisdiction_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax jurisdiction catalog entries are immutable.';
END$$

CREATE TRIGGER trg_tax_jurisdiction_catalog_bd_immutable
BEFORE DELETE ON tax_jurisdiction_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax jurisdiction catalog entries cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_regime_catalog_bu_immutable
BEFORE UPDATE ON tax_regime_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax regime catalog entries are immutable.';
END$$

CREATE TRIGGER trg_tax_regime_catalog_bd_immutable
BEFORE DELETE ON tax_regime_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax regime catalog entries cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_rule_set_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario rule sets are immutable; create a new version.';
END$$

CREATE TRIGGER trg_tax_scenario_rule_set_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario rule sets cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_jurisdiction_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set_jurisdiction
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario jurisdiction rules are immutable.';
END$$

CREATE TRIGGER trg_tax_scenario_jurisdiction_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set_jurisdiction
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario jurisdiction rules cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_regime_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set_regime
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario regime rules are immutable.';
END$$

CREATE TRIGGER trg_tax_scenario_regime_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set_regime
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario regime rules cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_registration_requirement_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set_registration_requirement
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario registration requirements are immutable.';
END$$

CREATE TRIGGER trg_tax_scenario_registration_requirement_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set_registration_requirement
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario registration requirements cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_profile_version_bu_scenario_rule_set
BEFORE UPDATE ON tax_profile_version
FOR EACH ROW
BEGIN
    DECLARE v_scenario_code VARCHAR(64);
    DECLARE v_rule_scenario_code VARCHAR(64);
    DECLARE v_rule_effective_from DATE;
    DECLARE v_rule_support_status VARCHAR(20);
    DECLARE v_registration_policy VARCHAR(16);
    DECLARE v_required_taxing_count INT DEFAULT 0;
    DECLARE v_regime_count INT DEFAULT 0;
    DECLARE v_requirement_count INT DEFAULT 0;
    DECLARE v_required_requirement_count INT DEFAULT 0;
    DECLARE v_missing_required_count INT DEFAULT 0;
    DECLARE v_ambiguous_required_count INT DEFAULT 0;
    DECLARE v_invalid_assignment_count INT DEFAULT 0;
    DECLARE v_unallowed_assignment_count INT DEFAULT 0;

    IF NEW.status = 'PUBLISHED' AND NEW.is_enabled = 1 THEN
        IF NEW.tax_scenario_rule_set_id IS NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Enabled tax profile publication requires a scenario rule set.';
        END IF;

        SELECT scenario_code, effective_from, support_status, registration_policy
          INTO v_rule_scenario_code, v_rule_effective_from, v_rule_support_status, v_registration_policy
          FROM tax_scenario_rule_set
         WHERE id = NEW.tax_scenario_rule_set_id;

        SELECT scenario_code
          INTO v_scenario_code
          FROM tax_profile
         WHERE id = NEW.tax_profile_id;

        IF v_rule_scenario_code <> v_scenario_code
            OR v_rule_effective_from > NEW.effective_from
            OR v_rule_support_status <> 'CONFIGURABLE'
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Tax scenario rule set does not match the profile, date or support status.';
        END IF;

        SELECT COUNT(*) INTO v_required_taxing_count
          FROM tax_scenario_rule_set_jurisdiction
         WHERE tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
           AND jurisdiction_role = 'TAXING'
           AND is_required = 1;

        SELECT COUNT(*) INTO v_regime_count
          FROM tax_scenario_rule_set_regime
         WHERE tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id;

        SELECT COUNT(*), SUM(requirement_status = 'REQUIRED')
          INTO v_requirement_count, v_required_requirement_count
          FROM tax_scenario_rule_set_registration_requirement
         WHERE tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id;

        SET v_required_requirement_count = COALESCE(v_required_requirement_count, 0);

        IF v_required_taxing_count = 0 OR v_regime_count = 0
            OR (v_registration_policy = 'NONE' AND v_requirement_count <> 0)
            OR (v_registration_policy = 'OPTIONAL' AND (v_requirement_count = 0 OR v_required_requirement_count <> 0))
            OR (v_registration_policy = 'REQUIRED' AND v_required_requirement_count = 0)
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Tax scenario rule set is incomplete.';
        END IF;

        SELECT COUNT(*) INTO v_invalid_assignment_count
          FROM tax_profile_version_registration assignment
          JOIN tax_registration registration
            ON registration.id = assignment.tax_registration_id
         WHERE assignment.tax_profile_version_id = OLD.id
           AND (
                registration.verification_status <> 'VERIFIED'
                OR registration.verified_at IS NULL
                OR registration.valid_from > NEW.effective_from
                OR (registration.valid_to IS NOT NULL AND registration.valid_to < NEW.effective_from)
           );

        SELECT COUNT(*) INTO v_unallowed_assignment_count
          FROM tax_profile_version_registration assignment
          JOIN tax_registration registration
            ON registration.id = assignment.tax_registration_id
         WHERE assignment.tax_profile_version_id = OLD.id
           AND NOT EXISTS (
                SELECT 1
                  FROM tax_scenario_rule_set_registration_requirement requirement
                 WHERE requirement.tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
                   AND requirement.usage_code = assignment.usage_code
                   AND (
                        requirement.issuing_country_code IS NULL
                        OR requirement.issuing_country_code = registration.issuing_country_code
                   )
           );

        SELECT COUNT(*) INTO v_missing_required_count
          FROM tax_scenario_rule_set_registration_requirement requirement
         WHERE requirement.tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
           AND requirement.requirement_status = 'REQUIRED'
           AND (
                SELECT COUNT(*)
                  FROM tax_profile_version_registration assignment
                  JOIN tax_registration registration
                    ON registration.id = assignment.tax_registration_id
                 WHERE assignment.tax_profile_version_id = OLD.id
                   AND assignment.usage_code = requirement.usage_code
                   AND (
                        requirement.issuing_country_code IS NULL
                        OR requirement.issuing_country_code = registration.issuing_country_code
                   )
                   AND registration.verification_status = 'VERIFIED'
                   AND registration.verified_at IS NOT NULL
                   AND registration.valid_from <= NEW.effective_from
                   AND (registration.valid_to IS NULL OR registration.valid_to >= NEW.effective_from)
           ) = 0;

        SELECT COUNT(*) INTO v_ambiguous_required_count
          FROM tax_scenario_rule_set_registration_requirement requirement
         WHERE requirement.tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
           AND requirement.requirement_status = 'REQUIRED'
           AND (
                SELECT COUNT(*)
                  FROM tax_profile_version_registration assignment
                  JOIN tax_registration registration
                    ON registration.id = assignment.tax_registration_id
                 WHERE assignment.tax_profile_version_id = OLD.id
                   AND assignment.usage_code = requirement.usage_code
                   AND (
                        requirement.issuing_country_code IS NULL
                        OR requirement.issuing_country_code = registration.issuing_country_code
                   )
                   AND registration.verification_status = 'VERIFIED'
                   AND registration.verified_at IS NOT NULL
                   AND registration.valid_from <= NEW.effective_from
                   AND (registration.valid_to IS NULL OR registration.valid_to >= NEW.effective_from)
           ) > 1;

        IF v_invalid_assignment_count <> 0
            OR v_unallowed_assignment_count <> 0
            OR v_missing_required_count <> 0
            OR v_ambiguous_required_count <> 0
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Tax scenario registration requirements are not satisfied.';
        END IF;
    END IF;
END$$

DELIMITER ;
)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_scenario_rule_set (
    id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    scenario_code        VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    version_no           INT UNSIGNED NOT NULL,
    supply_kind          ENUM('GOODS', 'SERVICES', 'ELECTRONIC_SERVICES', 'OTHER') NOT NULL,
    customer_status      ENUM('B2C', 'B2B', 'ANY', 'UNKNOWN') NOT NULL,
    support_status       ENUM('CONFIGURABLE', 'MANUAL_REVIEW', 'UNSUPPORTED') NOT NULL,
    registration_policy  ENUM('NONE', 'OPTIONAL', 'REQUIRED') NOT NULL,
    effective_from       DATE NOT NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tax_scenario_rule_set_version (scenario_code, version_no),
    UNIQUE KEY uq_tax_scenario_rule_set_effective (scenario_code, effective_from),
    CONSTRAINT ck_tax_scenario_rule_set_version CHECK (version_no > 0),
    CONSTRAINT ck_tax_scenario_rule_set_code CHECK (scenario_code REGEXP '^[A-Z][A-Z0-9_]{0,63}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_scenario_rule_set_jurisdiction (
    tax_scenario_rule_set_id BIGINT UNSIGNED NOT NULL,
    jurisdiction_code       VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    jurisdiction_role       ENUM(
                                'TAXING',
                                'DISPATCH',
                                'ARRIVAL',
                                'SELLER_ESTABLISHMENT',
                                'CUSTOMER'
                            ) NOT NULL,
    is_required             TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (tax_scenario_rule_set_id, jurisdiction_code, jurisdiction_role),
    KEY idx_tax_scenario_jurisdiction_catalog (jurisdiction_code),
    CONSTRAINT fk_tax_scenario_jurisdiction_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id) REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_scenario_jurisdiction_catalog
        FOREIGN KEY (jurisdiction_code) REFERENCES tax_jurisdiction_catalog (code) ON DELETE RESTRICT,
    CONSTRAINT ck_tax_scenario_jurisdiction_required CHECK (is_required IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_scenario_rule_set_regime (
    tax_scenario_rule_set_id BIGINT UNSIGNED NOT NULL,
    regime_code              VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (tax_scenario_rule_set_id, regime_code),
    KEY idx_tax_scenario_regime_catalog (regime_code),
    CONSTRAINT fk_tax_scenario_regime_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id) REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_scenario_regime_catalog
        FOREIGN KEY (regime_code) REFERENCES tax_regime_catalog (code) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_scenario_rule_set_registration_requirement (
    id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tax_scenario_rule_set_id BIGINT UNSIGNED NOT NULL,
    usage_code               ENUM(
                                 'SELLER_VAT',
                                 'OSS_IDENTIFICATION',
                                 'INTERMEDIARY',
                                 'FISCAL_REPRESENTATIVE'
                             ) NOT NULL,
    requirement_status       ENUM('REQUIRED', 'OPTIONAL') NOT NULL,
    issuing_country_code     CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NULL,
    issuing_country_scope    CHAR(2) CHARACTER SET ascii COLLATE ascii_bin
        GENERATED ALWAYS AS (COALESCE(issuing_country_code, '**')) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tax_scenario_registration_requirement (
        tax_scenario_rule_set_id,
        usage_code,
        issuing_country_scope
    ),
    KEY idx_tax_scenario_registration_rule_set (tax_scenario_rule_set_id),
    CONSTRAINT fk_tax_scenario_registration_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id) REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT,
    CONSTRAINT ck_tax_scenario_registration_country CHECK (
        issuing_country_code IS NULL OR issuing_country_code REGEXP '^[A-Z]{2}$'
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE tax_profile_version
    ADD COLUMN tax_scenario_rule_set_id BIGINT UNSIGNED NULL
        AFTER published_effective_from,
    ADD KEY idx_tax_profile_version_scenario_rule_set (tax_scenario_rule_set_id),
    ADD CONSTRAINT fk_tax_profile_version_scenario_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id)
        REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT;

DELIMITER $$

CREATE TRIGGER trg_tax_jurisdiction_catalog_bu_immutable
BEFORE UPDATE ON tax_jurisdiction_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax jurisdiction catalog entries are immutable.';
END$$

CREATE TRIGGER trg_tax_jurisdiction_catalog_bd_immutable
BEFORE DELETE ON tax_jurisdiction_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax jurisdiction catalog entries cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_regime_catalog_bu_immutable
BEFORE UPDATE ON tax_regime_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax regime catalog entries are immutable.';
END$$

CREATE TRIGGER trg_tax_regime_catalog_bd_immutable
BEFORE DELETE ON tax_regime_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax regime catalog entries cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_rule_set_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario rule sets are immutable; create a new version.';
END$$

CREATE TRIGGER trg_tax_scenario_rule_set_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario rule sets cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_jurisdiction_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set_jurisdiction
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario jurisdiction rules are immutable.';
END$$

CREATE TRIGGER trg_tax_scenario_jurisdiction_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set_jurisdiction
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario jurisdiction rules cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_regime_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set_regime
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario regime rules are immutable.';
END$$

CREATE TRIGGER trg_tax_scenario_regime_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set_regime
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario regime rules cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_registration_requirement_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set_registration_requirement
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario registration requirements are immutable.';
END$$

CREATE TRIGGER trg_tax_scenario_registration_requirement_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set_registration_requirement
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario registration requirements cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_profile_version_bu_scenario_rule_set
BEFORE UPDATE ON tax_profile_version
FOR EACH ROW
BEGIN
    DECLARE v_scenario_code VARCHAR(64);
    DECLARE v_rule_scenario_code VARCHAR(64);
    DECLARE v_rule_effective_from DATE;
    DECLARE v_rule_support_status VARCHAR(20);
    DECLARE v_registration_policy VARCHAR(16);
    DECLARE v_required_taxing_count INT DEFAULT 0;
    DECLARE v_regime_count INT DEFAULT 0;
    DECLARE v_requirement_count INT DEFAULT 0;
    DECLARE v_required_requirement_count INT DEFAULT 0;
    DECLARE v_missing_required_count INT DEFAULT 0;
    DECLARE v_ambiguous_required_count INT DEFAULT 0;
    DECLARE v_invalid_assignment_count INT DEFAULT 0;
    DECLARE v_unallowed_assignment_count INT DEFAULT 0;

    IF NEW.status = 'PUBLISHED' AND NEW.is_enabled = 1 THEN
        IF NEW.tax_scenario_rule_set_id IS NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Enabled tax profile publication requires a scenario rule set.';
        END IF;

        SELECT scenario_code, effective_from, support_status, registration_policy
          INTO v_rule_scenario_code, v_rule_effective_from, v_rule_support_status, v_registration_policy
          FROM tax_scenario_rule_set
         WHERE id = NEW.tax_scenario_rule_set_id;

        SELECT scenario_code
          INTO v_scenario_code
          FROM tax_profile
         WHERE id = NEW.tax_profile_id;

        IF v_rule_scenario_code <> v_scenario_code
            OR v_rule_effective_from > NEW.effective_from
            OR v_rule_support_status <> 'CONFIGURABLE'
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Tax scenario rule set does not match the profile, date or support status.';
        END IF;

        SELECT COUNT(*) INTO v_required_taxing_count
          FROM tax_scenario_rule_set_jurisdiction
         WHERE tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
           AND jurisdiction_role = 'TAXING'
           AND is_required = 1;

        SELECT COUNT(*) INTO v_regime_count
          FROM tax_scenario_rule_set_regime
         WHERE tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id;

        SELECT COUNT(*), SUM(requirement_status = 'REQUIRED')
          INTO v_requirement_count, v_required_requirement_count
          FROM tax_scenario_rule_set_registration_requirement
         WHERE tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id;

        SET v_required_requirement_count = COALESCE(v_required_requirement_count, 0);

        IF v_required_taxing_count = 0 OR v_regime_count = 0
            OR (v_registration_policy = 'NONE' AND v_requirement_count <> 0)
            OR (v_registration_policy = 'OPTIONAL' AND (v_requirement_count = 0 OR v_required_requirement_count <> 0))
            OR (v_registration_policy = 'REQUIRED' AND v_required_requirement_count = 0)
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Tax scenario rule set is incomplete.';
        END IF;

        SELECT COUNT(*) INTO v_invalid_assignment_count
          FROM tax_profile_version_registration assignment
          JOIN tax_registration registration
            ON registration.id = assignment.tax_registration_id
         WHERE assignment.tax_profile_version_id = OLD.id
           AND (
                registration.verification_status <> 'VERIFIED'
                OR registration.verified_at IS NULL
                OR registration.valid_from > NEW.effective_from
                OR (registration.valid_to IS NOT NULL AND registration.valid_to < NEW.effective_from)
           );

        SELECT COUNT(*) INTO v_unallowed_assignment_count
          FROM tax_profile_version_registration assignment
          JOIN tax_registration registration
            ON registration.id = assignment.tax_registration_id
         WHERE assignment.tax_profile_version_id = OLD.id
           AND NOT EXISTS (
                SELECT 1
                  FROM tax_scenario_rule_set_registration_requirement requirement
                 WHERE requirement.tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
                   AND requirement.usage_code = assignment.usage_code
                   AND (
                        requirement.issuing_country_code IS NULL
                        OR requirement.issuing_country_code = registration.issuing_country_code
                   )
           );

        SELECT COUNT(*) INTO v_missing_required_count
          FROM tax_scenario_rule_set_registration_requirement requirement
         WHERE requirement.tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
           AND requirement.requirement_status = 'REQUIRED'
           AND (
                SELECT COUNT(*)
                  FROM tax_profile_version_registration assignment
                  JOIN tax_registration registration
                    ON registration.id = assignment.tax_registration_id
                 WHERE assignment.tax_profile_version_id = OLD.id
                   AND assignment.usage_code = requirement.usage_code
                   AND (
                        requirement.issuing_country_code IS NULL
                        OR requirement.issuing_country_code = registration.issuing_country_code
                   )
                   AND registration.verification_status = 'VERIFIED'
                   AND registration.verified_at IS NOT NULL
                   AND registration.valid_from <= NEW.effective_from
                   AND (registration.valid_to IS NULL OR registration.valid_to >= NEW.effective_from)
           ) = 0;

        SELECT COUNT(*) INTO v_ambiguous_required_count
          FROM tax_scenario_rule_set_registration_requirement requirement
         WHERE requirement.tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
           AND requirement.requirement_status = 'REQUIRED'
           AND (
                SELECT COUNT(*)
                  FROM tax_profile_version_registration assignment
                  JOIN tax_registration registration
                    ON registration.id = assignment.tax_registration_id
                 WHERE assignment.tax_profile_version_id = OLD.id
                   AND assignment.usage_code = requirement.usage_code
                   AND (
                        requirement.issuing_country_code IS NULL
                        OR requirement.issuing_country_code = registration.issuing_country_code
                   )
                   AND registration.verification_status = 'VERIFIED'
                   AND registration.verified_at IS NOT NULL
                   AND registration.valid_from <= NEW.effective_from
                   AND (registration.valid_to IS NULL OR registration.valid_to >= NEW.effective_from)
           ) > 1;

        IF v_invalid_assignment_count <> 0
            OR v_unallowed_assignment_count <> 0
            OR v_missing_required_count <> 0
            OR v_ambiguous_required_count <> 0
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Tax scenario registration requirements are not satisfied.';
        END IF;
    END IF;
END$$

DELIMITER ;
 AND code = country_code)
        OR
        (jurisdiction_kind = 'UNION' AND country_code IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_regime_catalog (
    code         VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    regime_kind  ENUM(
                     'DOMESTIC_STANDARD',
                     'OSS_UNION',
                     'INTRA_COMMUNITY_SUPPLY',
                     'REVERSE_CHARGE',
                     'OTHER'
                 ) NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_scenario_rule_set (
    id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    scenario_code        VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    version_no           INT UNSIGNED NOT NULL,
    supply_kind          ENUM('GOODS', 'SERVICES', 'ELECTRONIC_SERVICES', 'OTHER') NOT NULL,
    customer_status      ENUM('B2C', 'B2B', 'ANY', 'UNKNOWN') NOT NULL,
    support_status       ENUM('CONFIGURABLE', 'MANUAL_REVIEW', 'UNSUPPORTED') NOT NULL,
    registration_policy  ENUM('NONE', 'OPTIONAL', 'REQUIRED') NOT NULL,
    effective_from       DATE NOT NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tax_scenario_rule_set_version (scenario_code, version_no),
    UNIQUE KEY uq_tax_scenario_rule_set_effective (scenario_code, effective_from),
    CONSTRAINT ck_tax_scenario_rule_set_version CHECK (version_no > 0),
    CONSTRAINT ck_tax_scenario_rule_set_code CHECK (scenario_code REGEXP '^[A-Z][A-Z0-9_]{0,63}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_scenario_rule_set_jurisdiction (
    tax_scenario_rule_set_id BIGINT UNSIGNED NOT NULL,
    jurisdiction_code       VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    jurisdiction_role       ENUM(
                                'TAXING',
                                'DISPATCH',
                                'ARRIVAL',
                                'SELLER_ESTABLISHMENT',
                                'CUSTOMER'
                            ) NOT NULL,
    is_required             TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (tax_scenario_rule_set_id, jurisdiction_code, jurisdiction_role),
    KEY idx_tax_scenario_jurisdiction_catalog (jurisdiction_code),
    CONSTRAINT fk_tax_scenario_jurisdiction_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id) REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_scenario_jurisdiction_catalog
        FOREIGN KEY (jurisdiction_code) REFERENCES tax_jurisdiction_catalog (code) ON DELETE RESTRICT,
    CONSTRAINT ck_tax_scenario_jurisdiction_required CHECK (is_required IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_scenario_rule_set_regime (
    tax_scenario_rule_set_id BIGINT UNSIGNED NOT NULL,
    regime_code              VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (tax_scenario_rule_set_id, regime_code),
    KEY idx_tax_scenario_regime_catalog (regime_code),
    CONSTRAINT fk_tax_scenario_regime_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id) REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_scenario_regime_catalog
        FOREIGN KEY (regime_code) REFERENCES tax_regime_catalog (code) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE tax_scenario_rule_set_registration_requirement (
    id                       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tax_scenario_rule_set_id BIGINT UNSIGNED NOT NULL,
    usage_code               ENUM(
                                 'SELLER_VAT',
                                 'OSS_IDENTIFICATION',
                                 'INTERMEDIARY',
                                 'FISCAL_REPRESENTATIVE'
                             ) NOT NULL,
    requirement_status       ENUM('REQUIRED', 'OPTIONAL') NOT NULL,
    issuing_country_code     CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NULL,
    issuing_country_scope    CHAR(2) CHARACTER SET ascii COLLATE ascii_bin
        GENERATED ALWAYS AS (COALESCE(issuing_country_code, '**')) STORED,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tax_scenario_registration_requirement (
        tax_scenario_rule_set_id,
        usage_code,
        issuing_country_scope
    ),
    KEY idx_tax_scenario_registration_rule_set (tax_scenario_rule_set_id),
    CONSTRAINT fk_tax_scenario_registration_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id) REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT,
    CONSTRAINT ck_tax_scenario_registration_country CHECK (
        issuing_country_code IS NULL OR issuing_country_code REGEXP '^[A-Z]{2}$'
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE tax_profile_version
    ADD COLUMN tax_scenario_rule_set_id BIGINT UNSIGNED NULL
        AFTER published_effective_from,
    ADD KEY idx_tax_profile_version_scenario_rule_set (tax_scenario_rule_set_id),
    ADD CONSTRAINT fk_tax_profile_version_scenario_rule_set
        FOREIGN KEY (tax_scenario_rule_set_id)
        REFERENCES tax_scenario_rule_set (id) ON DELETE RESTRICT;

DELIMITER $$

CREATE TRIGGER trg_tax_jurisdiction_catalog_bu_immutable
BEFORE UPDATE ON tax_jurisdiction_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax jurisdiction catalog entries are immutable.';
END$$

CREATE TRIGGER trg_tax_jurisdiction_catalog_bd_immutable
BEFORE DELETE ON tax_jurisdiction_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax jurisdiction catalog entries cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_regime_catalog_bu_immutable
BEFORE UPDATE ON tax_regime_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax regime catalog entries are immutable.';
END$$

CREATE TRIGGER trg_tax_regime_catalog_bd_immutable
BEFORE DELETE ON tax_regime_catalog
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax regime catalog entries cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_rule_set_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario rule sets are immutable; create a new version.';
END$$

CREATE TRIGGER trg_tax_scenario_rule_set_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario rule sets cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_jurisdiction_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set_jurisdiction
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario jurisdiction rules are immutable.';
END$$

CREATE TRIGGER trg_tax_scenario_jurisdiction_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set_jurisdiction
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario jurisdiction rules cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_regime_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set_regime
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario regime rules are immutable.';
END$$

CREATE TRIGGER trg_tax_scenario_regime_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set_regime
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario regime rules cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_scenario_registration_requirement_bu_immutable
BEFORE UPDATE ON tax_scenario_rule_set_registration_requirement
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario registration requirements are immutable.';
END$$

CREATE TRIGGER trg_tax_scenario_registration_requirement_bd_immutable
BEFORE DELETE ON tax_scenario_rule_set_registration_requirement
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax scenario registration requirements cannot be deleted.';
END$$

CREATE TRIGGER trg_tax_profile_version_bu_scenario_rule_set
BEFORE UPDATE ON tax_profile_version
FOR EACH ROW
BEGIN
    DECLARE v_scenario_code VARCHAR(64);
    DECLARE v_rule_scenario_code VARCHAR(64);
    DECLARE v_rule_effective_from DATE;
    DECLARE v_rule_support_status VARCHAR(20);
    DECLARE v_registration_policy VARCHAR(16);
    DECLARE v_required_taxing_count INT DEFAULT 0;
    DECLARE v_regime_count INT DEFAULT 0;
    DECLARE v_requirement_count INT DEFAULT 0;
    DECLARE v_required_requirement_count INT DEFAULT 0;
    DECLARE v_missing_required_count INT DEFAULT 0;
    DECLARE v_ambiguous_required_count INT DEFAULT 0;
    DECLARE v_invalid_assignment_count INT DEFAULT 0;
    DECLARE v_unallowed_assignment_count INT DEFAULT 0;

    IF NEW.status = 'PUBLISHED' AND NEW.is_enabled = 1 THEN
        IF NEW.tax_scenario_rule_set_id IS NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Enabled tax profile publication requires a scenario rule set.';
        END IF;

        SELECT scenario_code, effective_from, support_status, registration_policy
          INTO v_rule_scenario_code, v_rule_effective_from, v_rule_support_status, v_registration_policy
          FROM tax_scenario_rule_set
         WHERE id = NEW.tax_scenario_rule_set_id;

        SELECT scenario_code
          INTO v_scenario_code
          FROM tax_profile
         WHERE id = NEW.tax_profile_id;

        IF v_rule_scenario_code <> v_scenario_code
            OR v_rule_effective_from > NEW.effective_from
            OR v_rule_support_status <> 'CONFIGURABLE'
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Tax scenario rule set does not match the profile, date or support status.';
        END IF;

        SELECT COUNT(*) INTO v_required_taxing_count
          FROM tax_scenario_rule_set_jurisdiction
         WHERE tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
           AND jurisdiction_role = 'TAXING'
           AND is_required = 1;

        SELECT COUNT(*) INTO v_regime_count
          FROM tax_scenario_rule_set_regime
         WHERE tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id;

        SELECT COUNT(*), SUM(requirement_status = 'REQUIRED')
          INTO v_requirement_count, v_required_requirement_count
          FROM tax_scenario_rule_set_registration_requirement
         WHERE tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id;

        SET v_required_requirement_count = COALESCE(v_required_requirement_count, 0);

        IF v_required_taxing_count = 0 OR v_regime_count = 0
            OR (v_registration_policy = 'NONE' AND v_requirement_count <> 0)
            OR (v_registration_policy = 'OPTIONAL' AND (v_requirement_count = 0 OR v_required_requirement_count <> 0))
            OR (v_registration_policy = 'REQUIRED' AND v_required_requirement_count = 0)
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Tax scenario rule set is incomplete.';
        END IF;

        SELECT COUNT(*) INTO v_invalid_assignment_count
          FROM tax_profile_version_registration assignment
          JOIN tax_registration registration
            ON registration.id = assignment.tax_registration_id
         WHERE assignment.tax_profile_version_id = OLD.id
           AND (
                registration.verification_status <> 'VERIFIED'
                OR registration.verified_at IS NULL
                OR registration.valid_from > NEW.effective_from
                OR (registration.valid_to IS NOT NULL AND registration.valid_to < NEW.effective_from)
           );

        SELECT COUNT(*) INTO v_unallowed_assignment_count
          FROM tax_profile_version_registration assignment
          JOIN tax_registration registration
            ON registration.id = assignment.tax_registration_id
         WHERE assignment.tax_profile_version_id = OLD.id
           AND NOT EXISTS (
                SELECT 1
                  FROM tax_scenario_rule_set_registration_requirement requirement
                 WHERE requirement.tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
                   AND requirement.usage_code = assignment.usage_code
                   AND (
                        requirement.issuing_country_code IS NULL
                        OR requirement.issuing_country_code = registration.issuing_country_code
                   )
           );

        SELECT COUNT(*) INTO v_missing_required_count
          FROM tax_scenario_rule_set_registration_requirement requirement
         WHERE requirement.tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
           AND requirement.requirement_status = 'REQUIRED'
           AND (
                SELECT COUNT(*)
                  FROM tax_profile_version_registration assignment
                  JOIN tax_registration registration
                    ON registration.id = assignment.tax_registration_id
                 WHERE assignment.tax_profile_version_id = OLD.id
                   AND assignment.usage_code = requirement.usage_code
                   AND (
                        requirement.issuing_country_code IS NULL
                        OR requirement.issuing_country_code = registration.issuing_country_code
                   )
                   AND registration.verification_status = 'VERIFIED'
                   AND registration.verified_at IS NOT NULL
                   AND registration.valid_from <= NEW.effective_from
                   AND (registration.valid_to IS NULL OR registration.valid_to >= NEW.effective_from)
           ) = 0;

        SELECT COUNT(*) INTO v_ambiguous_required_count
          FROM tax_scenario_rule_set_registration_requirement requirement
         WHERE requirement.tax_scenario_rule_set_id = NEW.tax_scenario_rule_set_id
           AND requirement.requirement_status = 'REQUIRED'
           AND (
                SELECT COUNT(*)
                  FROM tax_profile_version_registration assignment
                  JOIN tax_registration registration
                    ON registration.id = assignment.tax_registration_id
                 WHERE assignment.tax_profile_version_id = OLD.id
                   AND assignment.usage_code = requirement.usage_code
                   AND (
                        requirement.issuing_country_code IS NULL
                        OR requirement.issuing_country_code = registration.issuing_country_code
                   )
                   AND registration.verification_status = 'VERIFIED'
                   AND registration.verified_at IS NOT NULL
                   AND registration.valid_from <= NEW.effective_from
                   AND (registration.valid_to IS NULL OR registration.valid_to >= NEW.effective_from)
           ) > 1;

        IF v_invalid_assignment_count <> 0
            OR v_unallowed_assignment_count <> 0
            OR v_missing_required_count <> 0
            OR v_ambiguous_required_count <> 0
        THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Tax scenario registration requirements are not satisfied.';
        END IF;
    END IF;
END$$

DELIMITER ;
