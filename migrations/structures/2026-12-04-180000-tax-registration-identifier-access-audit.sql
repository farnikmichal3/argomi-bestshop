-- F6-30e · Audit of privileged access to decrypted tax registration identifiers.
-- The audit deliberately stores only actor, registration, controlled purpose and time.
-- Never add plaintext, ciphertext, nonce, blind index or free-form user input here.

CREATE TABLE tax_registration_identifier_access_event (
    id                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tax_registration_id   BIGINT UNSIGNED NOT NULL,
    admin_user_id         BIGINT UNSIGNED NOT NULL,
    purpose_code          ENUM(
                              'COMPLIANCE_REVIEW',
                              'REGISTRATION_VERIFICATION',
                              'AUTHORITY_REQUEST',
                              'DATA_CORRECTION'
                          ) NOT NULL,
    accessed_at           DATETIME NOT NULL,
    recorded_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tax_registration_identifier_access_registration (tax_registration_id, accessed_at, id),
    KEY idx_tax_registration_identifier_access_actor (admin_user_id, accessed_at),
    CONSTRAINT fk_tax_registration_identifier_access_registration
        FOREIGN KEY (tax_registration_id) REFERENCES tax_registration (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_registration_identifier_access_admin
        FOREIGN KEY (admin_user_id) REFERENCES admin_user (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

DELIMITER $$

CREATE TRIGGER trg_tax_registration_identifier_access_bu_append_only
BEFORE UPDATE ON tax_registration_identifier_access_event
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax registration identifier access events are append-only.';
END$$

CREATE TRIGGER trg_tax_registration_identifier_access_bd_append_only
BEFORE DELETE ON tax_registration_identifier_access_event
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax registration identifier access events cannot be deleted.';
END$$

DELIMITER ;
