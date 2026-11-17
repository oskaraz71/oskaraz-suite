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

CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_votes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `alias` varchar(255) NOT NULL DEFAULT '',
  `description` mediumtext NULL,
  `vote_type` varchar(30) NOT NULL DEFAULT 'poll',
  `visibility` varchar(20) NOT NULL DEFAULT 'secret',
  `results_mode` varchar(20) NOT NULL DEFAULT 'after_close',
  `voting_mode` varchar(20) NOT NULL DEFAULT 'automatic',
  `link_voting` tinyint NOT NULL DEFAULT 0,
  `quorum_required` tinyint NOT NULL DEFAULT 0,
  `quorum_count` int unsigned NOT NULL DEFAULT 0,
  `organization_id` int unsigned NOT NULL DEFAULT 0,
  `organization_name` varchar(255) NOT NULL DEFAULT '',
  `organization_code` varchar(100) NOT NULL DEFAULT '',
  `organization_address` text NULL,
  `organization_logo` varchar(500) NOT NULL DEFAULT '',
  `chairman` varchar(255) NOT NULL DEFAULT '',
  `secretary` varchar(255) NOT NULL DEFAULT '',
  `meeting_place` varchar(255) NOT NULL DEFAULT '',
  `email_template_id` int unsigned NOT NULL DEFAULT 0,
  `email_subject` varchar(255) NOT NULL DEFAULT '',
  `email_body` mediumtext NULL,
  `starts_at` datetime NULL,
  `ends_at` datetime NULL,
  `state` varchar(20) NOT NULL DEFAULT 'draft',
  `started_at` datetime NULL,
  `started_by` int unsigned NOT NULL DEFAULT 0,
  `paused_at` datetime NULL,
  `paused_by` int unsigned NOT NULL DEFAULT 0,
  `finished_at` datetime NULL,
  `finished_by` int unsigned NOT NULL DEFAULT 0,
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
  `voter_id` bigint unsigned NULL,
  `user_id` int unsigned NULL,
  `ballot_hash` char(64) NOT NULL,
  `submitted_at` datetime NOT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vote_voter` (`vote_id`, `voter_id`),
  UNIQUE KEY `uniq_ballot_hash` (`ballot_hash`),
  KEY `idx_vote_id` (`vote_id`),
  KEY `idx_voter_id` (`voter_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_submitted_at` (`submitted_at`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_voter_submissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `vote_id` int unsigned NOT NULL,
  `voter_id` bigint unsigned NOT NULL,
  `question_id` int unsigned NOT NULL DEFAULT 0,
  `submitted_at` datetime NOT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_voter_question` (`vote_id`, `voter_id`, `question_id`),
  KEY `idx_vote_question` (`vote_id`, `question_id`),
  KEY `idx_voter_id` (`voter_id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_ballot_questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ballot_id` bigint unsigned NOT NULL,
  `vote_id` int unsigned NOT NULL,
  `question_id` int unsigned NOT NULL,
  `submitted_at` datetime NOT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ballot_question` (`ballot_id`, `question_id`),
  KEY `idx_ballot_id` (`ballot_id`),
  KEY `idx_vote_id` (`vote_id`),
  KEY `idx_question_id` (`question_id`),
  KEY `idx_vote_question` (`vote_id`, `question_id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_ballot_answers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ballot_id` bigint unsigned NOT NULL,
  `vote_id` int unsigned NOT NULL,
  `question_id` int unsigned NOT NULL,
  `option_id` int unsigned NOT NULL,
  `rank_position` int unsigned NULL,
  `points` int unsigned NOT NULL DEFAULT 1,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ballot_question_option`
    (`ballot_id`, `question_id`, `option_id`),
  KEY `idx_ballot_id` (`ballot_id`),
  KEY `idx_vote_id` (`vote_id`),
  KEY `idx_question_id` (`question_id`),
  KEY `idx_option_id` (`option_id`),
  KEY `idx_vote_question` (`vote_id`, `question_id`),
  KEY `idx_vote_question_option` (`vote_id`, `question_id`, `option_id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  DEFAULT COLLATE=utf8mb4_unicode_ci;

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
  `user_id` int unsigned NULL,
  `email_snapshot` varchar(255) NULL DEFAULT NULL,
  `name_snapshot` varchar(255) NOT NULL DEFAULT '',
  `source_type` varchar(20) NOT NULL DEFAULT 'manual',
  `source_reference` varchar(255) NOT NULL DEFAULT '',
  `temporary_login` varchar(40) NULL DEFAULT NULL,
  `temporary_password_hash` varchar(255) NULL DEFAULT NULL,
  `access_token_hash` char(64) NULL DEFAULT NULL,
  `expires_at` datetime NULL DEFAULT NULL,
  `last_login_at` datetime NULL DEFAULT NULL,
  `failed_login_attempts` int unsigned NOT NULL DEFAULT 0,
  `locked_until` datetime NULL DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'eligible',
  `voted_at` datetime NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_vote_user` (`vote_id`, `user_id`),
  UNIQUE KEY `uniq_vote_email` (`vote_id`, `email_snapshot`),
  UNIQUE KEY `uniq_vote_temporary_login` (`vote_id`, `temporary_login`),
  UNIQUE KEY `uniq_access_token_hash` (`access_token_hash`),
  KEY `idx_vote_id` (`vote_id`),
  KEY `idx_email` (`email_snapshot`),
  KEY `idx_status` (`status`),
  KEY `idx_vote_status_user` (`vote_id`, `status`, `user_id`),
  KEY `idx_vote_status_login` (`vote_id`, `status`, `temporary_login`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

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


CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_candidates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(120) NOT NULL,
  `last_name` varchar(120) NOT NULL,
  `photo` varchar(500) NOT NULL DEFAULT '',
  `email` varchar(255) NOT NULL DEFAULT '',
  `phone` varchar(100) NOT NULL DEFAULT '',
  `description` mediumtext NULL,
  `show_photo` tinyint NOT NULL DEFAULT 1,
  `show_email` tinyint NOT NULL DEFAULT 0,
  `show_phone` tinyint NOT NULL DEFAULT 0,
  `show_description` tinyint NOT NULL DEFAULT 1,
  `state` tinyint NOT NULL DEFAULT 1,
  `ordering` int NOT NULL DEFAULT 0,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_name` (`last_name`, `first_name`),
  KEY `idx_state` (`state`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_questions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `vote_id` int unsigned NOT NULL,
  `title` varchar(500) NOT NULL,
  `description` mediumtext NULL,
  `question_type` varchar(20) NOT NULL DEFAULT 'single',
  `seats_count` int unsigned NOT NULL DEFAULT 1,
  `min_choices` int unsigned NOT NULL DEFAULT 1,
  `max_choices` int unsigned NOT NULL DEFAULT 1,
  `required` tinyint NOT NULL DEFAULT 1,
  `ordering` int NOT NULL DEFAULT 0,
  `state` tinyint NOT NULL DEFAULT 1,
  `voting_state` varchar(20) NOT NULL DEFAULT 'waiting',
  `voting_started_at` datetime NULL,
  `voting_finished_at` datetime NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vote_id` (`vote_id`),
  KEY `idx_ordering` (`vote_id`, `ordering`),
  KEY `idx_voting_state` (`vote_id`, `voting_state`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_question_options` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `question_id` int unsigned NOT NULL,
  `option_type` varchar(20) NOT NULL DEFAULT 'standard',
  `title` varchar(255) NOT NULL DEFAULT '',
  `candidate_id` int unsigned NULL,
  `candidate_name_snapshot` varchar(255) NOT NULL DEFAULT '',
  `candidate_photo_snapshot` varchar(500) NOT NULL DEFAULT '',
  `candidate_email_snapshot` varchar(255) NOT NULL DEFAULT '',
  `candidate_phone_snapshot` varchar(100) NOT NULL DEFAULT '',
  `candidate_description_snapshot` mediumtext NULL,
  `show_photo` tinyint NOT NULL DEFAULT 0,
  `show_email` tinyint NOT NULL DEFAULT 0,
  `show_phone` tinyint NOT NULL DEFAULT 0,
  `show_description` tinyint NOT NULL DEFAULT 0,
  `ordering` int NOT NULL DEFAULT 0,
  `state` tinyint NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_question_id` (`question_id`),
  KEY `idx_candidate_id` (`candidate_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `vote_id` int unsigned NOT NULL,
  `voter_id` bigint unsigned NOT NULL,
  `channel` varchar(20) NOT NULL DEFAULT 'email',
  `notification_type` varchar(30) NOT NULL,
  `recipient` varchar(255) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `provider_reference` varchar(255) NOT NULL DEFAULT '',
  `sent_at` datetime NULL,
  `delivered_at` datetime NULL,
  `error_message` text NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vote_voter` (`vote_id`, `voter_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_email_templates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL DEFAULT '',
  `body` mediumtext NULL,
  `state` tinyint NOT NULL DEFAULT 1,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_name` (`name`),
  KEY `idx_state_name` (`state`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
