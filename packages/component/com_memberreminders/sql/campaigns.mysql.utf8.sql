CREATE TABLE IF NOT EXISTS #__memberreminders_campaigns (
 batch_key char(32) PRIMARY KEY,
 original_subject text NOT NULL,
 original_body mediumtext NOT NULL,
 template_id int unsigned NOT NULL,
 event_id int unsigned NOT NULL,
 due_at datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
