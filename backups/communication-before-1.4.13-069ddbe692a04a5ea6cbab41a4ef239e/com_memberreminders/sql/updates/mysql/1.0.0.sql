CREATE TABLE IF NOT EXISTS `#__memberreminders_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL DEFAULT 0,
  `username` varchar(150) NOT NULL DEFAULT '',
  `email` varchar(255) NOT NULL DEFAULT '',
  `template_key` varchar(100) NOT NULL DEFAULT 'login_info',
  `filter_type` varchar(100) NOT NULL DEFAULT '',
  `sent_at` datetime NULL DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT '',
  `message` text NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_user_template_status` (`user_id`, `template_key`, `status`),
  KEY `idx_sent_at` (`sent_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
