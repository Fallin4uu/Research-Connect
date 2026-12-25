-- ResearchConnect database. Import this file in phpMyAdmin on a new installation.
-- If you already have an older research_connect database, import upgrade.sql instead.
-- Every person, project, pledge and review below is a sample. All demo accounts use the password: password123

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;
SET time_zone = "+06:00";

CREATE DATABASE IF NOT EXISTS `research_connect` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `research_connect`;

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `user_type` enum('researcher','collaborator','investor','admin') NOT NULL,
  `full_name` varchar(150) DEFAULT NULL,
  `institution` varchar(200) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_picture_url` varchar(255) DEFAULT NULL,
  `linkedin_url` varchar(255) DEFAULT NULL,
  `areas_of_interest` text DEFAULT NULL COMMENT 'skills and interests, separated by commas',
  `headline` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `reset_hash` char(64) DEFAULT NULL COMMENT 'one-time link for a new password',
  `reset_until` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `tried_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `researcher_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `skills_needed` varchar(255) DEFAULT NULL COMMENT 'separated by commas',
  `funding_goal` decimal(12,2) DEFAULT 0.00,
  `funds_raised` decimal(12,2) DEFAULT 0.00,
  `deadline` date DEFAULT NULL COMMENT 'last day for pledges',
  `status` enum('seeking_funding','in_progress','completed') DEFAULT 'seeking_funding',
  `is_hidden` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'set by an admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `researcher_id` (`researcher_id`),
  CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`researcher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `project_updates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `project_updates_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `saved_projects` (
  `user_id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `saved_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`project_id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `saved_projects_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `saved_projects_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `collaborations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `collaborator_id` int(11) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `contribution_details` text DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `one_request` (`project_id`,`collaborator_id`),
  KEY `collaborator_id` (`collaborator_id`),
  CONSTRAINT `collaborations_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `collaborations_ibfk_2` FOREIGN KEY (`collaborator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `investments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `investor_id` int(11) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `invested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `investor_id` (`investor_id`),
  CONSTRAINT `investments_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `investments_ibfk_2` FOREIGN KEY (`investor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sender_id` int(11) NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','trashed') NOT NULL DEFAULT 'active' COMMENT 'for the recipient',
  `sender_status` enum('active','trashed') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  KEY `sender_id` (`sender_id`),
  KEY `recipient_id` (`recipient_id`),
  CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) DEFAULT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `one_review` (`project_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `user_reviews` (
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

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users` (`id`, `username`, `email`, `password`, `user_type`, `full_name`, `institution`, `bio`, `areas_of_interest`, `headline`, `created_at`) VALUES
(1, 'alim', 'alim@demo.com', '$2y$10$Q8Z23UaggaSzoyIVdOk/GevHV4qT9nDj/U6zkIAbGo51pQvEBHpl2', 'researcher', 'Dr. Alim Khan', 'Demo Agricultural University', 'Uses machine learning to help small farms. Spends two days a week in the field and the rest arguing with satellite data.', 'Agriculture, Machine learning', 'Agricultural scientist', NOW() - INTERVAL 491 DAY),
(2, 'fatima', 'fatima@demo.com', '$2y$10$Q8Z23UaggaSzoyIVdOk/GevHV4qT9nDj/U6zkIAbGo51pQvEBHpl2', 'researcher', 'Dr. Fatima Ahmed', 'Demo Institute of Technology', 'Works on affordable clean water, from the lab bench to the village pump.', 'Water, Nanotechnology', 'Materials scientist', NOW() - INTERVAL 482 DAY),
(3, 'sanjay', 'sanjay@demo.com', '$2y$10$Q8Z23UaggaSzoyIVdOk/GevHV4qT9nDj/U6zkIAbGo51pQvEBHpl2', 'researcher', 'Prof. Sanjay Das', 'Demo University', 'Builds learning tools that also work on slow connections and old phones.', 'Education, Software', 'Professor of education', NOW() - INTERVAL 473 DAY),
(4, 'collab', 'collaborator@demo.com', '$2y$10$Q8Z23UaggaSzoyIVdOk/GevHV4qT9nDj/U6zkIAbGo51pQvEBHpl2', 'collaborator', 'Demo Collaborator', NULL, 'Cleans messy data and draws charts people can read.', 'Statistics, Data analysis', 'Data analyst', NOW() - INTERVAL 464 DAY),
(5, 'investor', 'investor@demo.com', '$2y$10$Q8Z23UaggaSzoyIVdOk/GevHV4qT9nDj/U6zkIAbGo51pQvEBHpl2', 'investor', 'Demo Investor', NULL, 'Looks for projects that can show a result within two years.', 'Health, Environment', 'Private funder', NOW() - INTERVAL 455 DAY),
(6, 'rumana', 'rumana@demo.com', '$2y$10$Q8Z23UaggaSzoyIVdOk/GevHV4qT9nDj/U6zkIAbGo51pQvEBHpl2', 'researcher', 'Dr. Rumana Haque', 'Demo Agricultural University', 'Grows rice in places where rice should not grow.', 'Agriculture, Plant science', 'Plant scientist', NOW() - INTERVAL 446 DAY),
(7, 'imran', 'imran@demo.com', '$2y$10$Q8Z23UaggaSzoyIVdOk/GevHV4qT9nDj/U6zkIAbGo51pQvEBHpl2', 'researcher', 'Imran Chowdhury', 'Demo Engineering College', 'Engineer. Prefers parts that can be bought in any hardware shop.', 'Electronics, Product design', 'Mechanical engineer', NOW() - INTERVAL 437 DAY),
(8, 'tahmina', 'tahmina@demo.com', '$2y$10$Q8Z23UaggaSzoyIVdOk/GevHV4qT9nDj/U6zkIAbGo51pQvEBHpl2', 'researcher', 'Dr. Tahmina Rahman', 'Demo School of Public Health', 'Studies how weather and disease move together.', 'Public health, Statistics', 'Epidemiologist', NOW() - INTERVAL 428 DAY),
(9, 'nabil', 'nabil@demo.com', '$2y$10$Q8Z23UaggaSzoyIVdOk/GevHV4qT9nDj/U6zkIAbGo51pQvEBHpl2', 'collaborator', 'Nabil Hasan', NULL, 'Solders, measures, and writes it all down.', 'Electronics, Lab testing', 'Electronics technician', NOW() - INTERVAL 419 DAY),
(10, 'priya', 'priya@demo.com', '$2y$10$Q8Z23UaggaSzoyIVdOk/GevHV4qT9nDj/U6zkIAbGo51pQvEBHpl2', 'collaborator', 'Priya Sen', 'Demo University', 'Statistician with a soft spot for small samples.', 'Statistics, Machine learning', 'Statistician', NOW() - INTERVAL 410 DAY),
(11, 'shafiq', 'shafiq@demo.com', '$2y$10$Q8Z23UaggaSzoyIVdOk/GevHV4qT9nDj/U6zkIAbGo51pQvEBHpl2', 'collaborator', 'Shafiq Islam', NULL, 'Ten years of interviews and soil samples in four districts.', 'Field work, Surveys', 'Field researcher', NOW() - INTERVAL 401 DAY),
(12, 'mitu', 'mitu@demo.com', '$2y$10$Q8Z23UaggaSzoyIVdOk/GevHV4qT9nDj/U6zkIAbGo51pQvEBHpl2', 'collaborator', 'Mitu Akter', NULL, 'Draws, builds and tests screens with the people who will use them.', 'Product design, Illustration', 'Designer', NOW() - INTERVAL 392 DAY),
(13, 'zara', 'zara@demo.com', '$2y$10$Q8Z23UaggaSzoyIVdOk/GevHV4qT9nDj/U6zkIAbGo51pQvEBHpl2', 'collaborator', 'Zara Karim', 'Demo University', 'Linguist. Records dialects before they are gone.', 'Linguistics, Teaching', 'Linguist', NOW() - INTERVAL 383 DAY),
(14, 'meghna', 'fund@demo.com', '$2y$10$Q8Z23UaggaSzoyIVdOk/GevHV4qT9nDj/U6zkIAbGo51pQvEBHpl2', 'investor', 'Meghna Sample Fund', NULL, 'A made-up fund that supports early projects.', 'Agriculture, Education', 'Fund', NOW() - INTERVAL 374 DAY),
(15, 'admin', 'admin@demo.com', '$2y$10$Q8Z23UaggaSzoyIVdOk/GevHV4qT9nDj/U6zkIAbGo51pQvEBHpl2', 'admin', 'Demo Admin', NULL, NULL, NULL, NULL, NOW() - INTERVAL 365 DAY);

INSERT INTO `projects` (`id`, `researcher_id`, `title`, `description`, `category`, `skills_needed`, `funding_goal`, `funds_raised`, `deadline`, `status`, `created_at`) VALUES
(1, 1, 'AI for Sustainable Farming', 'Small farms decide when to water and feed their crops by habit, because advice costs money. We train a model on free satellite images and local weather, and send one short message a week in Bangla.\n\nThe first season covers 200 farms in Rangpur. The money pays for soil sensors, field visits and phone credit for the farmers who report back.', 'Agriculture', 'Machine learning, Field work', 50000.00, 31000.00, CURDATE() + INTERVAL 41 DAY, 'seeking_funding', NOW() - INTERVAL 24 DAY),
(2, 2, 'Graphene-Based Water Purification', 'A filter the size of a brick that removes bacteria and heavy metals without electricity. It works in the lab. Now it has to survive a year of monsoon, mud and children.\n\nWe want to build 60 units and put them in ten schools.', 'Environment', 'Chemistry, Lab testing', 80000.00, 22000.00, CURDATE() + INTERVAL 66 DAY, 'seeking_funding', NOW() - INTERVAL 21 DAY),
(3, 3, 'Next-Gen Ed-Tech Platform', 'Lessons that download once and work for a month without internet. Tested with 1,200 students in schools where the connection drops every afternoon.', 'Education', NULL, 30000.00, 30000.00, NULL, 'completed', NOW() - INTERVAL 320 DAY),
(4, 2, 'Arsenic Sensor for Village Wells', 'A strip and a phone camera that tell a family in two minutes if their well is safe. The laboratory test takes three weeks and costs more than the pump.', 'Environment', 'Electronics, Field work', 24000.00, 19500.00, CURDATE() + INTERVAL 12 DAY, 'seeking_funding', NOW() - INTERVAL 18 DAY),
(5, 6, 'Salt-Tolerant Rice Trials', 'The sea reaches further inland every year. We are testing eleven old varieties on salty soil in Satkhira, together with the farmers who kept the seeds.', 'Agriculture', 'Plant science, Surveys', 65000.00, 12000.00, CURDATE() + INTERVAL 88 DAY, 'seeking_funding', NOW() - INTERVAL 9 DAY),
(6, 7, 'Bangla Voice Help for Farmers', 'Call a number, ask in your own dialect, get an answer. We need more recordings, more patience, and somebody who knows how people in Sylhet say no.', 'Technology', 'Linguistics, Machine learning', 40000.00, 26000.00, CURDATE() + INTERVAL 30 DAY, 'seeking_funding', NOW() - INTERVAL 15 DAY),
(7, 8, 'Dengue Forecast from Rainfall Data', 'Hospitals in Dhaka learn about an outbreak when the beds are full. We use rainfall, drains and last years cases to warn them two weeks earlier.', 'Health', 'Statistics, Public health', 35000.00, 35000.00, NULL, 'in_progress', NOW() - INTERVAL 150 DAY),
(8, 6, 'Solar Cold Boxes for Fish Markets', 'A third of the catch spoils before noon. This box keeps fish cold for ten hours on one panel, and can be repaired by anybody who repairs rickshaws.', 'Technology', 'Electronics, Product design', 28000.00, 9000.00, CURDATE() + INTERVAL 54 DAY, 'seeking_funding', NOW() - INTERVAL 6 DAY),
(9, 3, 'Pens That Read Aloud for Blind Students', 'A pen with a small camera that reads printed Bangla. Three schools have promised to break it in every way they can.', 'Education', 'Product design, Teaching', 18000.00, 15500.00, CURDATE() + INTERVAL 19 DAY, 'seeking_funding', NOW() - INTERVAL 12 DAY),
(10, 7, 'Prosthetic Hands from Bicycle Parts', 'Brake cables, 3D-printed joints and a price under 100 dollars. The first five people use theirs every day, and they have opinions.', 'Health', 'Product design, Lab testing', 45000.00, 7000.00, CURDATE() + INTERVAL 73 DAY, 'seeking_funding', NOW() - INTERVAL 3 DAY),
(11, 2, 'River Erosion Early Warning', 'Sensors along 40 km of the Jamuna that notice when a bank starts to move, so families can leave with their things and not only with their lives.', 'Environment', 'Field work, Statistics', 52000.00, 52000.00, NULL, 'in_progress', NOW() - INTERVAL 210 DAY),
(12, 8, 'Old Dhaka in 3D', 'We scanned 38 buildings before they changed or fell. The models are free for schools, architects and anybody who misses their old street.', 'Other', NULL, 15000.00, 15000.00, NULL, 'completed', NOW() - INTERVAL 400 DAY);

INSERT INTO `investments` (`project_id`, `investor_id`, `amount`, `invested_at`) VALUES
(1, 14, 18000.00, NOW() - INTERVAL 22 DAY),
(1, 5, 13000.00, NOW() - INTERVAL 20 DAY),
(2, 5, 12000.00, NOW() - INTERVAL 19 DAY),
(2, 14, 10000.00, NOW() - INTERVAL 17 DAY),
(3, 14, 20000.00, NOW() - INTERVAL 318 DAY),
(3, 5, 10000.00, NOW() - INTERVAL 316 DAY),
(4, 5, 9500.00, NOW() - INTERVAL 16 DAY),
(4, 14, 10000.00, NOW() - INTERVAL 14 DAY),
(5, 14, 12000.00, NOW() - INTERVAL 7 DAY),
(6, 5, 16000.00, NOW() - INTERVAL 13 DAY),
(6, 14, 10000.00, NOW() - INTERVAL 11 DAY),
(7, 14, 25000.00, NOW() - INTERVAL 148 DAY),
(7, 5, 10000.00, NOW() - INTERVAL 146 DAY),
(8, 5, 9000.00, NOW() - INTERVAL 4 DAY),
(9, 14, 6500.00, NOW() - INTERVAL 10 DAY),
(9, 5, 9000.00, NOW() - INTERVAL 8 DAY),
(10, 5, 7000.00, NOW() - INTERVAL 1 DAY),
(11, 14, 30000.00, NOW() - INTERVAL 208 DAY),
(11, 5, 22000.00, NOW() - INTERVAL 206 DAY),
(12, 5, 15000.00, NOW() - INTERVAL 398 DAY);

INSERT INTO `collaborations` (`project_id`, `collaborator_id`, `status`, `contribution_details`, `requested_at`) VALUES
(1, 10, 'approved', 'I would like to help with this.', NOW() - INTERVAL 23 DAY),
(1, 11, 'approved', 'I would like to help with this.', NOW() - INTERVAL 23 DAY),
(2, 9, 'approved', 'I would like to help with this.', NOW() - INTERVAL 20 DAY),
(3, 12, 'approved', 'I would like to help with this.', NOW() - INTERVAL 319 DAY),
(3, 4, 'approved', 'I would like to help with this.', NOW() - INTERVAL 319 DAY),
(4, 9, 'approved', 'I would like to help with this.', NOW() - INTERVAL 17 DAY),
(4, 11, 'approved', 'I would like to help with this.', NOW() - INTERVAL 17 DAY),
(5, 11, 'approved', 'I would like to help with this.', NOW() - INTERVAL 8 DAY),
(6, 13, 'approved', 'I would like to help with this.', NOW() - INTERVAL 14 DAY),
(6, 10, 'approved', 'I would like to help with this.', NOW() - INTERVAL 14 DAY),
(7, 10, 'approved', 'I would like to help with this.', NOW() - INTERVAL 149 DAY),
(7, 4, 'approved', 'I would like to help with this.', NOW() - INTERVAL 149 DAY),
(8, 9, 'approved', 'I would like to help with this.', NOW() - INTERVAL 5 DAY),
(8, 12, 'approved', 'I would like to help with this.', NOW() - INTERVAL 5 DAY),
(9, 12, 'approved', 'I would like to help with this.', NOW() - INTERVAL 11 DAY),
(9, 13, 'approved', 'I would like to help with this.', NOW() - INTERVAL 11 DAY),
(11, 11, 'approved', 'I would like to help with this.', NOW() - INTERVAL 209 DAY),
(11, 10, 'approved', 'I would like to help with this.', NOW() - INTERVAL 209 DAY),
(12, 12, 'approved', 'I would like to help with this.', NOW() - INTERVAL 399 DAY),
(1, 4, 'pending', 'I can clean the sensor data and build the weekly report.', NOW() - INTERVAL 1 DAY),
(10, 9, 'pending', 'I have worked with small motors for six years.', NOW() - INTERVAL 1 DAY),
(5, 10, 'pending', 'I would like to design the trial so eleven varieties are enough to say something.', NOW() - INTERVAL 1 DAY);

INSERT INTO `project_updates` (`project_id`, `body`, `created_at`) VALUES
(1, 'The first 60 sensors are in the ground. Two were dug up by goats.', NOW() - INTERVAL 5 DAY),
(1, 'Rangpur district office agreed to share ten years of rainfall data.', NOW() - INTERVAL 14 DAY),
(4, 'The phone reads the strip correctly in 47 of 50 wells. We know why the other three failed.', NOW() - INTERVAL 4 DAY),
(7, 'Two hospitals receive the weekly forecast. The first warning came nine days before the cases.', NOW() - INTERVAL 20 DAY),
(9, 'A student read a whole exam paper alone with the pen. Slowly, and then twice.', NOW() - INTERVAL 3 DAY),
(11, 'All 40 km are covered. Thank you to everybody who carried cement.', NOW() - INTERVAL 30 DAY);

INSERT INTO `reviews` (`project_id`, `user_id`, `rating`, `comment`, `created_at`) VALUES
(3, 5, 5, 'Delivered what the first page promised, two months late and under budget.', NOW() - INTERVAL 60 DAY),
(3, 12, 5, 'Decisions were made in the open. I would join the next one.', NOW() - INTERVAL 58 DAY),
(12, 14, 4, 'Beautiful scans. The website needs a better search.', NOW() - INTERVAL 90 DAY),
(12, 12, 5, 'We finished one building the week before it was pulled down. That says it all.', NOW() - INTERVAL 88 DAY);

INSERT INTO `user_reviews` (`reviewer_id`, `user_id`, `rating`, `comment`, `created_at`) VALUES
(1, 10, 5, 'Told us our sample was too small, and was right.', NOW() - INTERVAL 10 DAY),
(2, 9, 5, 'Found the fault nobody else could reproduce.', NOW() - INTERVAL 9 DAY),
(12, 3, 5, 'Listens, then decides. In that order.', NOW() - INTERVAL 57 DAY),
(5, 2, 4, 'Clear reports every month.', NOW() - INTERVAL 40 DAY);

INSERT INTO `saved_projects` (`user_id`, `project_id`) VALUES
(5, 4),
(5, 9),
(4, 6),
(14, 1);

INSERT INTO `messages` (`sender_id`, `recipient_id`, `subject`, `body`, `is_read`, `sent_at`) VALUES
(4, 1, 'Request to join: AI for Sustainable Farming', 'I can clean the sensor data and build the weekly report.', 0, NOW() - INTERVAL 22 HOUR),
(5, 2, 'Arsenic sensor', 'Could you send me the results of the 50 wells? I may pledge more this month.', 1, NOW() - INTERVAL 50 HOUR),
(2, 5, 'Re: Arsenic sensor', 'Of course. They are on the project page under updates, and I am happy to talk on Sunday.', 0, NOW() - INTERVAL 30 HOUR);
