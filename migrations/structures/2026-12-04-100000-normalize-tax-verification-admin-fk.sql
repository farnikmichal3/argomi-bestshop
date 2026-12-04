-- =============================================================================
-- ArgoMi BestShop · F6-30e · Normalize tax verification actor FK naming
-- MySQL 8.0.16+ · InnoDB
--
-- Aligns the optional administrator reference with the shared *_id convention.
-- This is a forward migration; the already-applied foundation migration stays immutable.
-- =============================================================================

ALTER TABLE tax_registration_verification_event
    DROP FOREIGN KEY fk_tax_registration_verification_event_actor,
    DROP CHECK ck_tax_registration_verification_actor,
    CHANGE COLUMN actor_admin_user_id admin_user_id BIGINT UNSIGNED NULL,
    ADD CONSTRAINT fk_tax_registration_verification_event_admin_user
        FOREIGN KEY (admin_user_id) REFERENCES admin_user (id) ON DELETE RESTRICT,
    ADD CONSTRAINT ck_tax_registration_verification_actor CHECK (
        (actor_type = 'ADMIN' AND admin_user_id IS NOT NULL)
        OR
        (actor_type <> 'ADMIN' AND admin_user_id IS NULL)
    );
