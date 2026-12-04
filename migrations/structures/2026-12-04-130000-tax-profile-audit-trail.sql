-- =============================================================================
-- ArgoMi BestShop · F6-30h-06 · Tax profile workflow audit trail
-- MySQL 8.0.16+ · InnoDB
--
-- Append-only audit records for profile/version administration. Payloads contain
-- stable public codes and safe metadata only; never tax identifiers or secrets.
-- =============================================================================

CREATE TABLE tax_profile_audit_event (
    id                      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tax_profile_id          BIGINT UNSIGNED NOT NULL,
    tax_profile_version_id  BIGINT UNSIGNED NULL,
    tax_registration_id     BIGINT UNSIGNED NULL,
    event_type              ENUM(
                                'DRAFT_CREATED',
                                'DRAFT_UPDATED',
                                'REGISTRATION_ASSIGNED',
                                'REGISTRATION_UNASSIGNED',
                                'PUBLISHED'
                            ) NOT NULL,
    actor_type              ENUM('SYSTEM', 'ADMIN') NOT NULL,
    admin_user_id           BIGINT UNSIGNED NULL,
    event_payload           JSON NOT NULL,
    occurred_at             DATETIME NOT NULL,
    recorded_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tax_profile_audit_history (tax_profile_id, occurred_at, id),
    KEY idx_tax_profile_audit_version (tax_profile_version_id, occurred_at, id),
    KEY idx_tax_profile_audit_actor (admin_user_id, occurred_at),
    CONSTRAINT fk_tax_profile_audit_profile
        FOREIGN KEY (tax_profile_id) REFERENCES tax_profile (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_profile_audit_version
        FOREIGN KEY (tax_profile_version_id) REFERENCES tax_profile_version (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_profile_audit_registration
        FOREIGN KEY (tax_registration_id) REFERENCES tax_registration (id) ON DELETE RESTRICT,
    CONSTRAINT fk_tax_profile_audit_admin_user
        FOREIGN KEY (admin_user_id) REFERENCES admin_user (id) ON DELETE RESTRICT,
    CONSTRAINT ck_tax_profile_audit_actor CHECK (
        (actor_type = 'ADMIN' AND admin_user_id IS NOT NULL)
        OR
        (actor_type = 'SYSTEM' AND admin_user_id IS NULL)
    ),
    CONSTRAINT ck_tax_profile_audit_payload CHECK (
        JSON_TYPE(event_payload) = 'OBJECT'
    ),
    CONSTRAINT ck_tax_profile_audit_event_subject CHECK (
        (event_type IN ('DRAFT_CREATED', 'DRAFT_UPDATED', 'PUBLISHED')
            AND tax_profile_version_id IS NOT NULL AND tax_registration_id IS NULL)
        OR
        (event_type IN ('REGISTRATION_ASSIGNED', 'REGISTRATION_UNASSIGNED')
            AND tax_profile_version_id IS NOT NULL AND tax_registration_id IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

DELIMITER $$

CREATE TRIGGER trg_tax_profile_audit_event_bu_append_only
BEFORE UPDATE ON tax_profile_audit_event
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax profile audit events are append-only.';
END$$

CREATE TRIGGER trg_tax_profile_audit_event_bd_append_only
BEFORE DELETE ON tax_profile_audit_event
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Tax profile audit events cannot be deleted.';
END$$

DELIMITER ;
