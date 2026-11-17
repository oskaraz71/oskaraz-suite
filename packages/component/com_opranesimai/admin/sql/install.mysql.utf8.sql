CREATE TABLE IF NOT EXISTS `#__opranesimai_notices` (
 `id` bigint unsigned NOT NULL AUTO_INCREMENT, `created_by` int unsigned NOT NULL,
 `request_key` char(32) NOT NULL, `title` varchar(200) NOT NULL, `body` text NOT NULL,
 `requires_response` tinyint NOT NULL DEFAULT 0, `created_at` datetime NOT NULL,
 PRIMARY KEY (`id`), UNIQUE KEY `retry` (`created_by`,`request_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `#__opranesimai_recipients` (
 `id` bigint unsigned NOT NULL AUTO_INCREMENT, `notice_id` bigint unsigned NOT NULL,
 `user_id` int unsigned NOT NULL, `read_at` datetime NULL, `answer` varchar(3) NULL,
 `answered_at` datetime NULL,
 PRIMARY KEY (`id`), UNIQUE KEY `recipient` (`notice_id`,`user_id`), KEY `inbox` (`user_id`,`notice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `#__opranesimai_subscriptions` (
 `id` bigint unsigned NOT NULL AUTO_INCREMENT, `user_id` int unsigned NOT NULL,
 `endpoint` text NOT NULL, `endpoint_hash` char(64) NOT NULL, `created_at` datetime NOT NULL,
 PRIMARY KEY (`id`), UNIQUE KEY `endpoint` (`endpoint_hash`), KEY `owner` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `#__opranesimai_keys` (
 `id` int NOT NULL, `public_key` varchar(100) NOT NULL, `private_key` text NOT NULL, PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `#__opranesimai_push_queue` (
 `id` bigint unsigned NOT NULL AUTO_INCREMENT, `subscription_id` bigint unsigned NOT NULL,
 `notice_id` bigint unsigned NOT NULL, `status` varchar(20) NOT NULL DEFAULT 'pending',
 `attempts` int NOT NULL DEFAULT 0, `available_at` datetime NOT NULL, `last_error` varchar(255) NOT NULL DEFAULT '',
 PRIMARY KEY (`id`), UNIQUE KEY `delivery` (`subscription_id`,`notice_id`), KEY `due` (`status`,`available_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__opranesimai_trash` (
 `notice_id` bigint unsigned NOT NULL, `trashed_at` datetime NOT NULL, `trashed_by` int unsigned NOT NULL,
 PRIMARY KEY (`notice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__opranesimai_hidden` (
 `notice_id` bigint unsigned NOT NULL, `user_id` int unsigned NOT NULL,
 PRIMARY KEY (`notice_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
