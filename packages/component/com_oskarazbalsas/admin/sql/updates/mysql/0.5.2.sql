ALTER TABLE `#__oskarazbalsas_votes`
  MODIFY `state` varchar(20) NOT NULL DEFAULT 'draft';

UPDATE `#__oskarazbalsas_votes`
SET `state` = 'draft'
WHERE `state` IS NULL OR `state` = '' OR `state` IN ('0', '1');
