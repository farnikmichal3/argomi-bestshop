-- =============================================================================
-- ArgoMi BestShop · F6-30e · Normalize tax profile publisher FK column
-- MySQL 8.0.16+ · InnoDB
--
-- Aligns the publisher identity column with the repository-wide FK convention.
-- Existing publisher IDs and all tax profile version data are preserved.
-- =============================================================================

ALTER TABLE tax_profile_version
    DROP FOREIGN KEY fk_tax_profile_version_published_by,
    DROP CHECK ck_tax_profile_version_publication,
    RENAME COLUMN published_by TO admin_user_id,
    ADD CONSTRAINT fk_tax_profile_version_admin_user
        FOREIGN KEY (admin_user_id) REFERENCES admin_user (id) ON DELETE RESTRICT,
    ADD CONSTRAINT ck_tax_profile_version_publication CHECK (
        (status = 'DRAFT' AND published_at IS NULL AND admin_user_id IS NULL)
        OR
        (status = 'PUBLISHED' AND effective_from IS NOT NULL AND published_at IS NOT NULL AND admin_user_id IS NOT NULL)
    );
