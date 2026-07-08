CREATE TABLE IF NOT EXISTS `#__memberreminders_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `username` varchar(150) NOT NULL DEFAULT '',
  `email` varchar(255) NOT NULL DEFAULT '',
  `template_key` varchar(100) NOT NULL DEFAULT 'login_info',
  `subject` varchar(255) NOT NULL DEFAULT '',
  `sent_at` datetime NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'sent',
  `message` text NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_user_template` (`user_id`, `template_key`),
  KEY `idx_sent_at` (`sent_at`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
ALTER TABLE `#__memberreminders_log` ADD COLUMN IF NOT EXISTS `subject` varchar(255) NOT NULL DEFAULT '' AFTER `template_key`;
ALTER TABLE `#__memberreminders_log` ADD COLUMN IF NOT EXISTS `created_by` int unsigned NOT NULL DEFAULT 0 AFTER `message`;

CREATE TABLE IF NOT EXISTS `#__memberreminders_templates` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL DEFAULT '',
  `alias` varchar(100) NOT NULL DEFAULT '',
  `subject` varchar(255) NOT NULL DEFAULT '',
  `body` mediumtext NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT 0,
  `published` tinyint(1) NOT NULL DEFAULT 1,
  `created` datetime NOT NULL,
  `modified` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_alias` (`alias`),
  KEY `idx_published` (`published`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `#__memberreminders_templates` (`title`, `alias`, `subject`, `body`, `is_system`, `published`, `created`, `modified`) VALUES
('Login details', 'login_info', 'Prisijungimo duomenys prie Vilniaus demokratų narių sistemos', 'Sveiki, {name},\n\nJums sukurta paskyra Demokratų sąjungos „Vardan Lietuvos“ Vilniaus miesto skyriaus narių sistemoje.\n\nPrisijungimo adresas:\n{login_url}\n\nJūsų prisijungimo vardas:\n{username}\n\nPradinis slaptažodis:\n{default_password}\n\nPrisijungus rekomenduojame pasikeisti slaptažodį į savo pasirinktą.\n\nJeigu šis slaptažodis neveikia arba esate jį pakeitę anksčiau, naudokite slaptažodžio atkūrimo funkciją:\n{reset_url}\n\nPagarbiai\nDemokratų sąjungos „Vardan Lietuvos“\nVilniaus miesto skyrius', 1, 1, NOW(), NOW()),
('Editable email', 'editable_email', 'Pranešimas nariui', 'Sveiki, {name},\n\nĮrašykite laiško tekstą čia.\n\nPagarbiai\n{site_name}', 0, 1, NOW(), NOW());
