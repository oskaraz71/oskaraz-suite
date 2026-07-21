CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_voters` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `vote_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `email_snapshot` varchar(255) NOT NULL DEFAULT '',
  `name_snapshot` varchar(255) NOT NULL DEFAULT '',
  `source_type` varchar(20) NOT NULL DEFAULT 'manual',
  `source_reference` varchar(255) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'eligible',
  `voted_at` datetime NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vote_user` (`vote_id`, `user_id`),
  KEY `idx_vote_id` (`vote_id`),
  KEY `idx_email` (`email_snapshot`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
