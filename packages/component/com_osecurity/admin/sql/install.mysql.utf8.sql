CREATE TABLE IF NOT EXISTS `#__osecurity_scans` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'idle',
  `files_total` int unsigned NOT NULL DEFAULT 0,
  `files_processed` int unsigned NOT NULL DEFAULT 0,
  `queue` mediumtext NOT NULL,
  `report` mediumtext NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
