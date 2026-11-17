ALTER TABLE `#__oskarazbalsas_votes`
  ADD COLUMN `link_voting` tinyint NOT NULL DEFAULT 0 AFTER `voting_mode`;
