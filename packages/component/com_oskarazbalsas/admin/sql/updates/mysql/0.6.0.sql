--
-- Oskaraz Balsas 0.6.0
-- Daugiaklausio balsavimo biuletenių struktūra
--

--
-- 1. El. pašto momentinė kopija gali būti NULL.
-- Tai leidžia tame pačiame balsavime turėti kelis balsuotojus
-- be el. pašto adreso.
--

UPDATE `#__oskarazbalsas_voters`
SET `email_snapshot` = NULL
WHERE `email_snapshot` = '';

ALTER TABLE `#__oskarazbalsas_voters`
  MODIFY `email_snapshot` varchar(255) NULL DEFAULT NULL;

--
-- 2. Išsaugoma senoji 0.5.8 biuletenių lentelė.
--
-- Senasis modelis:
-- vienas balsavimas -> vienas pasirinkimas.
--
-- Naujasis modelis:
-- vienas balsavimas -> keli klausimai -> keli atsakymai.
--

RENAME TABLE
  `#__oskarazbalsas_ballots`
TO
  `#__oskarazbalsas_ballots_legacy_058`;

--
-- 3. Nauja biuletenių lentelė.
--
-- Vienas įrašas reiškia vieną konkretaus balsuotojo
-- galutinai pateiktą balsavimo biuletenį.
--

CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_ballots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `vote_id` int unsigned NOT NULL,
  `voter_id` bigint unsigned NOT NULL,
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

--
-- 4. Biuletenio atsakymai.
--
-- Vieno pasirinkimo klausimas turės vieną įrašą.
-- Kelių pasirinkimų klausimas gali turėti kelis įrašus.
--

CREATE TABLE IF NOT EXISTS `#__oskarazbalsas_ballot_answers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ballot_id` bigint unsigned NOT NULL,
  `vote_id` int unsigned NOT NULL,
  `question_id` int unsigned NOT NULL,
  `option_id` int unsigned NOT NULL,
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ballot_question_option`
    (`ballot_id`, `question_id`, `option_id`),
  KEY `idx_ballot_id` (`ballot_id`),
  KEY `idx_vote_id` (`vote_id`),
  KEY `idx_question_id` (`question_id`),
  KEY `idx_option_id` (`option_id`),
  KEY `idx_vote_question` (`vote_id`, `question_id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  DEFAULT COLLATE=utf8mb4_unicode_ci;