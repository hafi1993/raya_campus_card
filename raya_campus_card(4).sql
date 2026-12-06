-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 02, 2026 at 10:04 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `raya_campus_card`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_password_resets`
--

CREATE TABLE `admin_password_resets` (
  `id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_password_resets`
--

INSERT INTO `admin_password_resets` (`id`, `token_hash`, `expires_at`, `used_at`, `created_at`) VALUES
(4, '4d2b71d5fe1c2214a4fb1ab82c55804b529a3991218bda9767caf057f5d66a56', '2026-11-25 06:48:24', '2026-11-25 06:34:57', '2026-11-25 06:33:24');

-- --------------------------------------------------------

--
-- Table structure for table `admin_security_questions`
--

CREATE TABLE `admin_security_questions` (
  `id` int(11) NOT NULL,
  `admin_user_id` int(11) NOT NULL,
  `security_question` varchar(255) NOT NULL,
  `answer_hash` varchar(255) NOT NULL,
  `failed_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_security_questions`
--

INSERT INTO `admin_security_questions` (`id`, `admin_user_id`, `security_question`, `answer_hash`, `failed_attempts`, `locked_until`, `created_at`, `updated_at`) VALUES
(1, 1, 'what is your favorite food', '$2y$12$Movmh9qBJP1/oAjN76.b2.ECwUyoj6Ej5QOJT2o74VY0sRmr9Baly', 0, NULL, '2026-12-02 08:53:24', '2026-12-02 08:53:24');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_records`
--

CREATE TABLE `attendance_records` (
  `id` int(11) NOT NULL,
  `attendance_session_id` int(11) NOT NULL,
  `student_user_id` int(11) NOT NULL,
  `attendance_status` enum('Present','Absent') NOT NULL DEFAULT 'Absent',
  `attendance_method` enum('QR Scan','Manual','Automatic') NOT NULL DEFAULT 'Manual',
  `marked_by_lecturer_id` int(11) NOT NULL,
  `marked_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_records`
--

INSERT INTO `attendance_records` (`id`, `attendance_session_id`, `student_user_id`, `attendance_status`, `attendance_method`, `marked_by_lecturer_id`, `marked_at`) VALUES
(1, 2, 2, 'Present', 'Manual', 12, '2026-11-26 14:18:44'),
(2, 2, 6, 'Absent', 'Manual', 12, '2026-11-26 14:31:17'),
(3, 4, 24, 'Present', 'QR Scan', 12, '2026-11-30 08:41:14'),
(5, 4, 23, 'Absent', 'Automatic', 12, '2026-11-30 08:41:26'),
(7, 5, 24, 'Present', 'QR Scan', 11, '2026-11-30 16:39:50'),
(8, 6, 23, 'Present', 'QR Scan', 10, '2026-12-01 08:48:52'),
(9, 6, 24, 'Present', 'QR Scan', 10, '2026-12-01 08:49:47'),
(11, 7, 7, 'Present', 'QR Scan', 19, '2026-12-02 07:55:49'),
(14, 7, 8, 'Absent', 'Automatic', 19, '2026-12-02 07:56:57');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_sessions`
--

CREATE TABLE `attendance_sessions` (
  `id` int(11) NOT NULL,
  `schedule_id` int(11) NOT NULL,
  `lecturer_user_id` int(11) NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('Open','Closed') NOT NULL DEFAULT 'Open',
  `opened_at` timestamp NULL DEFAULT current_timestamp(),
  `closed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_sessions`
--

INSERT INTO `attendance_sessions` (`id`, `schedule_id`, `lecturer_user_id`, `attendance_date`, `status`, `opened_at`, `closed_at`) VALUES
(1, 6, 14, '2026-11-26', 'Open', '2026-11-26 11:01:56', NULL),
(2, 8, 12, '2026-11-26', 'Closed', '2026-11-26 11:09:09', '2026-11-26 17:31:17'),
(3, 9, 19, '2026-11-27', 'Open', '2026-11-27 19:27:10', NULL),
(4, 10, 12, '2026-11-30', 'Closed', '2026-11-30 07:07:15', '2026-11-30 11:41:26'),
(5, 1, 11, '2026-11-30', 'Open', '2026-11-30 16:39:27', NULL),
(6, 2, 10, '2026-12-01', 'Closed', '2026-12-01 08:48:41', '2026-12-01 11:50:56'),
(7, 5, 19, '2026-12-02', 'Closed', '2026-12-02 07:53:35', '2026-12-02 10:56:57');

-- --------------------------------------------------------

--
-- Table structure for table `cafeteria_access_logs`
--

CREATE TABLE `cafeteria_access_logs` (
  `id` int(11) NOT NULL,
  `student_user_id` int(11) NOT NULL,
  `cafeteria_staff_user_id` int(11) NOT NULL,
  `card_number` varchar(50) NOT NULL,
  `meal_type` enum('Breakfast','Lunch','Dinner') NOT NULL DEFAULT 'Breakfast',
  `verification_status` enum('Verified') NOT NULL DEFAULT 'Verified',
  `scanned_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cafeteria_access_logs`
--

INSERT INTO `cafeteria_access_logs` (`id`, `student_user_id`, `cafeteria_staff_user_id`, `card_number`, `meal_type`, `verification_status`, `scanned_at`) VALUES
(3, 7, 20, 'RU-A5DB24F5', 'Lunch', 'Verified', '2026-11-28 08:40:20'),
(4, 18, 20, 'RU-353E5C9D', 'Lunch', 'Verified', '2026-11-28 08:42:34'),
(5, 16, 20, 'RU-4C34E75B', 'Lunch', 'Verified', '2026-11-28 09:01:20'),
(6, 17, 20, 'RU-70904A3B', 'Lunch', 'Verified', '2026-11-28 09:03:14'),
(7, 22, 20, 'RU-FD4EA78A', 'Lunch', 'Verified', '2026-11-28 09:22:52'),
(8, 24, 20, 'RU-2026-000024-066D', 'Lunch', 'Verified', '2026-11-30 09:16:23'),
(9, 24, 20, 'RU-2026-000024-066D', 'Lunch', 'Verified', '2026-12-01 08:46:44'),
(10, 23, 20, 'RU-8CA55D4F', 'Lunch', 'Verified', '2026-12-01 08:47:48');

-- --------------------------------------------------------

--
-- Table structure for table `campus_cards`
--

CREATE TABLE `campus_cards` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `card_number` varchar(50) NOT NULL,
  `issue_date` date NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `qr_code_value` varchar(255) DEFAULT NULL,
  `status` enum('Active','Inactive','Lost','Expired') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `campus_cards`
--

INSERT INTO `campus_cards` (`id`, `user_id`, `card_number`, `issue_date`, `expiry_date`, `qr_code_value`, `status`, `created_at`) VALUES
(2, 7, 'RU-A5DB24F5', '2026-11-22', NULL, '63906b7709da7bca8e2822f1b69ecd37', 'Active', '2026-11-22 12:48:35'),
(3, 8, 'RU-7FF2ABAC', '2026-11-22', NULL, 'e25aac41f07668dbc742c91271cd1b8c', 'Active', '2026-11-22 13:22:05'),
(5, 9, 'RU-9BDA2848', '2026-11-22', NULL, '2eaa41823e77d3fc750c6c83f81335aa', 'Active', '2026-11-22 14:21:06'),
(6, 16, 'RU-4C34E75B', '2026-11-26', NULL, 'f1a0e086ee5bd42eda0b066b904cd385', 'Active', '2026-11-26 12:20:50'),
(7, 17, 'RU-70904A3B', '2026-11-26', NULL, '5af8e505f1584bcfda75cfb38a3970c9', 'Active', '2026-11-26 14:26:57'),
(8, 18, 'RU-353E5C9D', '2026-11-26', NULL, 'f8e68e91e6523bc62dfb45b3554cc38f', 'Active', '2026-11-26 16:34:27'),
(9, 22, 'RU-FD4EA78A', '2026-11-28', NULL, '23ee645be114990e4f048368e063e83d', 'Active', '2026-11-28 09:22:27'),
(10, 23, 'RU-8CA55D4F', '2026-11-28', NULL, '293a23ea4581e6813609ad613821b5ec', 'Active', '2026-11-28 18:56:40'),
(11, 24, 'RU-2026-000024-066D', '2026-11-30', NULL, '9b023311dd8982b81c306e476b3106c8211aa71ef63d21f3', 'Active', '2026-11-30 08:08:29'),
(12, 36, 'RU-2026-000036-347B', '2026-12-01', NULL, '66ec2c92243b611657178015efdfaf36c786ad39d7a8bfd1', 'Active', '2026-12-01 19:49:52'),
(13, 37, 'RU-2026-000037-ADE7', '2026-12-02', NULL, '48d600743e7ba173a992a07670542b9f4bf9f8703f69935b', 'Active', '2026-12-02 06:09:05');

-- --------------------------------------------------------

--
-- Table structure for table `lecturers`
--

CREATE TABLE `lecturers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `lecturer_id` varchar(30) DEFAULT NULL,
  `department` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lecturers`
--

INSERT INTO `lecturers` (`id`, `user_id`, `lecturer_id`, `department`, `phone`) VALUES
(1, 10, NULL, 'computer science', '0912345600'),
(2, 11, NULL, 'computer science', '0999999669'),
(3, 12, NULL, 'computer science', '0912211221'),
(4, 13, NULL, 'information technology', '0954454554'),
(5, 14, NULL, 'information technology', '0993232123'),
(6, 19, NULL, 'information technology', '0978654333');

-- --------------------------------------------------------

--
-- Table structure for table `lecturer_schedules`
--

CREATE TABLE `lecturer_schedules` (
  `id` int(11) NOT NULL,
  `lecturer_user_id` int(11) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `section` varchar(30) DEFAULT NULL,
  `course_name` varchar(150) DEFAULT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday') NOT NULL,
  `session` enum('Morning','Afternoon') NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lecturer_schedules`
--

INSERT INTO `lecturer_schedules` (`id`, `lecturer_user_id`, `department`, `academic_year`, `section`, `course_name`, `day_of_week`, `session`, `start_time`, `end_time`, `created_at`, `updated_at`) VALUES
(1, 11, 'computer science', '4th Year', 'A', 'java', 'Monday', 'Afternoon', '14:30:00', '17:30:00', '2026-11-25 16:46:28', '2026-11-29 09:12:33'),
(2, 10, 'computer science', '4th Year', 'A', 'compiler design', 'Tuesday', 'Morning', '08:30:00', '11:30:00', '2026-11-25 16:59:33', '2026-11-29 09:14:19'),
(3, 11, NULL, NULL, NULL, NULL, 'Tuesday', 'Morning', NULL, NULL, '2026-11-25 16:59:48', '2026-11-25 16:59:48'),
(4, 12, NULL, NULL, NULL, NULL, 'Tuesday', 'Afternoon', NULL, NULL, '2026-11-25 17:00:04', '2026-11-25 17:00:04'),
(5, 19, 'information technology', '4th Year', 'A', 'c++', 'Wednesday', 'Morning', '08:30:00', '11:30:00', '2026-11-25 17:00:37', '2026-12-02 07:51:23'),
(6, 14, NULL, NULL, NULL, NULL, 'Thursday', 'Morning', NULL, NULL, '2026-11-25 17:04:56', '2026-11-25 17:04:56'),
(7, 13, NULL, NULL, NULL, NULL, 'Friday', 'Afternoon', NULL, NULL, '2026-11-25 17:05:08', '2026-11-25 17:05:08'),
(8, 12, NULL, NULL, NULL, NULL, 'Thursday', 'Afternoon', NULL, NULL, '2026-11-26 11:00:32', '2026-11-26 11:13:55'),
(9, 19, NULL, NULL, NULL, NULL, 'Friday', 'Morning', NULL, NULL, '2026-11-26 17:21:12', '2026-11-26 17:21:12'),
(10, 12, 'computer science', '4th Year', 'A', 'web programing', 'Monday', 'Morning', '08:30:00', '11:30:00', '2026-11-29 09:10:51', '2026-11-29 09:10:51');

-- --------------------------------------------------------

--
-- Table structure for table `library_access_logs`
--

CREATE TABLE `library_access_logs` (
  `id` int(11) NOT NULL,
  `student_user_id` int(11) NOT NULL,
  `librarian_user_id` int(11) NOT NULL,
  `card_number` varchar(50) NOT NULL,
  `verification_status` enum('Verified') NOT NULL DEFAULT 'Verified',
  `scanned_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `library_access_logs`
--

INSERT INTO `library_access_logs` (`id`, `student_user_id`, `librarian_user_id`, `card_number`, `verification_status`, `scanned_at`) VALUES
(1, 7, 15, 'RU-A5DB24F5', 'Verified', '2026-11-27 17:27:05'),
(2, 7, 15, 'RU-A5DB24F5', 'Verified', '2026-11-27 17:29:08'),
(3, 7, 15, 'RU-A5DB24F5', 'Verified', '2026-11-27 17:29:30'),
(4, 18, 15, 'RU-353E5C9D', 'Verified', '2026-11-27 17:31:31'),
(5, 23, 15, 'RU-8CA55D4F', 'Verified', '2026-11-28 19:16:52'),
(6, 23, 15, 'RU-8CA55D4F', 'Verified', '2026-11-28 19:37:26'),
(7, 23, 15, 'RU-8CA55D4F', 'Verified', '2026-11-30 07:05:37'),
(8, 24, 15, 'RU-2026-000024-066D', 'Verified', '2026-12-01 20:30:47'),
(9, 23, 15, 'RU-8CA55D4F', 'Verified', '2026-12-02 05:47:00'),
(10, 23, 15, 'RU-8CA55D4F', 'Verified', '2026-12-02 05:47:18');

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `staff_id` varchar(30) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`id`, `user_id`, `staff_id`, `department`, `position`, `phone`) VALUES
(1, 15, 'LIB-77BB873C', 'Library', 'Librarian', '0989765400'),
(2, 20, 'CAF-93B160AF', 'Cafeteria', 'Cafeteria Staff', '0989000011'),
(3, 26, 'CAF-9D2B4976', 'Cafeteria', 'Cafeteria Staff', '0943994111');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `student_id` varchar(30) NOT NULL,
  `department` varchar(100) NOT NULL,
  `year_of_study` varchar(20) DEFAULT NULL,
  `section` varchar(30) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `user_id`, `student_id`, `department`, `year_of_study`, `section`, `phone`, `photo`) VALUES
(3, 7, 'RU/09000/18', 'Information Technology', '4th Year', 'A', '0912345670', NULL),
(4, 8, 'RU/09457/18', 'information technology', '4th Year', 'A', '0956437823', NULL),
(5, 9, 'RU/09411/18', 'information technology', '2nd Year', 'B', '0923145678', NULL),
(6, 16, 'RU/05123/18', 'Computer Science', '4th Year', 'B', '0989988900', NULL),
(7, 17, 'RU/00003/18', 'Computer Science', '4th Year', 'B', '0989454321', NULL),
(8, 18, 'RU/56663/18', 'Information Technology', '4th Year', 'B', '0934434356', NULL),
(9, 22, 'RU/09777', 'Computer Science', '4th Year', 'B', '0955667744', NULL),
(10, 23, 'RU/07920/18', 'Computer Science', '4th Year', 'A', '0943994117', 'uploads/student_photos/8e641bf32526afd8cdbffb2ef57a5d4e.jpg'),
(11, 24, 'RU/34677/18', 'Computer Science', '4th Year', 'A', '0999887734', 'uploads/student_photos/9e0b7a84bdb23fd45a1378dd83e31140.jpg'),
(12, 36, 'RU/45465/18', 'Computer Science', '4th Year', 'C', '0909909087', NULL),
(13, 37, 'RU/12345/16', 'Agriculture', '4th Year', 'A', '0967543245', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('Administrator','Super Admin','Sub-Admin','Student','Lecturer','Librarian','Cafeteria Staff','Security Officer') NOT NULL,
  `sub_admin_type` enum('Student','Lecturer','Cafeteria','Library') DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `admin_slot` tinyint(4) GENERATED ALWAYS AS (case when `role` in ('Administrator','Super Admin') then 1 else NULL end) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `username`, `email`, `password_hash`, `role`, `sub_admin_type`, `status`, `created_at`, `created_by`) VALUES
(1, 'haftamu', 'hafi', 'haftamu49@gmail.com', '$2y$12$YASg.FZpSoLdh6BPIjK/7eiznrFQavfw8Z.IEFTeOgEpj20kYxHVO', 'Super Admin', NULL, 'Active', '2026-11-22 08:03:55', NULL),
(2, 'abrha', 'abrsh', 'zjymo59997@minitts.net', '$2y$12$vfcT5fdFqF9C8bWwdLjp2OuP41PE/0AlZo1cjW9fs7xD8abEbBxNG', 'Student', NULL, 'Active', '2026-11-22 11:18:34', NULL),
(6, 'yesof', 'joseph', 'jofs@gmail.com', '$2y$12$nyceKZAdxTibXjGW9MJQM.cIAAe7399p2WH/K8AT8rA9Qsx3/c0o.', 'Student', NULL, 'Active', '2026-11-22 11:35:20', NULL),
(7, 'daniel', 'dany', 'dani12@gmail.com', '$2y$12$1zeHHZPmkY8fsr7fM59Ts.kH5QUnm689qh8kv///NWSP1uESZ1msK', 'Student', NULL, 'Active', '2026-11-22 12:41:41', NULL),
(8, 'meles', 'mele', 'mele59997@minitts.net', '$2y$12$l4/52ob8Ntf3E.1iCgCm1u6BcjVtnMIP2iOf1kLXTP4U3xaksWba.', 'Student', NULL, 'Active', '2026-11-22 13:21:45', NULL),
(9, 'abebe', 'abe', 'abe12@gmail.com', '$2y$12$QZ8oTE49.h/rlESI8eFQdeISxnVlvzBkK5PplEut2Fbw6OZd.NFay', 'Student', NULL, 'Active', '2026-11-22 14:16:46', NULL),
(10, 'mebrahtu', 'mebre', 'mebrahtu11@gmail.com', '$2y$12$LHcI/6j6KSVO26dKgDNmCu2/n6BHPOpuPcjs.4e85mUc1K/aI1sZ.', 'Lecturer', NULL, 'Active', '2026-11-25 07:34:00', NULL),
(11, 'tolesa', 'tole', 'tolesa12@gmail.com', '$2y$12$QZhf0lh81mTbCKyw0aDeCexaQq04csG6zi1PGfyaZZvqcHdQqbBdu', 'Lecturer', NULL, 'Active', '2026-11-25 16:22:07', NULL),
(12, 'assefa', 'ase', 'assefa12@gmail.com', '$2y$12$DT6P4W.Hvb3Y4PDHfC1IY.ANhH9ax42yhXIa8s0WQnJLGe/YTk4we', 'Lecturer', NULL, 'Active', '2026-11-25 16:23:50', NULL),
(13, 'dawit', 'dawit', 'dawit49@gmail.com', '$2y$12$FZ3GqoyawhnLN0NN5CzhJe1aOx5mOUnpJfMUUEFqUSZN.9NKkad3S', 'Lecturer', NULL, 'Active', '2026-11-25 17:02:18', NULL),
(14, 'henok', 'henok', 'henok12@gmail.com', '$2y$12$1Yo/INe4KBqVwXf/0Jos1etqNK7F/1IQ4dIfs1Mori/R2Ojxxqr86', 'Lecturer', NULL, 'Active', '2026-11-25 17:03:30', NULL),
(15, 'robel', 'robel39@gmail.com', 'robel39@gmail.com', '$2y$12$mvg6mkABUJJc3oEo.tz23.56nn9LfWa3n6jpAzJCvmZDjypYmKWLu', 'Librarian', NULL, 'Active', '2026-11-26 07:09:12', NULL),
(16, 'kidu', 'kidu', 'rkidu39@gmail.com', '$2y$12$ziDG9NwUrAE.0T5gIPHtYOHCzbskvRJt7fQ7lEYEdLChEG93y4PtW', 'Student', NULL, 'Active', '2026-11-26 12:20:29', NULL),
(17, 'gere', 'gere', 'gere9@gmail.com', '$2y$12$6TOlqw/Di3H6Tdp9QcKrFuS1aHbIKtGhyKa1ncMYxj9aOsFWU77Yi', 'Student', NULL, 'Active', '2026-11-26 14:25:45', NULL),
(18, 'reta', 'reta', 'retass239@gmail.com', '$2y$12$BFJWMZpy7fO1PHdYsesP5OBy5MKJYxEdhX/2Hs59T4s7ZQ3IZm3Wy', 'Student', NULL, 'Active', '2026-11-26 16:34:14', NULL),
(19, 'aman', 'aman', 'aman123@gmail.com', '$2y$12$fY2eRTgE0k9iN7JQoc3sHOmxVlAvN.9hcyVyVGgEbF8nZsZfKjYsW', 'Lecturer', NULL, 'Active', '2026-11-26 16:36:22', NULL),
(20, 'zebre', 'zebreabruk12@gmail.com', 'zebreabruk12@gmail.com', '$2y$12$Vfh3vC2sRXmJB0FsQ0gF5.FtXIhHm4t.jAQUv/KJy/lrec.HUQBNK', 'Cafeteria Staff', NULL, 'Active', '2026-11-27 17:58:14', NULL),
(22, 'abrsh', 'abrsha', 'abreha12@gmail.com', '$2y$12$FNtoxTDSuznZCA1qL2O.0OzjgEQvsLCYvmtXPNiVHfd/6ludleZz2', 'Student', NULL, 'Active', '2026-11-28 09:22:02', NULL),
(23, 'haftamu', 'haftsh', 'haftsh13@gmail.com', '$2y$12$Ujr2G4yXKdiDmjP43ZbKSec68Lln5KFeVWB0HfHzQY7i/23ObnLu2', 'Student', NULL, 'Active', '2026-11-28 18:56:25', NULL),
(24, 'eyerus', 'eye', 'eyerus32@gmail.com', '$2y$12$wmBu8YEfEqXUNrnCA5QlFuRps7HnuDz4mSNToXMwjVSFoYwqgxoJu', 'Student', NULL, 'Active', '2026-11-30 08:06:56', NULL),
(25, 'zebreabruk', 'zebre', 'zebre11@gmail.com', '$2y$12$8Sgd0zXKsrR/VCAwlrnN4eDVPBgbsEc4BGP43vfWqji7W5nj2FOUq', 'Sub-Admin', 'Cafeteria', 'Active', '2026-11-30 19:35:41', NULL),
(26, 'berhe', 'berhe11@gmail.com', 'berhe11@gmail.com', '$2y$12$Fg3HEZ/yqJ95AQ.E/n8.uu4A8DgRvQXuPuZym40adoSmyjIDWEwxa', 'Cafeteria Staff', NULL, 'Active', '2026-11-30 20:07:17', NULL),
(32, 'bre', 'bre', 'bre11@gmail.com', '$2y$12$VU9D8iqqVbAqkxSsoMb/KeA0sQk0U61dVERWfN.FlQBnZ/w2UUTh2', 'Sub-Admin', 'Student', 'Active', '2026-12-01 18:20:04', NULL),
(33, 'asfaw', 'asfaw', 'asfaw11@gmail.com', '$2y$12$eZCZWISzGvpjsZV8GPKxv.cmS/rMmBE/eCEYdffGmffsY7HhhnXSC', 'Sub-Admin', 'Lecturer', 'Active', '2026-12-01 18:23:25', NULL),
(34, 'teame', 'teame', 'teame11@gmail.com', '$2y$12$z71yq.GxrSc6EUsP6w/GYuE.vGqjKi7zwy1Hfus1xXteOnKjF05Pu', 'Sub-Admin', 'Library', 'Active', '2026-12-01 18:26:13', NULL),
(35, 'sobo', 'sobo', 'sob11@gmail.com', '$2y$12$9GZyyUkU/o7YuT/6CPWscOyvrRfSkpr3ClhAuvYCNL/3iX2I66T36', 'Sub-Admin', 'Student', 'Active', '2026-12-01 18:58:29', 1),
(36, 'ashenafi', 'ashu', 'ashu12@gmail.com', '$2y$12$HDgir30wpRUrF4.v7rhZ2.1EYWYfjQjI1dqEFB/LPW43aN3qmkLtm', 'Student', NULL, 'Active', '2026-12-01 19:49:44', NULL),
(37, 'zeslasie', 'zeslasie', 'zeslasie13@gmail.com', '$2y$12$G7PApv.5QGrE/tvd/tobousoZgyE9ms.RTTRaGxSTt8Y7MkVCXpJu', 'Student', NULL, 'Active', '2026-12-02 06:08:52', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_password_resets`
--
ALTER TABLE `admin_password_resets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token_hash` (`token_hash`);

--
-- Indexes for table `admin_security_questions`
--
ALTER TABLE `admin_security_questions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `admin_user_id` (`admin_user_id`);

--
-- Indexes for table `attendance_records`
--
ALTER TABLE `attendance_records`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_attendance` (`attendance_session_id`,`student_user_id`),
  ADD KEY `fk_record_student` (`student_user_id`),
  ADD KEY `fk_record_lecturer` (`marked_by_lecturer_id`);

--
-- Indexes for table `attendance_sessions`
--
ALTER TABLE `attendance_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_schedule_date` (`schedule_id`,`attendance_date`),
  ADD KEY `fk_attendance_lecturer` (`lecturer_user_id`);

--
-- Indexes for table `cafeteria_access_logs`
--
ALTER TABLE `cafeteria_access_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_cafeteria_student` (`student_user_id`),
  ADD KEY `idx_cafeteria_staff` (`cafeteria_staff_user_id`),
  ADD KEY `idx_cafeteria_time` (`scanned_at`);

--
-- Indexes for table `campus_cards`
--
ALTER TABLE `campus_cards`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `card_number` (`card_number`),
  ADD UNIQUE KEY `qr_code_value` (`qr_code_value`);

--
-- Indexes for table `lecturers`
--
ALTER TABLE `lecturers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `lecturer_id` (`lecturer_id`);

--
-- Indexes for table `lecturer_schedules`
--
ALTER TABLE `lecturer_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_schedule_lecturer` (`lecturer_user_id`);

--
-- Indexes for table `library_access_logs`
--
ALTER TABLE `library_access_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_library_student` (`student_user_id`),
  ADD KEY `idx_library_librarian` (`librarian_user_id`),
  ADD KEY `idx_library_scanned_at` (`scanned_at`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `staff_id` (`staff_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `unique_single_admin` (`admin_slot`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_password_resets`
--
ALTER TABLE `admin_password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `admin_security_questions`
--
ALTER TABLE `admin_security_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `attendance_records`
--
ALTER TABLE `attendance_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `attendance_sessions`
--
ALTER TABLE `attendance_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `cafeteria_access_logs`
--
ALTER TABLE `cafeteria_access_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `campus_cards`
--
ALTER TABLE `campus_cards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `lecturers`
--
ALTER TABLE `lecturers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `lecturer_schedules`
--
ALTER TABLE `lecturer_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `library_access_logs`
--
ALTER TABLE `library_access_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_security_questions`
--
ALTER TABLE `admin_security_questions`
  ADD CONSTRAINT `admin_security_questions_ibfk_1` FOREIGN KEY (`admin_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance_records`
--
ALTER TABLE `attendance_records`
  ADD CONSTRAINT `fk_record_lecturer` FOREIGN KEY (`marked_by_lecturer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_record_session` FOREIGN KEY (`attendance_session_id`) REFERENCES `attendance_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_record_student` FOREIGN KEY (`student_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `attendance_sessions`
--
ALTER TABLE `attendance_sessions`
  ADD CONSTRAINT `fk_attendance_lecturer` FOREIGN KEY (`lecturer_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_attendance_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `lecturer_schedules` (`id`);

--
-- Constraints for table `cafeteria_access_logs`
--
ALTER TABLE `cafeteria_access_logs`
  ADD CONSTRAINT `cafeteria_access_logs_ibfk_1` FOREIGN KEY (`student_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `cafeteria_access_logs_ibfk_2` FOREIGN KEY (`cafeteria_staff_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `campus_cards`
--
ALTER TABLE `campus_cards`
  ADD CONSTRAINT `campus_cards_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lecturers`
--
ALTER TABLE `lecturers`
  ADD CONSTRAINT `lecturers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lecturer_schedules`
--
ALTER TABLE `lecturer_schedules`
  ADD CONSTRAINT `fk_schedule_lecturer` FOREIGN KEY (`lecturer_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `library_access_logs`
--
ALTER TABLE `library_access_logs`
  ADD CONSTRAINT `fk_library_librarian` FOREIGN KEY (`librarian_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_library_student` FOREIGN KEY (`student_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `staff`
--
ALTER TABLE `staff`
  ADD CONSTRAINT `staff_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
