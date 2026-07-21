CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_votes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `alias` varchar(255) NOT NULL DEFAULT '',
  `description` mediumtext NULL,
  `vote_type` varchar(30) NOT NULL DEFAULT 'poll',
  `visibility` varchar(20) NOT NULL DEFAULT 'secret',
  `results_mode` varchar(20) NOT NULL DEFAULT 'after_close',
  `starts_at` datetime NULL,
  `ends_at` datetime NULL,
  `state` tinyint NOT NULL DEFAULT 0,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_state` (`state`),
  KEY `idx_dates` (`starts_at`, `ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_options` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `vote_id` int unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `ordering` int NOT NULL DEFAULT 0,
  `state` tinyint NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_vote_id` (`vote_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_ballots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `vote_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `option_id` int unsigned NULL,
  `ballot_hash` char(64) NOT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vote_user` (`vote_id`, `user_id`),
  KEY `idx_option_id` (`option_id`),
  KEY `idx_ballot_hash` (`ballot_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_audit` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `vote_id` int unsigned NULL,
  `user_id` int unsigned NOT NULL DEFAULT 0,
  `action` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL DEFAULT '',
  `details` text NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vote_id` (`vote_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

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
