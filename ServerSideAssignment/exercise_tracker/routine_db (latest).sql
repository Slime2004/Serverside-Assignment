-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 23, 2025 at 09:49 PM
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
-- Database: `routine_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `exercises`
--

CREATE TABLE `exercises` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `exercise_name` varchar(100) NOT NULL,
  `exercise_type` varchar(50) NOT NULL,
  `duration` int(11) NOT NULL,
  `calories` int(11) NOT NULL,
  `date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exercises`
--

INSERT INTO `exercises` (`id`, `user_id`, `exercise_name`, `exercise_type`, `duration`, `calories`, `date`, `created_at`) VALUES
(2, 3, 'asd', 'Running', 120, 600, '2025-08-23', '2025-08-23 17:29:47'),
(3, 3, 'abf', 'Walking', 30, 250, '2025-08-23', '2025-08-23 17:30:21'),
(5, 3, 'asd', 'Swimming', 30, 175, '2025-08-23', '2025-08-23 17:33:33'),
(6, 3, 'vn', 'Walking', 60, 123, '2025-08-23', '2025-08-23 19:43:41');

-- --------------------------------------------------------

--
-- Table structure for table `exercise_types`
--

CREATE TABLE `exercise_types` (
  `typeId` int(11) NOT NULL,
  `typeName` varchar(50) NOT NULL,
  `avgCaloriesPerMinute` decimal(4,2) NOT NULL COMMENT 'Average calories burned per minute',
  `category` varchar(30) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exercise_types`
--

INSERT INTO `exercise_types` (`typeId`, `typeName`, `avgCaloriesPerMinute`, `category`, `description`) VALUES
(1, 'Running', 12.00, 'Cardio', 'High-intensity cardiovascular exercise'),
(2, 'Walking', 4.50, 'Cardio', 'Low-intensity cardiovascular exercise'),
(3, 'Cycling', 8.50, 'Cardio', 'Moderate cardiovascular exercise'),
(4, 'Swimming', 11.00, 'Cardio', 'Full-body cardiovascular exercise'),
(5, 'Weight Training', 6.00, 'Strength', 'Resistance training for muscle building'),
(6, 'Push-ups', 7.50, 'Strength', 'Bodyweight upper body exercise'),
(7, 'Sit-ups', 5.50, 'Strength', 'Core strengthening exercise'),
(8, 'Yoga', 3.50, 'Flexibility', 'Flexibility and mindfulness exercise'),
(9, 'Pilates', 4.00, 'Flexibility', 'Core strengthening and flexibility'),
(10, 'Basketball', 9.00, 'Sports', 'Team sport with high intensity'),
(11, 'Tennis', 8.00, 'Sports', 'Racquet sport with moderate to high intensity'),
(12, 'Soccer', 10.00, 'Sports', 'Team sport with high cardiovascular demand'),
(13, 'Jumping Jacks', 8.50, 'Cardio', 'High-intensity bodyweight exercise'),
(14, 'Burpees', 10.50, 'Cardio', 'High-intensity full-body exercise'),
(15, 'Stretching', 2.50, 'Flexibility', 'Low-intensity flexibility exercise');

-- --------------------------------------------------------

--
-- Table structure for table `resetpassword`
--

CREATE TABLE `resetpassword` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resetpassword`
--

INSERT INTO `resetpassword` (`id`, `email`, `token`, `createdAt`) VALUES
(1, 'tanjofang@gmail.com', '367b1cff7c6d477ef57f2df9b3f49d0aa85e50c209f41601d8a2fa63cb360f24', '2025-07-28 00:48:14');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `userId` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `profilePicture` varchar(255) DEFAULT NULL,
  `createdAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `updatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`userId`, `username`, `email`, `password`, `profilePicture`, `createdAt`, `updatedAt`) VALUES
(1, 'Jovie', 'tanjofang@gmail.com', '$2y$10$oE7JcDGXWTy7y3i/7Ivqpem8qmXugcibuT2BBMIZT5KVe2AeCxzLu', NULL, '2025-07-27 14:25:07', '2025-07-28 01:16:21'),
(2, 'sam', 'jovietanjf@1utar.my', '$2y$10$XfVpWimspZWigpcfL.w8dONY5RqrAn4QF/scQSwjFXoJqqTuSMpnu', NULL, '2025-07-31 15:08:01', '2025-07-31 15:11:40'),
(3, 'Slime', 'lzh_04@hotmail.com', '$2y$10$wrrfpRkUnWhAt4hahtlDkuyskOmheQesM6dSEwfubED0OxMgOWTeO', NULL, '2025-08-23 10:01:08', '2025-08-23 10:01:08');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `exercises`
--
ALTER TABLE `exercises`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `exercise_types`
--
ALTER TABLE `exercise_types`
  ADD PRIMARY KEY (`typeId`),
  ADD UNIQUE KEY `typeName` (`typeName`);

--
-- Indexes for table `resetpassword`
--
ALTER TABLE `resetpassword`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`userId`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `exercises`
--
ALTER TABLE `exercises`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `exercise_types`
--
ALTER TABLE `exercise_types`
  MODIFY `typeId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `resetpassword`
--
ALTER TABLE `resetpassword`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `userId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `exercises`
--
ALTER TABLE `exercises`
  ADD CONSTRAINT `exercises_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`userId`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
