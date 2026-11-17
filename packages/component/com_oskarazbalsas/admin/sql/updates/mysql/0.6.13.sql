-- oBalsas 0.6.13
-- Empty voting dates mean "no time restriction" and must be stored as NULL.
ALTER TABLE `#__oskarazbalsas_votes`
  MODIFY `starts_at` datetime NULL DEFAULT NULL,
  MODIFY `ends_at` datetime NULL DEFAULT NULL;
