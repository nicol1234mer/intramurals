-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 12, 2025 at 11:35 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `nick_intramurals`
--

-- --------------------------------------------------------

--
-- Table structure for table `chair_requests`
--

CREATE TABLE `chair_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `sport_id` int(11) NOT NULL,
  `season_id` int(11) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `decided_at` datetime DEFAULT NULL,
  `decided_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chair_requests`
--

INSERT INTO `chair_requests` (`id`, `user_id`, `sport_id`, `season_id`, `status`, `notes`, `created_at`, `decided_at`, `decided_by`) VALUES
(1, 3, 3, 1, 'approved', '', '2025-09-13 03:56:22', '2025-09-13 03:57:23', 1);

-- --------------------------------------------------------

--
-- Table structure for table `coach_requests`
--

CREATE TABLE `coach_requests` (
  `id` int(11) NOT NULL,
  `coach_id` int(11) NOT NULL,
  `sport_id` int(11) NOT NULL,
  `season_id` int(11) NOT NULL,
  `requested_by` int(11) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `decided_at` datetime DEFAULT NULL,
  `decided_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `coach_requests`
--

INSERT INTO `coach_requests` (`id`, `coach_id`, `sport_id`, `season_id`, `requested_by`, `status`, `notes`, `created_at`, `decided_at`, `decided_by`) VALUES
(1, 4, 3, 1, 2, 'approved', '', '2025-09-13 04:35:57', '2025-09-13 04:46:10', 1),
(2, 13, 4, 1, 2, 'approved', '', '2025-09-13 04:53:28', '2025-09-13 04:53:56', 1);

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`) VALUES
(7, 'BSAGRI'),
(2, 'BSBA'),
(3, 'BSCRIM'),
(4, 'BSHM'),
(8, 'BSM'),
(6, 'BSSW'),
(5, 'BTVTED'),
(1, 'CCS');

-- --------------------------------------------------------

--
-- Table structure for table `fixtures`
--

CREATE TABLE `fixtures` (
  `id` int(11) NOT NULL,
  `season_id` int(11) NOT NULL,
  `sport_id` int(11) NOT NULL,
  `home_team_id` int(11) NOT NULL,
  `away_team_id` int(11) NOT NULL,
  `match_datetime` datetime NOT NULL,
  `venue` varchar(150) DEFAULT NULL,
  `status` enum('scheduled','completed','cancelled') NOT NULL DEFAULT 'scheduled'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `fixtures`
--

INSERT INTO `fixtures` (`id`, `season_id`, `sport_id`, `home_team_id`, `away_team_id`, `match_datetime`, `venue`, `status`) VALUES
(1, 1, 3, 2, 1, '2025-09-15 00:00:00', 'PHILIPPINE ARENA', 'completed'),
(2, 1, 3, 2, 1, '2025-09-12 06:18:00', 'FARM', 'scheduled');

-- --------------------------------------------------------

--
-- Table structure for table `participants`
--

CREATE TABLE `participants` (
  `id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `role` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `used` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_reset_tokens`
--

INSERT INTO `password_reset_tokens` (`id`, `user_id`, `token`, `expires_at`, `created_at`, `used`) VALUES
(1, 5, '2cbb1f4d48fe59d93f811be7033aed8cccd2f4e0bd7bee5fa5c4abffc9983a1e', '2025-09-11 23:13:14', '2025-09-12 04:13:14', 0),
(2, 1, 'b95d50600de18b7890482e023e038e28230097fe6cf7f1228ac9f80d4cd5d657', '2025-09-11 23:14:46', '2025-09-12 04:14:46', 0),
(3, 1, '67cf5484afb00d40cf8dff46ec62af045c23f9c71a8193ec0c5162f81aed8fdc', '2025-09-11 23:14:58', '2025-09-12 04:14:58', 0);

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`) VALUES
(1, 'admin'),
(3, 'chairperson'),
(4, 'coach'),
(2, 'dean'),
(5, 'student');

-- --------------------------------------------------------

--
-- Table structure for table `scores`
--

CREATE TABLE `scores` (
  `id` int(11) NOT NULL,
  `fixture_id` int(11) NOT NULL,
  `home_score` int(11) NOT NULL DEFAULT 0,
  `away_score` int(11) NOT NULL DEFAULT 0,
  `approved_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `scores`
--

INSERT INTO `scores` (`id`, `fixture_id`, `home_score`, `away_score`, `approved_by`, `created_at`) VALUES
(1, 1, 1, 0, 3, '2025-09-13 05:22:30');

-- --------------------------------------------------------

--
-- Table structure for table `seasons`
--

CREATE TABLE `seasons` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `seasons`
--

INSERT INTO `seasons` (`id`, `name`, `active`) VALUES
(1, 'PALARO 2025', 1);

-- --------------------------------------------------------

--
-- Table structure for table `sports`
--

CREATE TABLE `sports` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `min_players` int(11) NOT NULL DEFAULT 5,
  `chairperson_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sports`
--

INSERT INTO `sports` (`id`, `name`, `min_players`, `chairperson_id`) VALUES
(3, 'BASEBALL', 20, NULL),
(4, 'BASKETBALL', 15, NULL),
(5, 'VOLLEYBALL', 15, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `teams`
--

CREATE TABLE `teams` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `department_id` int(11) NOT NULL,
  `sport_id` int(11) NOT NULL,
  `season_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teams`
--

INSERT INTO `teams` (`id`, `name`, `department_id`, `sport_id`, `season_id`) VALUES
(1, 'CCS BASEBALL', 1, 3, 1),
(2, 'BSM BASEBALL', 8, 3, 1),
(3, 'BSM BASKETBALL', 8, 4, 1),
(4, 'CCS BASKETBALL', 1, 4, 1);

-- --------------------------------------------------------

--
-- Table structure for table `team_players`
--

CREATE TABLE `team_players` (
  `id` int(11) NOT NULL,
  `team_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `added_by` int(11) NOT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `team_players`
--

INSERT INTO `team_players` (`id`, `team_id`, `user_id`, `status`, `added_by`, `added_at`, `reviewed_by`, `reviewed_at`, `notes`) VALUES
(1, 1, 5, 'approved', 4, '2025-09-12 13:55:41', 2, '2025-09-12 13:56:09', ''),
(3, 2, 6, 'approved', 7, '2025-09-12 14:26:16', 8, '2025-09-12 14:33:25', ''),
(4, 1, 9, 'approved', 4, '2025-09-12 19:07:39', 2, '2025-09-12 20:23:44', '');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role_id` int(11) NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role_id`, `department_id`, `created_at`) VALUES
(1, 'Administrator', 'admin123@gmail.com', '$2y$10$smsS5ovYklrLNExFSUw08OyluReCBUHQfU/fibDmhX6jtj5CEMbbi', 1, 2, '2025-09-12 03:54:58'),
(2, 'Nancy Chiong', 'Nancy123@gmail.com', '$2y$10$bynf3yT3iibh3YlAbYkITO8UzV9AwAKOXgT7U0lVYS8MP3eBOmHhK', 2, 1, '2025-09-12 03:57:19'),
(3, 'Warren Duran', 'Warren123@gmail.com', '$2y$10$jyBX2CeWthS4sYIHxjCECuiC0O6oEQZA4VC6US3HCMGh8Ej8072H2', 3, 4, '2025-09-12 03:58:50'),
(4, 'John Earl Quiros', 'Earl123@gmail.com', '$2y$10$T447LaoFV56gO0qNXJqjqu11Pfn.KPvcJXz.jGktqlqChJxXxCNe2', 4, 1, '2025-09-12 03:59:52'),
(5, 'Nicole Mer Tayone', 'Nicole123@gmail.com', '$2y$10$heWPARCCbWSCSXk/NsT9beisYYgDGmXkCQmfiD4iyNSx2wLyuUMoS', 5, 1, '2025-09-12 04:00:50'),
(6, 'Zachary Ian Pilanga', 'Zach123@gmail.com', '$2y$10$RUf0f1ulizpvMXxJohn4kutQ0JOhnBlbjrAneg2g7SEWd9At1Uwmy', 5, 8, '2025-09-12 22:10:14'),
(7, 'Jhona Carao', 'Jhona123@gmail.com', '$2y$10$Co0mgA3DeYjxeUrmBDISUORa6LFppR2Mxj/SuYjJFXguFGzQhDr0O', 4, 8, '2025-09-12 22:24:39'),
(8, 'Kean Mariano', 'Kean123@gmail.com', '$2y$10$pBdhoCLW/4CgGluCQL0YLuVDsSxVR6m6nNZ.9bNVIm1ND7p82KmXe', 2, 8, '2025-09-12 22:33:07'),
(9, 'Revien Rosel', 'Rosel123@gmail.com', '$2y$10$JCAif3eviZZtGoFibqkprexlvcTsuteRP4lrPTBFigqoFodka09iu', 5, 1, '2025-09-13 03:05:47'),
(10, 'Reymark Tubil', 'Reymark123@gmail.com', '$2y$10$hPpOe5LSiI3MmrocPe5Du.sZZ09ncrGTbrmtTXEQg533GqCLU.O4q', 5, 8, '2025-09-13 03:15:24'),
(12, 'Vergel Coli', 'Vergel123@gmail.com', '$2y$10$hPJJpecln5fh9JTMiHuNvuKkjSjbEcbDyroUwKQxa3YJWKnFoCO9m', 3, NULL, '2025-09-13 03:44:19'),
(13, 'Adones Salcedo', 'Adones123@gmail.com', '$2y$10$lERenGo2LpNTJkivU5GR1uPJuKUeWPLQ9.W6srPbOFBkznlrls5QK', 4, 1, '2025-09-13 04:34:03');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `chair_requests`
--
ALTER TABLE `chair_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_request` (`user_id`,`sport_id`,`season_id`),
  ADD KEY `sport_id` (`sport_id`),
  ADD KEY `season_id` (`season_id`),
  ADD KEY `decided_by` (`decided_by`);

--
-- Indexes for table `coach_requests`
--
ALTER TABLE `coach_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_coach_request` (`coach_id`,`sport_id`,`season_id`),
  ADD KEY `sport_id` (`sport_id`),
  ADD KEY `season_id` (`season_id`),
  ADD KEY `requested_by` (`requested_by`),
  ADD KEY `decided_by` (`decided_by`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `fixtures`
--
ALTER TABLE `fixtures`
  ADD PRIMARY KEY (`id`),
  ADD KEY `season_id` (`season_id`),
  ADD KEY `sport_id` (`sport_id`),
  ADD KEY `home_team_id` (`home_team_id`),
  ADD KEY `away_team_id` (`away_team_id`);

--
-- Indexes for table `participants`
--
ALTER TABLE `participants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_team_user` (`team_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_token` (`token`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `scores`
--
ALTER TABLE `scores`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fixture_id` (`fixture_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `seasons`
--
ALTER TABLE `seasons`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sports`
--
ALTER TABLE `sports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `sport_id` (`sport_id`),
  ADD KEY `season_id` (`season_id`);

--
-- Indexes for table `team_players`
--
ALTER TABLE `team_players`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_team_user_status` (`team_id`,`user_id`,`status`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `added_by` (`added_by`),
  ADD KEY `reviewed_by` (`reviewed_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `role_id` (`role_id`),
  ADD KEY `department_id` (`department_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `chair_requests`
--
ALTER TABLE `chair_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `coach_requests`
--
ALTER TABLE `coach_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `fixtures`
--
ALTER TABLE `fixtures`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `participants`
--
ALTER TABLE `participants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `scores`
--
ALTER TABLE `scores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `seasons`
--
ALTER TABLE `seasons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `sports`
--
ALTER TABLE `sports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `teams`
--
ALTER TABLE `teams`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `team_players`
--
ALTER TABLE `team_players`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `chair_requests`
--
ALTER TABLE `chair_requests`
  ADD CONSTRAINT `chair_requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chair_requests_ibfk_2` FOREIGN KEY (`sport_id`) REFERENCES `sports` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chair_requests_ibfk_3` FOREIGN KEY (`season_id`) REFERENCES `seasons` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chair_requests_ibfk_4` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `coach_requests`
--
ALTER TABLE `coach_requests`
  ADD CONSTRAINT `coach_requests_ibfk_1` FOREIGN KEY (`coach_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coach_requests_ibfk_2` FOREIGN KEY (`sport_id`) REFERENCES `sports` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coach_requests_ibfk_3` FOREIGN KEY (`season_id`) REFERENCES `seasons` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coach_requests_ibfk_4` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coach_requests_ibfk_5` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `fixtures`
--
ALTER TABLE `fixtures`
  ADD CONSTRAINT `fixtures_ibfk_1` FOREIGN KEY (`season_id`) REFERENCES `seasons` (`id`),
  ADD CONSTRAINT `fixtures_ibfk_2` FOREIGN KEY (`sport_id`) REFERENCES `sports` (`id`),
  ADD CONSTRAINT `fixtures_ibfk_3` FOREIGN KEY (`home_team_id`) REFERENCES `teams` (`id`),
  ADD CONSTRAINT `fixtures_ibfk_4` FOREIGN KEY (`away_team_id`) REFERENCES `teams` (`id`);

--
-- Constraints for table `participants`
--
ALTER TABLE `participants`
  ADD CONSTRAINT `participants_ibfk_1` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`),
  ADD CONSTRAINT `participants_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD CONSTRAINT `password_reset_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `scores`
--
ALTER TABLE `scores`
  ADD CONSTRAINT `scores_ibfk_1` FOREIGN KEY (`fixture_id`) REFERENCES `fixtures` (`id`),
  ADD CONSTRAINT `scores_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `teams`
--
ALTER TABLE `teams`
  ADD CONSTRAINT `teams_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `teams_ibfk_2` FOREIGN KEY (`sport_id`) REFERENCES `sports` (`id`),
  ADD CONSTRAINT `teams_ibfk_3` FOREIGN KEY (`season_id`) REFERENCES `seasons` (`id`);

--
-- Constraints for table `team_players`
--
ALTER TABLE `team_players`
  ADD CONSTRAINT `team_players_ibfk_1` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `team_players_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `team_players_ibfk_3` FOREIGN KEY (`added_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `team_players_ibfk_4` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  ADD CONSTRAINT `users_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
