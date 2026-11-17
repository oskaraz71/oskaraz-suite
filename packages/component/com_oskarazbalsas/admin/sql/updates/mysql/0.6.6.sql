-- Results visibility modes introduced in 0.6.6.
-- Preserve the secure default and map legacy values to the new terminology.

UPDATE `#__oskarazbalsas_votes`
SET `results_mode` = CASE
    WHEN `results_mode` = 'live' THEN 'immediate'
    WHEN `results_mode` = 'admin_only' THEN 'after_close'
    WHEN `results_mode` IN ('after_close', 'voters_voted', 'eligible', 'immediate') THEN `results_mode`
    ELSE 'after_close'
END;

ALTER TABLE `#__oskarazbalsas_votes`
    MODIFY `results_mode` varchar(20) NOT NULL DEFAULT 'after_close';
