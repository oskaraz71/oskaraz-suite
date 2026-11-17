CREATE TABLE IF NOT EXISTS `#__oskarazdiagnostics_changes` (
 `id` bigint unsigned NOT NULL AUTO_INCREMENT, `source_type` varchar(16) NOT NULL, `source_id` int unsigned NOT NULL,
 `user_id` int unsigned NOT NULL, `created_at` datetime NOT NULL, `action` varchar(16) NOT NULL,
 `before_json` mediumtext NOT NULL, `after_json` mediumtext NOT NULL, `after_hash` char(64) NOT NULL,
 PRIMARY KEY (`id`), KEY `source` (`source_type`,`source_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `#__oskarazdiagnostics_reports` (
 `id` bigint unsigned NOT NULL AUTO_INCREMENT, `user_id` int unsigned NOT NULL, `created_at` datetime NOT NULL,
 `url` text NOT NULL, `report_json` mediumtext NOT NULL, PRIMARY KEY (`id`), KEY `owner` (`user_id`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
