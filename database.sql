-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 17, 2026 at 08:23 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `agent_productivity`
--

-- --------------------------------------------------------

--
-- Table structure for table `agents`
--

CREATE TABLE `agents` (
  `agent_id` int(11) NOT NULL,
  `agent_name` varchar(100) NOT NULL,
  `team` varchar(50) DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `agents`
--

INSERT INTO `agents` (`agent_id`, `agent_name`, `team`, `status`, `created_at`) VALUES
(1, 'Andi Saputra', 'HWB', 'Active', '2026-12-17 02:03:19'),
(2, 'Budi Santoso', 'HWB', 'Active', '2026-12-17 02:03:19'),
(3, 'Citra Amelia', 'LK', 'Active', '2026-12-17 02:03:19'),
(4, 'Deni Kurniawan', 'LK', 'Active', '2026-12-17 02:03:19'),
(5, 'Eka Putri', 'LC', 'Active', '2026-12-17 02:03:19'),
(6, 'Muhammad Fajar', 'HWB', 'Inactive', '2026-12-17 02:19:35');

-- --------------------------------------------------------

--
-- Table structure for table `daily_targets`
--

CREATE TABLE `daily_targets` (
  `target_id` int(11) NOT NULL,
  `agent_id` int(11) NOT NULL,
  `target_date` date NOT NULL,
  `target_data` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `daily_targets`
--

INSERT INTO `daily_targets` (`target_id`, `agent_id`, `target_date`, `target_data`) VALUES
(1, 1, '2026-12-16', 175),
(2, 2, '2026-12-16', 175),
(3, 3, '2026-12-16', 175),
(4, 4, '2026-12-16', 175),
(5, 5, '2026-12-16', 175);

-- --------------------------------------------------------

--
-- Table structure for table `productivity`
--

CREATE TABLE `productivity` (
  `productivity_id` int(11) NOT NULL,
  `agent_id` int(11) NOT NULL,
  `activity_date` date NOT NULL,
  `total_data` int(11) DEFAULT 0,
  `success_data` int(11) DEFAULT 0,
  `failed_data` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `productivity`
--

INSERT INTO `productivity` (`productivity_id`, `agent_id`, `activity_date`, `total_data`, `success_data`, `failed_data`) VALUES
(1, 1, '2026-12-16', 175, 150, 25),
(2, 2, '2026-12-16', 160, 140, 20),
(3, 3, '2026-12-16', 180, 165, 15),
(4, 4, '2026-12-16', 145, 120, 25),
(5, 5, '2026-12-16', 170, 155, 15),
(11, 1, '2026-12-17', 175, 150, 25),
(12, 2, '2026-12-17', 160, 140, 20),
(13, 3, '2026-12-17', 180, 165, 15),
(14, 4, '2026-12-17', 145, 120, 25),
(15, 5, '2026-12-17', 170, 155, 15);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','viewer') DEFAULT 'viewer',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `role`, `is_active`, `created_at`) VALUES
(1, 'admin', '$2y$12$xv/RT2fD1Fp6rBiP/tiPNeRHq2Md/WmzECojPwIvdPJDpji/4cd3q', 'Administrator', 'admin', 1, '2026-12-17 03:48:31'),
(2, 'viewer', '$2y$12$JaVjkbJ59T4xFPrpzhiuE.NOCzjlHCVQtpv.rvKAB/Vqu6Lfxcg5C', 'User Viewer', 'viewer', 1, '2026-12-17 03:48:32');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `agents`
--
ALTER TABLE `agents`
  ADD PRIMARY KEY (`agent_id`);

--
-- Indexes for table `daily_targets`
--
ALTER TABLE `daily_targets`
  ADD PRIMARY KEY (`target_id`),
  ADD KEY `agent_id` (`agent_id`);

--
-- Indexes for table `productivity`
--
ALTER TABLE `productivity`
  ADD PRIMARY KEY (`productivity_id`),
  ADD UNIQUE KEY `unique_agent_date` (`agent_id`,`activity_date`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `agents`
--
ALTER TABLE `agents`
  MODIFY `agent_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `daily_targets`
--
ALTER TABLE `daily_targets`
  MODIFY `target_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `productivity`
--
ALTER TABLE `productivity`
  MODIFY `productivity_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `daily_targets`
--
ALTER TABLE `daily_targets`
  ADD CONSTRAINT `daily_targets_ibfk_1` FOREIGN KEY (`agent_id`) REFERENCES `agents` (`agent_id`);

--
-- Constraints for table `productivity`
--
ALTER TABLE `productivity`
  ADD CONSTRAINT `productivity_ibfk_1` FOREIGN KEY (`agent_id`) REFERENCES `agents` (`agent_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
