ALTER TABLE `#__oskarazbalsas_questions`
  ADD COLUMN `seats_count` int unsigned NOT NULL DEFAULT 1 AFTER `question_type`;
