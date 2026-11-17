CREATE TABLE IF NOT EXISTS `#__opranesimai_trash` (
 `notice_id` bigint unsigned NOT NULL, `trashed_at` datetime NOT NULL, `trashed_by` int unsigned NOT NULL,
 PRIMARY KEY (`notice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
