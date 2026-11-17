-- Manual frontend voting: track one submitted ballot per question.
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
