CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_protocols` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `vote_id` int unsigned NOT NULL,
  `content` mediumtext NOT NULL,
  `checksum` char(64) NOT NULL,
  `generated_at` datetime NOT NULL,
  `generated_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vote_protocol` (`vote_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
