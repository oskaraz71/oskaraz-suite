CREATE TABLE IF NOT EXISTS `#__memberreminders_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `username` varchar(150) NOT NULL DEFAULT '',
  `email` varchar(255) NOT NULL DEFAULT '',
  `template_key` varchar(100) NOT NULL DEFAULT 'login_info',
  `subject` varchar(255) NOT NULL DEFAULT '',
  `body` mediumtext NULL,
  `sent_at` datetime NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'sent',
  `message` text NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_user_template` (`user_id`, `template_key`),
  KEY `idx_sent_at` (`sent_at`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__memberreminders_templates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL DEFAULT '',
  `alias` varchar(100) NOT NULL DEFAULT '',
  `subject` varchar(255) NOT NULL DEFAULT '',
  `body` mediumtext NULL,
  `is_system` tinyint unsigned NOT NULL DEFAULT 0,
  `published` tinyint NOT NULL DEFAULT 1,
  `created` datetime NULL,
  `modified` datetime NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_alias` (`alias`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__memberreminders_settings` (
  `name` varchar(100) NOT NULL,
  `value` text NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__memberreminders_queue` (
 `id` bigint unsigned NOT NULL AUTO_INCREMENT,
 `batch_key` char(32) NOT NULL,
 `email_key` char(64) NOT NULL,
 `user_id` int unsigned NOT NULL DEFAULT 0,
 `name` varchar(255) NOT NULL DEFAULT '',
 `username` varchar(150) NOT NULL DEFAULT '',
 `email` varchar(255) NOT NULL,
 `subject` text NOT NULL,
 `body` mediumtext NOT NULL,
 `template_key` varchar(100) NOT NULL,
 `send_at` datetime NOT NULL,
 `created_by` int unsigned NOT NULL,
 `created_at` datetime NOT NULL,
 `started_at` datetime NULL,
 `finished_at` datetime NULL,
 `status` varchar(20) NOT NULL DEFAULT 'pending',
 `message` text NULL,
 PRIMARY KEY (`id`),
 UNIQUE KEY `idx_batch_email` (`batch_key`,`email_key`),
 KEY `idx_due` (`status`,`send_at`),
 KEY `idx_creator` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
