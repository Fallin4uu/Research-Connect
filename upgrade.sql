-- Run this once if you imported research_connect.sql before messages, reviews and the contact form were completed.
USE `research_connect`;

ALTER TABLE `messages`
  ADD `sender_status` enum('active','trashed') NOT NULL DEFAULT 'active';

ALTER TABLE `collaborations`
  ADD UNIQUE KEY `one_request` (`project_id`, `collaborator_id`);

ALTER TABLE `reviews`
  ADD UNIQUE KEY `one_review` (`project_id`, `user_id`);

CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` varchar(150) NOT NULL,
  `email` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Reviews of people (the `reviews` table holds reviews of projects)
CREATE TABLE IF NOT EXISTS `user_reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `reviewer_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  UNIQUE KEY `one_each` (`reviewer_id`, `user_id`),
  FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
