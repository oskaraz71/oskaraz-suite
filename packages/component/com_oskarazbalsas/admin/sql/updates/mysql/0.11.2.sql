ALTER TABLE `#__oskarazbalsas_votes`
  ADD COLUMN `email_template_id` int unsigned NOT NULL DEFAULT 0 AFTER `meeting_place`;
