CREATE TABLE IF NOT EXISTS `#__opranesimai_hidden` (
 `notice_id` bigint unsigned NOT NULL, `user_id` int unsigned NOT NULL,
 PRIMARY KEY (`notice_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
