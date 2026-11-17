ALTER TABLE `#__oskarazbalsas_votes`
    ADD COLUMN `quorum_required` TINYINT(1) NOT NULL DEFAULT 0 AFTER `results_mode`,
    ADD COLUMN `quorum_count` INT(11) NOT NULL DEFAULT 0 AFTER `quorum_required`,

    ADD COLUMN `organization_name` VARCHAR(255) DEFAULT NULL AFTER `quorum_count`,
    ADD COLUMN `organization_code` VARCHAR(100) DEFAULT NULL AFTER `organization_name`,
    ADD COLUMN `organization_address` TEXT DEFAULT NULL AFTER `organization_code`,
    ADD COLUMN `organization_logo` VARCHAR(255) DEFAULT NULL AFTER `organization_address`,
    ADD COLUMN `chairman` VARCHAR(255) DEFAULT NULL AFTER `organization_logo`,
    ADD COLUMN `secretary` VARCHAR(255) DEFAULT NULL AFTER `chairman`,
    ADD COLUMN `meeting_place` VARCHAR(255) DEFAULT NULL AFTER `secretary`;