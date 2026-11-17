ALTER TABLE `#__oskarazbalsas_votes`
  ADD COLUMN `email_subject` varchar(255) NOT NULL DEFAULT '' AFTER `meeting_place`,
  ADD COLUMN `email_body` mediumtext NULL AFTER `email_subject`;
