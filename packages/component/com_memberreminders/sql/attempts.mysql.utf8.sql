CREATE TABLE IF NOT EXISTS #__memberreminders_attempts (
 id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
 queue_id bigint unsigned NOT NULL,
 attempted_at datetime NOT NULL,
 delivery_id varchar(320) CHARACTER SET ascii NULL,
 KEY idx_attempt_time (attempted_at),
 KEY idx_attempt_queue (queue_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
