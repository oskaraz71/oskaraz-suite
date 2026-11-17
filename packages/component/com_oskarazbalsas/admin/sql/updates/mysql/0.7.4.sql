CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_organizations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(100) NOT NULL DEFAULT '',
  `address` text NULL,
  `logo` varchar(500) NOT NULL DEFAULT '',
  `state` tinyint NOT NULL DEFAULT 1,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_name_code` (`name`, `code`),
  KEY `idx_state_name` (`state`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `#__oskarazbalsas_votes`
  ADD COLUMN `organization_id` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `quorum_count`;
