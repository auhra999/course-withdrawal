-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2025 at 08:56 PM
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
-- Database: `course_withdrawal_request`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(11) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `password_hash` varchar(255) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `name` varchar(100) DEFAULT NULL,
  `role` varchar(50) DEFAULT 'Admin',
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT 'default.png'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `first_name`, `middle_name`, `last_name`, `username`, `password`, `is_active`, `password_hash`, `active`, `name`, `role`, `email`, `phone`, `profile_image`) VALUES
(1, 'Christian', 'Angeles', 'Chiong', 'Joel', '', 1, '$2y$10$nB9..WFJYwyVffwHtcBDkuBIkD.Myj.wQBdy5asdipoXDCI021ZT.', 1, 'Christian Angeles Chiong', 'Teacher', 'hz202304496@wmsu.edu.ph', '09655918228', '1762253106_1761481319_350ff910e7ec281956db00dc71c5d110.png'),
(29, 'Ken Hensley', 'Rule', 'Chiong', 'Auhra', '', 1, '$2y$10$A/HNf8DoSI2kp0IbmdNPbu3HJncqQ101I7UwIqIs6QjPEOCnTbTee', 1, 'Ken Hensley R Chiong', 'Super Admin', 'kensleychiong@gmail.com', '09655918228', '1763994705_IMG_6817.png'),
(30, 'Anthony', 'Jacinto', 'Omamalin', 'Tony', '$2y$10$IPUwCZdOW0Od2B0lyidbwuOFseF1k2P/VUjNf//SxV818Q07f6KDO', 1, '$2y$10$jhZU5ubBaReZyvOmSr82.uwUDLIJaQXGmUhxOYuRQT2LJ3gq98fn2', 1, 'Anthony Jacinto Omamalin', 'Registrar', 'anthony86@gmail.com', '09655918228', 'default.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `course_id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `section` varchar(10) DEFAULT NULL,
  `instructor` varchar(100) DEFAULT NULL,
  `semester` varchar(50) NOT NULL,
  `college` varchar(255) DEFAULT NULL,
  `department` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`course_id`, `course_code`, `course_name`, `section`, `instructor`, `semester`, `college`, `department`) VALUES
(13, 'WD123', 'Web Development 2', NULL, NULL, '', 'College of Computing Studies', 'Computer Science'),
(14, 'CC100', 'Introduction to Computing', NULL, NULL, '', 'College of Computing Studies', 'Information Technology'),
(15, 'CC102', 'Com Prog 2', NULL, NULL, '', 'College of Computing Studies', 'Computer Science');

-- --------------------------------------------------------

--
-- Table structure for table `enrollments`
--

CREATE TABLE `enrollments` (
  `enrollment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `course_code` varchar(50) NOT NULL,
  `course_name` varchar(255) NOT NULL,
  `instructor` varchar(255) DEFAULT NULL,
  `semester` varchar(50) DEFAULT NULL,
  `date_enrolled` timestamp NOT NULL DEFAULT current_timestamp(),
  `academic_year` varchar(20) DEFAULT NULL,
  `status` enum('enrolled','withdrawn') DEFAULT 'enrolled'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `enrollments`
--

INSERT INTO `enrollments` (`enrollment_id`, `student_id`, `course_id`, `course_code`, `course_name`, `instructor`, `semester`, `date_enrolled`, `academic_year`, `status`) VALUES
(29, 34, 13, 'WD123', 'Web Development 2', 'Jaydee Ballaho', '1st Semester', '2025-11-20 13:58:52', '2025-2026', 'enrolled'),
(30, 34, 14, 'CC100', 'Introduction to Computing', 'Jaydee Ballaho', '1st Semester', '2025-11-20 15:26:16', '2025-2026', 'withdrawn'),
(31, 34, 15, 'CC102', 'Com Prog 2', 'Jaydee Ballaho', '1st Semester', '2025-11-20 15:47:44', '2025-2026', 'withdrawn'),
(32, 35, 13, 'WD123', 'Web Development 2', 'Jaydee Ballaho', '1st Semester', '2025-12-10 16:30:43', '2025-2026', 'enrolled');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `college` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `course_section` varchar(50) DEFAULT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `student_id`, `first_name`, `middle_name`, `last_name`, `full_name`, `email`, `password_hash`, `phone`, `profile_image`, `college`, `department`, `course_section`, `password`) VALUES
(35, '2025-0035', 'Ken Hensley', 'Rule', 'Chiong', 'Ken Hensley Rule Chiong', 'kensleychiong@gmail.com', '$2y$10$edZ8gLK0XJYWPNR5WS/5Y.GYi3pRE.sjkgAZKU92BqjwHWWE/cT8i', '09655918228', NULL, 'College of Computing Studies', 'Computer Science', 'BSCS 3B', '');

-- --------------------------------------------------------

--
-- Table structure for table `withdrawals`
--

CREATE TABLE `withdrawals` (
  `withdrawal_id` int(11) NOT NULL,
  `enrollment_id` int(11) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `other_reason` text DEFAULT NULL,
  `additional_info` text DEFAULT NULL,
  `status` enum('Pending','Approved','Denied') DEFAULT 'Pending',
  `date_submitted` timestamp NOT NULL DEFAULT current_timestamp(),
  `registrar_status` enum('Pending','Approved','Rejected') DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `withdrawals`
--

INSERT INTO `withdrawals` (`withdrawal_id`, `enrollment_id`, `reason`, `other_reason`, `additional_info`, `status`, `date_submitted`, `registrar_status`) VALUES
(13, 32, 'Academic Difficulties', '', '', 'Pending', '2025-12-12 19:05:40', 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `withdrawal_requests`
--

CREATE TABLE `withdrawal_requests` (
  `request_id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `subject_name` varchar(100) NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `teacher_status` enum('Pending','Approved','Declined') NOT NULL DEFAULT 'Pending',
  `registrar_status` enum('Pending','Approved','Declined') NOT NULL DEFAULT 'Pending',
  `date_submitted` datetime DEFAULT current_timestamp(),
  `teacher_admin_id` int(11) DEFAULT NULL COMMENT 'ID of the teacher/admin who last took action',
  `registrar_admin_id` int(11) DEFAULT NULL COMMENT 'ID of the registrar/admin who last took action',
  `admin_status` enum('pending','approved','rejected') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`course_id`);

--
-- Indexes for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD PRIMARY KEY (`enrollment_id`),
  ADD KEY `fk_enrollments_courses` (`course_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id_unique` (`student_id`);

--
-- Indexes for table `withdrawals`
--
ALTER TABLE `withdrawals`
  ADD PRIMARY KEY (`withdrawal_id`),
  ADD KEY `enrollment_id` (`enrollment_id`);

--
-- Indexes for table `withdrawal_requests`
--
ALTER TABLE `withdrawal_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `withdrawal_requests_ibfk_1` (`student_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `course_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `enrollments`
--
ALTER TABLE `enrollments`
  MODIFY `enrollment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `withdrawals`
--
ALTER TABLE `withdrawals`
  MODIFY `withdrawal_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `withdrawal_requests`
--
ALTER TABLE `withdrawal_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD CONSTRAINT `fk_enrollments_courses` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE CASCADE;

--
-- Constraints for table `withdrawals`
--
ALTER TABLE `withdrawals`
  ADD CONSTRAINT `withdrawals_ibfk_1` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`enrollment_id`) ON DELETE CASCADE;

--
-- Constraints for table `withdrawal_requests`
--
ALTER TABLE `withdrawal_requests`
  ADD CONSTRAINT `withdrawal_requests_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
