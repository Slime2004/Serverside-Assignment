-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 24, 2025 at 12:19 PM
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

--
-- Indexes for dumped tables
--

--
-- Indexes for table `exercise_types`
--
ALTER TABLE `exercise_types`
  ADD PRIMARY KEY (`typeId`),
  ADD UNIQUE KEY `typeName` (`typeName`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `exercise_types`
--
ALTER TABLE `exercise_types`
  MODIFY `typeId` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
