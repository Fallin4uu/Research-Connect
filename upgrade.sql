-- For a research_connect database made before December 2026. Your people, projects and messages stay as they are,
-- and running this twice does no harm. Made for MariaDB, the database in XAMPP.
SET NAMES utf8mb4;
USE `research_connect`;

ALTER TABLE `users`
  MODIFY `user_type` enum('researcher','collaborator','investor','admin') NOT NULL,
  MODIFY `profile_picture_url` varchar(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `is_active` tinyint(1) NOT NULL DEFAULT 1,
  ADD COLUMN IF NOT EXISTS `reset_hash` char(64) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `reset_until` datetime DEFAULT NULL;

ALTER TABLE `projects`
  ADD COLUMN IF NOT EXISTS `skills_needed` varchar(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `deadline` date DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `is_hidden` tinyint(1) NOT NULL DEFAULT 0;

ALTER TABLE `messages` ADD COLUMN IF NOT EXISTS `sender_status` enum('active','trashed') NOT NULL DEFAULT 'active';
ALTER TABLE `collaborations` ADD UNIQUE KEY IF NOT EXISTS `one_request` (`project_id`, `collaborator_id`);
ALTER TABLE `reviews` ADD UNIQUE KEY IF NOT EXISTS `one_review` (`project_id`, `user_id`);

CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `user_reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reviewer_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `one_each` (`reviewer_id`,`user_id`),
  KEY `user_id` (`user_id`),
  FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `tried_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `project_updates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `project_updates_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `saved_projects` (
  `user_id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `saved_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`project_id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `saved_projects_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `saved_projects_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `contact_messages` ADD COLUMN IF NOT EXISTS `is_read` tinyint(1) NOT NULL DEFAULT 0;

-- There was no admin before. To make yourself one, put your own email here and remove the two dashes:
-- UPDATE `users` SET `user_type` = 'admin' WHERE `email` = 'you@example.com';
