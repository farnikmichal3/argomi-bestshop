-- =============================================================================
-- ArgoMi BestShop · F6-30h-02 · One tax profile per market/scenario
-- MySQL 8.0.16+ · InnoDB
--
-- The effective-profile reader requires a unique profile identity per scenario
-- and market. Enforce the invariant in the database, including concurrent writes.
-- =============================================================================

DROP PROCEDURE IF EXISTS assert_tax_profile_market_scenario_unique;

DELIMITER $$

CREATE PROCEDURE assert_tax_profile_market_scenario_unique()
BEGIN
    IF EXISTS (
        SELECT 1
        FROM tax_profile
        GROUP BY sales_market_id, scenario_code
        HAVING COUNT(*) > 1
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Tax profiles must be unique per sales market and scenario.';
    END IF;
END$$

CALL assert_tax_profile_market_scenario_unique()$$

DELIMITER ;

DROP PROCEDURE assert_tax_profile_market_scenario_unique;

ALTER TABLE tax_profile
    DROP INDEX idx_tax_profile_market_scenario,
    ADD UNIQUE KEY uq_tax_profile_market_scenario (sales_market_id, scenario_code);
