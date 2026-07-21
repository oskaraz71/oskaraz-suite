-- Allow voters who do not have a Joomla user account.
ALTER TABLE `#__oskarazbalsas_voters`
  MODIFY `user_id` int unsigned NULL;

ALTER TABLE `#__oskarazbalsas_voters`
  ADD UNIQUE KEY `uniq_vote_email` (`vote_id`, `email_snapshot`);
