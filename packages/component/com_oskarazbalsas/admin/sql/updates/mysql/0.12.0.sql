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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `#__oskarazbalsas_voter_submissions`
  (`vote_id`, `voter_id`, `question_id`, `submitted_at`, `created`)
SELECT b.`vote_id`, b.`voter_id`, bq.`question_id`, bq.`submitted_at`, bq.`created`
FROM `#__oskarazbalsas_ballots` AS b
INNER JOIN `#__oskarazbalsas_ballot_questions` AS bq ON bq.`ballot_id` = b.`id`
WHERE b.`voter_id` IS NOT NULL;

INSERT IGNORE INTO `#__oskarazbalsas_voter_submissions`
  (`vote_id`, `voter_id`, `question_id`, `submitted_at`, `created`)
SELECT b.`vote_id`, b.`voter_id`, 0, b.`submitted_at`, b.`created`
FROM `#__oskarazbalsas_ballots` AS b
INNER JOIN `#__oskarazbalsas_votes` AS v ON v.`id` = b.`vote_id`
WHERE b.`voter_id` IS NOT NULL AND v.`voting_mode` = 'automatic';

ALTER TABLE `#__oskarazbalsas_ballots`
  MODIFY `voter_id` bigint unsigned NULL,
  MODIFY `user_id` int unsigned NULL;

UPDATE `#__oskarazbalsas_ballots` AS b
INNER JOIN `#__oskarazbalsas_votes` AS v ON v.`id` = b.`vote_id`
SET b.`voter_id` = NULL,
    b.`user_id` = NULL,
    b.`submitted_at` = COALESCE(v.`started_at`, v.`created`),
    b.`created` = COALESCE(v.`started_at`, v.`created`)
WHERE v.`visibility` = 'secret';

UPDATE `#__oskarazbalsas_voters` AS vr
INNER JOIN `#__oskarazbalsas_votes` AS v ON v.`id` = vr.`vote_id`
SET vr.`voted_at` = COALESCE(v.`started_at`, v.`created`)
WHERE v.`visibility` = 'secret' AND vr.`voted_at` IS NOT NULL;

UPDATE `#__oskarazbalsas_voter_submissions` AS vs
INNER JOIN `#__oskarazbalsas_votes` AS v ON v.`id` = vs.`vote_id`
SET vs.`submitted_at` = COALESCE(v.`started_at`, v.`created`),
    vs.`created` = COALESCE(v.`started_at`, v.`created`)
WHERE v.`visibility` = 'secret';

ALTER TABLE `#__oskarazbalsas_voters`
  ADD COLUMN `failed_login_attempts` int unsigned NOT NULL DEFAULT 0 AFTER `last_login_at`,
  ADD COLUMN `locked_until` datetime NULL DEFAULT NULL AFTER `failed_login_attempts`;

DELETE a FROM `#__oskarazbalsas_audit` AS a
INNER JOIN `#__oskarazbalsas_votes` AS v ON v.`id` = a.`vote_id`
WHERE v.`visibility` = 'secret'
  AND a.`action` IN ('ballot_submitted', 'question_ballot_submitted');

ALTER TABLE `#__oskarazbalsas_voters`
  ADD KEY `idx_vote_status_user` (`vote_id`, `status`, `user_id`),
  ADD KEY `idx_vote_status_login` (`vote_id`, `status`, `temporary_login`);

ALTER TABLE `#__oskarazbalsas_ballot_answers`
  ADD KEY `idx_vote_question_option` (`vote_id`, `question_id`, `option_id`);
