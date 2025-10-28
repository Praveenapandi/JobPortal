-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Oct 11, 2025 at 07:39 AM
-- Server version: 9.1.0
-- PHP Version: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `job_portal`
--

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

DROP TABLE IF EXISTS `applications`;
CREATE TABLE IF NOT EXISTS `applications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `job_id` int NOT NULL,
  `job_seeker_id` int NOT NULL,
  `applied_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `cover_letter` text,
  `resume_path` varchar(255) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `job_id` (`job_id`),
  KEY `job_seeker_id` (`job_seeker_id`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `applications`
--

INSERT INTO `applications` (`id`, `job_id`, `job_seeker_id`, `applied_at`, `cover_letter`, `resume_path`, `full_name`, `email`, `phone`) VALUES
(1, 1, 1, '2025-10-11 04:14:24', NULL, NULL, NULL, NULL, NULL),
(2, 2, 1, '2025-10-11 05:14:49', NULL, NULL, NULL, NULL, NULL),
(3, 3, 1, '2025-10-11 05:33:03', '', 'uploads/resume_1_1760160783.pdf', 'Praveena', 'praveenapandi05@gmail.com', '9344719027'),
(4, 9, 1, '2025-10-11 07:38:33', '', 'uploads/resume_1_1760168313.pdf', 'Praveena', 'praveenapandi05@gmail.com', '9344719027');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'IT'),
(2, 'Sales'),
(3, 'Marketing'),
(4, 'Finance'),
(5, 'Healthcare'),
(6, 'Education');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employer_id` int NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(100) NOT NULL,
  `category_id` int NOT NULL,
  `skills_required` text NOT NULL,
  `salary_range` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `employer_id` (`employer_id`),
  KEY `category_id` (`category_id`)
) ENGINE=MyISAM AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `jobs`
--

INSERT INTO `jobs` (`id`, `employer_id`, `title`, `description`, `location`, `category_id`, `skills_required`, `salary_range`, `created_at`) VALUES
(11, 3, 'Marketing Specialist', 'Creative marketing specialist for digital campaign', 'Remote', 3, 'Marketing, SEO, Social Media, Analytics', '$50,000 - $65,000', '2025-10-11 07:38:07'),
(10, 2, 'Sales Executive', 'Dynamic sales professional needed', 'Chicago', 2, 'Sales, Communication, CRM', '$50,000 - $65,000', '2025-10-11 07:38:07'),
(9, 2, 'Sales Manager', 'Experienced sales manager to lead our sales team', 'Chicago', 2, 'Sales, Management, Communication', '$70,000 - $90,000', '2025-10-11 07:38:07'),
(8, 1, 'Senior PHP Developer', 'We are looking for an experienced PHP developer', 'New York', 1, 'PHP, MySQL, Laravel, JavaScript', '$70,000 - $90,000', '2025-10-11 07:38:07'),
(7, 1, 'Web Developer', 'We are looking for a skilled web developer with PHP, MySQL, JavaScript, HTML, CSS', 'New York', 1, 'PHP, MySQL, JavaScript, HTML, CSS', '$60,000 - $80,000', '2025-10-11 07:38:07'),
(12, 3, 'Marketing Manager', 'Lead our marketing team to success', 'Remote', 3, 'Marketing, SEO, Analytics', '$60,000 - $80,000', '2025-10-11 07:38:08'),
(13, 4, 'Financial Analyst', 'Analyze financial data and create reports', 'New York', 4, 'Finance, Excel, Data Analysis', '$65,000 - $85,000', '2025-10-11 07:38:08'),
(14, 4, 'Accountant', 'Manage accounts and financial records', 'Chicago', 4, 'Accounting, Excel, QuickBooks', '$55,000 - $75,000', '2025-10-11 07:38:08');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `user_type` enum('admin','employer','job_seeker') NOT NULL,
  `resume_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `user_type`, `resume_path`, `created_at`) VALUES
(1, 'Praveena', 'praveenapandi05@gmail.com', '$2y$10$pV.JN3Lkbq.pdydvdxhd3.w1Nrjc2xQJnjbhIYg84SxvlgzM.6rFy', 'job_seeker', NULL, '2025-10-11 03:56:49'),
(2, 'Administrator', 'admin@jobportal.com', 'admin', 'admin', NULL, '2025-10-11 05:36:25'),
(3, 'Praveena', 'praveenapandi02@gmail.com', '$2y$10$CPbpIOatKArz2Nwq1BbZSeIub.paBlExruruOM7nv7RERjrG1jDf.', 'admin', NULL, '2025-10-11 05:57:18');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
