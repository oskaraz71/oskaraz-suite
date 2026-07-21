CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_questions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `vote_id` int unsigned NOT NULL,
  `title` varchar(500) NOT NULL,
  `description` mediumtext NULL,
  `question_type` varchar(20) NOT NULL DEFAULT 'single',
  `min_choices` int unsigned NOT NULL DEFAULT 1,
  `max_choices` int unsigned NOT NULL DEFAULT 1,
  `required` tinyint NOT NULL DEFAULT 1,
  `ordering` int NOT NULL DEFAULT 0,
  `state` tinyint NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_vote_id` (`vote_id`),
  KEY `idx_ordering` (`vote_id`, `ordering`)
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
