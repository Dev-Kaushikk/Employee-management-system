-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Apr 10, 2026 at 04:57 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `employee_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `log_id` int(11) NOT NULL,
  `username` varchar(100) DEFAULT NULL,
  `action` text DEFAULT NULL,
  `affected_table` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Dumping data for table `activity_logs`

INSERT INTO `activity_logs` (`log_id`, `username`, `action`, `affected_table`, `created_at`) VALUES
(1, 'admin', 'Added Employee: yash', 'employee', '2026-04-03 18:16:38'),
(2, 'admin', 'Exported Employee List to CSV', 'employee', '2026-04-03 18:42:55'),
(3, 'admin', 'Generated Full CSV Report', 'employee', '2026-04-03 18:49:45'),
(4, 'admin', 'Rejected Leave Request ID: 3', 'leave_requests', '2026-04-03 18:51:02'),
(5, 'admin', 'Generated Full CSV Report', 'employee', '2026-04-03 18:53:21'),
(6, 'admin', 'Exported custom CSV report', 'employee', '2026-04-03 19:06:47'),
(7, 'admin', 'Admin marked EMP#3 as Present', 'attendance', '2026-04-04 04:10:41'),
(8, 'admin', 'Admin marked EMP#2 as Absent', 'attendance', '2026-04-04 04:10:43'),
(9, 'admin', 'Admin marked EMP#1 as Leave', 'attendance', '2026-04-04 04:10:45'),
(10, 'admin', 'Admin marked EMP#4 as Present', 'attendance', '2026-04-04 04:10:46'),
(11, 'admin', 'Bulk marked attendees as Present', 'attendance', '2026-04-04 04:14:03'),
(12, 'admin', 'Admin marked EMP#3 as Absent', 'attendance', '2026-04-04 04:14:04'),
(13, 'admin', 'Admin marked EMP#2 as Absent', 'attendance', '2026-04-04 04:14:05'),
(14, 'admin', 'Admin marked EMP#1 as Present', 'attendance', '2026-04-04 04:14:06'),
(15, 'admin', 'Admin marked EMP#4 as Leave', 'attendance', '2026-04-04 04:14:08'),
(16, 'admin', 'Admin marked EMP#3 as Present', 'attendance', '2026-04-04 04:14:10'),
(17, 'Amit Singh', 'Requested Sick Leave for 3 days', 'leave_requests', '2026-04-04 10:28:06'),
(18, 'admin', 'Updated Profile for Employee ID: 3 (Amit Singh)', 'employee', '2026-04-05 18:19:53'),
(19, 'admin', 'Updated Profile for Employee ID: 3 (Amit Singh)', 'employee', '2026-04-05 18:20:01'),
(20, 'admin', 'Bulk marked attendance as Present', 'attendance', '2026-04-05 18:21:11'),
(21, 'admin', 'Approved Leave Request ID: 4', 'leave_requests', '2026-04-05 18:24:21'),
(22, 'admin', 'Marked EMP#3 as Present', 'attendance', '2026-04-05 18:42:59'),
(23, 'admin', 'Posted Announcement: holiday', 'notices', '2026-04-05 19:16:06'),
(24, 'admin', 'Deleted Notice ID: 1', 'notices', '2026-04-06 10:51:11'),
(25, 'admin', 'Bulk marked attendance as Present', 'attendance', '2026-04-06 10:51:43'),
(26, 'admin', 'Bulk marked attendance as Present', 'attendance', '2026-04-06 10:51:46'),
(27, 'admin', 'Marked EMP#3 as Present', 'attendance', '2026-04-06 13:02:09'),
(28, 'admin', 'Marked EMP#2 as Absent', 'attendance', '2026-04-06 13:02:12'),
(29, 'admin', 'Bulk marked attendance as Present', 'attendance', '2026-04-06 13:03:14'),
(30, 'admin', 'Marked EMP#2 as Absent', 'attendance', '2026-04-06 17:04:27'),
(31, 'admin', 'Marked EMP#1 as Absent', 'attendance', '2026-04-06 17:04:28'),
(32, 'admin', 'Posted Announcement: IMPORTANT', 'notices', '2026-04-06 17:06:52'),
(33, 'admin', 'Deleted Notice ID: 2', 'notices', '2026-04-06 17:21:34'),
(34, 'admin', 'Deleted Notice ID: 2', 'notices', '2026-04-06 17:22:08'),
(35, 'admin', 'Posted Announcement: IMPORTANT', 'notices', '2026-04-06 17:22:43'),
(36, 'admin', 'Deleted Notice ID: 3', 'notices', '2026-04-06 17:29:30'),
(37, 'admin', 'Posted Announcement: IMPORTANT', 'notices', '2026-04-06 17:30:12'),
(38, 'Anjali Verma', 'Punched Out', 'attendance', '2026-04-06 18:21:46'),
(39, 'admin', 'Marked EMP#3 as Present', 'attendance', '2026-04-07 03:35:01'),
(40, 'admin', 'Marked EMP#2 as Present', 'attendance', '2026-04-07 03:35:01'),
(41, 'admin', 'Marked EMP#1 as Present', 'attendance', '2026-04-07 03:35:01'),
(42, 'admin', 'Marked EMP#4 as Present', 'attendance', '2026-04-07 03:35:01'),
(43, 'admin', 'Marked EMP#2 as Absent', 'attendance', '2026-04-07 03:38:19'),
(44, 'admin', 'Marked EMP#3 as Present', 'attendance', '2026-04-07 03:38:21'),
(45, 'admin', 'Marked EMP#2 as Present', 'attendance', '2026-04-07 03:38:21'),
(46, 'admin', 'Marked EMP#1 as Present', 'attendance', '2026-04-07 03:38:21'),
(47, 'admin', 'Marked EMP#4 as Present', 'attendance', '2026-04-07 03:38:21'),
(48, 'admin', 'Marked EMP#3 as Present', 'attendance', '2026-04-07 04:01:02'),
(49, 'admin', 'Marked EMP#2 as Present', 'attendance', '2026-04-07 04:01:02'),
(50, 'admin', 'Marked EMP#1 as Present', 'attendance', '2026-04-07 04:01:02'),
(51, 'admin', 'Marked EMP#4 as Present', 'attendance', '2026-04-07 04:01:02'),
(52, 'admin', 'Marked EMP#2 as Absent', 'attendance', '2026-04-07 04:01:03'),
(53, 'admin', 'Marked EMP#3 as Present', 'attendance', '2026-04-07 04:01:05'),
(54, 'admin', 'Marked EMP#2 as Present', 'attendance', '2026-04-07 04:01:05'),
(55, 'admin', 'Marked EMP#1 as Present', 'attendance', '2026-04-07 04:01:05'),
(56, 'admin', 'Marked EMP#4 as Present', 'attendance', '2026-04-07 04:01:05'),
(57, 'admin', 'Marked EMP#2 as Absent', 'attendance', '2026-04-07 04:01:06'),
(58, 'admin', 'Marked EMP#1 as Absent', 'attendance', '2026-04-07 04:01:08'),
(59, 'admin', 'Marked EMP#2 as Present', 'attendance', '2026-04-07 04:01:09'),
(60, 'admin', 'Added Employee: rudransh', 'employee', '2026-04-07 04:04:51'),
(61, 'Amit Singh', 'Punched Out', 'attendance', '2026-04-07 16:47:27'),
(62, 'Amit Singh', 'Updated own profile details', 'employee', '2026-04-07 18:21:28');


-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `role` varchar(20) DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `username`, `password`, `email`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$12$e66r3pEnCnchKWsQ4h0DguTgrTFdo1HNmtAvpgArJ/g0odvBJMc7G', 'admin@company.com', 'super_admin', '2026-04-03 18:15:35'),
(2, 'manager', '$2y$10$8K1p/5w6YgNld2U5z3vO.e4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager@company.com', 'manager', '2026-04-03 18:15:35');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `attendance_id` int(11) NOT NULL,
  `emp_id` int(11) DEFAULT NULL,
  `attendance_date` date DEFAULT NULL,
  `status` enum('Present','Absent','Leave','Late') DEFAULT 'Present',
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`attendance_id`, `emp_id`, `attendance_date`, `status`, `check_in`, `check_out`, `notes`) VALUES
(1, 1, '2026-03-01', 'Present', '09:00:00', '18:00:00', 'On time'),
(2, 1, '2026-03-02', 'Present', '08:45:00', '17:45:00', NULL),
(3, 2, '2026-03-01', 'Late', '09:30:00', '18:30:00', 'Traffic delay'),
(4, 2, '2026-03-02', 'Present', '09:00:00', '18:00:00', NULL),
(5, 3, '2026-03-01', 'Present', '08:30:00', '17:30:00', NULL),
(6, 3, '2026-03-02', 'Leave', NULL, NULL, 'Sick leave'),
(7, 3, '2026-04-04', 'Present', '06:14:10', NULL, NULL),
(8, 2, '2026-04-04', 'Absent', '06:14:05', NULL, NULL),
(9, 1, '2026-04-04', 'Present', '06:14:06', NULL, NULL),
(10, 4, '2026-04-04', 'Leave', '06:14:08', NULL, NULL),
(11, 2, '2026-04-05', 'Absent', '20:50:50', NULL, NULL),
(12, 1, '2026-04-05', 'Absent', '20:50:52', NULL, NULL),
(13, 4, '2026-04-05', 'Present', '20:50:47', NULL, NULL),
(26, 3, '2026-04-05', 'Present', '20:50:47', NULL, NULL),
(55, 3, '2026-04-06', 'Present', '19:04:26', NULL, NULL),
(56, 2, '2026-04-06', 'Present', '19:04:27', '20:21:46', NULL),
(57, 1, '2026-04-06', 'Absent', '19:04:28', NULL, NULL),
(58, 4, '2026-04-06', 'Present', '19:04:26', NULL, NULL),
(81, 3, '2026-04-07', 'Present', '06:01:05', '18:47:27', NULL),
(82, 2, '2026-04-07', 'Present', '06:01:09', NULL, NULL),
(83, 1, '2026-04-07', 'Absent', '06:01:08', NULL, NULL),
(84, 4, '2026-04-07', 'Present', '06:01:05', NULL, NULL);

--
-- Triggers `attendance`
--
DELIMITER $$
CREATE TRIGGER `trg_attendance_after_insert` AFTER INSERT ON `attendance` FOR EACH ROW BEGIN
    INSERT INTO activity_logs (username, action, affected_table)
    VALUES ('system', CONCAT('Inserted attendance record for employee ID ', NEW.emp_id, ' on ', NEW.attendance_date), 'attendance');
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `department`
--

CREATE TABLE `department` (
  `dept_id` int(11) NOT NULL,
  `dept_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `department`
--

INSERT INTO `department` (`dept_id`, `dept_name`) VALUES
(1, 'Human Resources'),
(2, 'Information Technology'),
(3, 'Finance'),
(4, 'Marketing'),
(5, 'Operations'),
(6, 'Sales'),
(7, 'Legal'),
(8, 'Customer Support'),
(9, 'Product Management'),
(10, 'Research & Development');

-- --------------------------------------------------------

--
-- Table structure for table `employee`
--

CREATE TABLE `employee` (
  `emp_id` int(11) NOT NULL,
  `emp_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `street` varchar(255) DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `state` varchar(50) DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `country` varchar(50) DEFAULT NULL,
  `department` varchar(50) DEFAULT NULL,
  `designation` varchar(50) DEFAULT NULL,
  `basic_salary` decimal(10,2) DEFAULT NULL,
  `employment_type` enum('Full-time','Intern','Contract') DEFAULT 'Full-time',
  `employment_status` enum('Active','On Leave','Resigned','Probation') DEFAULT 'Active',
  `hra` decimal(10,2) DEFAULT 0.00,
  `medical` decimal(10,2) DEFAULT 0.00,
  `transport` decimal(10,2) DEFAULT 0.00,
  `phone_bill` decimal(10,2) DEFAULT 0.00,
  `internet` decimal(10,2) DEFAULT 0.00,
  `pf` decimal(10,2) DEFAULT 0.00,
  `tax` decimal(10,2) DEFAULT 0.00,
  `insurance` decimal(10,2) DEFAULT 0.00,
  `life_insurance` decimal(10,2) DEFAULT 0.00,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `dept_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee`
--

INSERT INTO `employee` (`emp_id`, `emp_name`, `email`, `phone`, `dob`, `gender`, `street`, `city`, `state`, `pincode`, `country`, `department`, `designation`, `basic_salary`, `employment_type`, `employment_status`, `hra`, `medical`, `transport`, `phone_bill`, `internet`, `pf`, `tax`, `insurance`, `life_insurance`, `username`, `password`, `created_at`, `updated_at`, `dept_id`) VALUES
(1, 'Rahul Sharma', 'rahul.sharma@company.com', '9876543210', '1990-05-15', 'Male', '123 MG Road', 'Mumbai', 'Maharashtra', '400001', 'India', 'Information Technology', 'Software Engineer', 50000.00, 'Full-time', 'Active', 10000.00, 5000.00, 4000.00, 1500.00, 1000.00, 6000.00, 4000.00, 2000.00, 3000.00, 'rahul.sharma', '$2y$12$oD2d2FWl5LcW6OeY.hO2A.mQUJUipSHuxc36ZWvX8aS/p/4BKJZDa', '2026-04-03 18:15:35', '2026-04-06 18:18:14', 2),
(2, 'Anjali Verma', 'anjali.verma@company.com', '9876501234', '1988-08-22', 'Female', '456 Park Street', 'Delhi', 'Delhi', '110001', 'India', 'Human Resources', 'HR Manager', 60000.00, 'Full-time', 'Active', 12000.00, 6000.00, 4800.00, 1800.00, 1200.00, 7200.00, 4800.00, 2400.00, 3600.00, 'anjali.verma', '$2y$12$Qz/1UnXiVsrnX1dhOsEPCusOkSlo0TZbCSQZiLk1gHdlnUn5B4nE.', '2026-04-03 18:15:35', '2026-04-06 18:18:14', 1),
(3, 'Amit Singh', 'amit.singh@company.com', '9876512348', '1985-12-10', 'Male', '789 Business Avenue', 'Bangalore', 'Karnataka', '560001', 'India', 'Finance', 'Sales Manager', 55000.00, 'Full-time', 'Active', 11000.00, 5500.00, 4400.00, 1650.00, 1100.00, 6600.00, 4400.00, 2200.00, 3300.00, 'amit.singh', '$2y$12$KZWLg.Pt54BAkmMyvJAgeuU8IAoiTx1zM9WYSIG/vBh/NBbwTwuPq', '2026-04-03 18:15:35', '2026-04-07 18:21:28', 3),
(4, 'yash', 'yash123@gmail.com', '9876543210', '1992-05-23', 'Male', 'House No. 243', 'New Delhi', 'Delhi', '110043', 'India', 'Information Technology', 'Senior Manager', 80500.00, 'Full-time', 'Active', 16100.00, 8050.00, 6440.00, 2415.00, 1610.00, 9660.00, 6440.00, 4025.00, 2415.00, 'yash123', '$2y$10$Oyxlj8VLz7/Vz/jtStX2GO8AW.BiP1rlNMqfikrVc1fUnaKNtz/eu', '2026-04-03 18:16:38', '2026-04-03 18:16:38', 2),
(5, 'rudransh', 'rk.sharma@gmail.com', '9876543202', '1991-03-10', 'Male', 'House no. 243, paachosia panna Kair Village Najafgarh New Delhi', 'SOUTH WEST', 'Delhi', '110043', 'India', 'Marketing', 'Sales Manager', 50490.00, 'Contract', 'Active', 10098.00, 5049.00, 4039.20, 1514.70, 1009.80, 6058.80, 4039.20, 2524.50, 1514.70, 'rk.sharma', '$2y$10$O3P57t2hspdGdS8FWG7M5OAkrywvD4nFVL4u0/E6dGoAMrX6aY/QO', '2026-03-23 00:34:51', '2026-04-07 04:04:51', 4);

-- --------------------------------------------------------

--
-- Table structure for table `holidays`
--

CREATE TABLE `holidays` (
  `holiday_id` int(11) NOT NULL,
  `holiday_name` varchar(100) DEFAULT NULL,
  `holiday_date` date DEFAULT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `holidays`
--

INSERT INTO `holidays` (`holiday_id`, `holiday_name`, `holiday_date`, `description`) VALUES
(7, 'New Year\'s Day', '2026-01-01', 'Celebration of the beginning of the new year'),
(8, 'Makar Sankranti', '2026-01-14', 'Harvest festival celebrated in many states of India'),
(9, 'Republic Day', '2026-01-26', 'National holiday commemorating the Constitution of India'),
(10, 'Maha Shivaratri', '2026-02-15', 'Hindu festival in honor of Lord Shiva'),
(11, 'Holi', '2026-03-04', 'Festival of colors celebrated across India'),
(12, 'Good Friday', '2026-04-03', 'Christian holiday commemorating the crucifixion of Jesus Christ'),
(13, 'Labour Day', '2026-05-01', 'International Workers\' Day / Labour Day'),
(14, 'Independence Day', '2026-08-15', 'National holiday marking India\'s independence'),
(15, 'Janmashtami', '2026-09-03', 'Celebration of Lord Krishna\'s birth'),
(16, 'Gandhi Jayanti', '2026-10-02', 'Birth anniversary of Mahatma Gandhi'),
(17, 'Diwali', '2026-11-08', 'Festival of lights celebrated across India'),
(18, 'Christmas', '2026-12-25', 'Public holiday for Christmas celebrations'),
(19, 'Mahavir Jayanti', '2026-04-22', 'Jain festival celebrating the birth of Lord Mahavir'),
(20, 'Buddha Purnima', '2026-05-31', 'Buddhist festival celebrating the birth of Gautama Buddha'),
(21, 'Eid al-Fitr', '2026-03-21', 'Festival marking the end of Ramadan'),
(22, 'Raksha Bandhan', '2026-08-28', 'Festival celebrating sibling bond'),
(23, 'Dussehra', '2026-10-20', 'Festival symbolizing victory of good over evil'),
(24, 'Guru Nanak Jayanti', '2026-11-25', 'Birth anniversary of Guru Nanak Dev Ji'),
(25, 'Muharram', '2026-06-26', 'Islamic new year observance in many regions');

-- --------------------------------------------------------

--
-- Table structure for table `leave_requests`
--

CREATE TABLE `leave_requests` (
  `leave_id` int(11) NOT NULL,
  `emp_id` int(11) DEFAULT NULL,
  `leave_type` enum('Sick','Casual','Annual','Maternity','Other') DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `days_requested` int(11) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `applied_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `approved_by` int(11) DEFAULT NULL,
  `approved_date` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leave_requests`
--

INSERT INTO `leave_requests` (`leave_id`, `emp_id`, `leave_type`, `start_date`, `end_date`, `days_requested`, `reason`, `status`, `applied_date`, `approved_by`, `approved_date`) VALUES
(1, 1, 'Annual', '2024-04-15', '2024-04-20', 6, 'Family vacation', 'Approved', '2026-04-03 18:15:35', NULL, NULL),
(2, 2, 'Sick', '2026-03-10', '2026-03-12', 3, 'Fever', 'Approved', '2026-04-03 18:15:35', NULL, NULL),
(3, 3, 'Casual', '2026-03-25', '2026-03-26', 2, 'Personal work', 'Rejected', '2026-04-03 18:15:35', NULL, NULL),
(4, 3, 'Sick', '2026-04-04', '2026-04-06', 3, 'having fever', 'Approved', '2026-04-04 10:28:06', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `notices`
--

CREATE TABLE `notices` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `posted_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notices`
--

INSERT INTO `notices` (`id`, `title`, `content`, `posted_by`, `created_at`) VALUES
(4, 'IMPORTANT', 'Meeting on 10th April 2026 at 11:00 am.', 'admin', '2026-04-06 17:30:12');

-- --------------------------------------------------------

--
-- Table structure for table `performance_reviews`
--

CREATE TABLE `performance_reviews` (
  `review_id` int(11) NOT NULL,
  `emp_id` int(11) DEFAULT NULL,
  `review_date` date DEFAULT NULL,
  `reviewer_id` int(11) DEFAULT NULL,
  `rating` decimal(3,2) DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `goals` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `performance_reviews`
--

INSERT INTO `performance_reviews` (`review_id`, `emp_id`, `review_date`, `reviewer_id`, `rating`, `comments`, `goals`) VALUES
(1, 1, '2026-03-15', 1, 4.50, 'Excellent performance, good teamwork', 'Lead a project team'),
(2, 2, '2026-03-16', 1, 4.20, 'Strong leadership skills', 'Improve delegation'),
(3, 3, '2026-03-17', 1, 3.80, 'Good technical skills, needs improvement in communication', 'Attend communication training');

-- --------------------------------------------------------

--
-- Table structure for table `salary`
--

CREATE TABLE `salary` (
  `salary_id` int(11) NOT NULL,
  `emp_id` int(11) DEFAULT NULL,
  `month` varchar(20) DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `basic_salary` decimal(10,2) DEFAULT NULL,
  `total_allowances` decimal(10,2) DEFAULT NULL,
  `total_deductions` decimal(10,2) DEFAULT NULL,
  `net_salary` decimal(10,2) DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `status` enum('Pending','Paid','Overdue') DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `salary`
--

INSERT INTO `salary` (`salary_id`, `emp_id`, `month`, `year`, `basic_salary`, `total_allowances`, `total_deductions`, `net_salary`, `payment_date`, `status`) VALUES
(1, 1, 'March', 2026, 50000.00, 21000.00, 15000.00, 56000.00, '2026-03-31', 'Paid'),
(2, 2, 'March', 2026, 60000.00, 25200.00, 18000.00, 67200.00, '2026-03-31', 'Paid'),
(3, 3, 'March', 2026, 55000.00, 23100.00, 16500.00, 61600.00, '2026-03-31', 'Paid'),
(4, 3, 'April', 2026, 55000.00, 23650.00, 16500.00, 62150.00, '2026-04-05', 'Paid'),
(5, 4, 'April', 2026, 80500.00, 34615.00, 22540.00, 92575.00, '2026-04-06', 'Paid');

-- --------------------------------------------------------

--
-- Table structure for table `user_settings`
--

CREATE TABLE `user_settings` (
  `settings_id` int(11) NOT NULL,
  `user_type` enum('admin','employee') NOT NULL,
  `user_key` varchar(64) NOT NULL,
  `notify_email` tinyint(1) NOT NULL DEFAULT 1,
  `notify_system` tinyint(1) NOT NULL DEFAULT 1,
  `theme_pref` enum('light','dark') NOT NULL DEFAULT 'light',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_settings`
--

INSERT INTO `user_settings` (`settings_id`, `user_type`, `user_key`, `notify_email`, `notify_system`, `theme_pref`, `updated_at`) VALUES
(1, 'admin', '1', 1, 1, 'light', '2026-04-08 14:59:09'),
(8, 'admin', '2', 1, 1, 'light', '2026-04-08 15:01:00'),
(9, 'employee', '2', 1, 1, 'light', '2026-04-08 15:01:00'),
(10, 'employee', '1', 1, 1, 'light', '2026-04-08 15:01:00'),
(11, 'employee', '4', 1, 1, 'light', '2026-04-08 15:01:00'),
(12, 'employee', '3', 1, 1, 'light', '2026-04-08 15:01:00'),
(13, 'employee', '5', 1, 1, 'light', '2026-04-08 15:01:00');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`log_id`);

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`attendance_id`),
  ADD UNIQUE KEY `uq_attendance_emp_date` (`emp_id`,`attendance_date`);

--
-- Indexes for table `department`
--
ALTER TABLE `department`
  ADD PRIMARY KEY (`dept_id`);

--
-- Indexes for table `employee`
--
ALTER TABLE `employee`
  ADD PRIMARY KEY (`emp_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `dept_id` (`dept_id`);

--
-- Indexes for table `holidays`
--
ALTER TABLE `holidays`
  ADD PRIMARY KEY (`holiday_id`);

--
-- Indexes for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD PRIMARY KEY (`leave_id`),
  ADD KEY `emp_id` (`emp_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `notices`
--
ALTER TABLE `notices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `performance_reviews`
--
ALTER TABLE `performance_reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `emp_id` (`emp_id`),
  ADD KEY `reviewer_id` (`reviewer_id`);

--
-- Indexes for table `salary`
--
ALTER TABLE `salary`
  ADD PRIMARY KEY (`salary_id`),
  ADD KEY `emp_id` (`emp_id`);

--
-- Indexes for table `user_settings`
--
ALTER TABLE `user_settings`
  ADD PRIMARY KEY (`settings_id`),
  ADD UNIQUE KEY `uq_user_settings` (`user_type`,`user_key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=114;

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `attendance_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=85;

--
-- AUTO_INCREMENT for table `department`
--
ALTER TABLE `department`
  MODIFY `dept_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `employee`
--
ALTER TABLE `employee`
  MODIFY `emp_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `holidays`
--
ALTER TABLE `holidays`
  MODIFY `holiday_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `leave_requests`
--
ALTER TABLE `leave_requests`
  MODIFY `leave_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `notices`
--
ALTER TABLE `notices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `performance_reviews`
--
ALTER TABLE `performance_reviews`
  MODIFY `review_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `salary`
--
ALTER TABLE `salary`
  MODIFY `salary_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user_settings`
--
ALTER TABLE `user_settings`
  MODIFY `settings_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`emp_id`) REFERENCES `employee` (`emp_id`) ON DELETE CASCADE;

--
-- Constraints for table `employee`
--
ALTER TABLE `employee`
  ADD CONSTRAINT `employee_ibfk_1` FOREIGN KEY (`dept_id`) REFERENCES `department` (`dept_id`);

--
-- Constraints for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD CONSTRAINT `leave_requests_ibfk_1` FOREIGN KEY (`emp_id`) REFERENCES `employee` (`emp_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leave_requests_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `admin` (`admin_id`);

--
-- Constraints for table `performance_reviews`
--
ALTER TABLE `performance_reviews`
  ADD CONSTRAINT `performance_reviews_ibfk_1` FOREIGN KEY (`emp_id`) REFERENCES `employee` (`emp_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `performance_reviews_ibfk_2` FOREIGN KEY (`reviewer_id`) REFERENCES `admin` (`admin_id`);

--
-- Constraints for table `salary`
--
ALTER TABLE `salary`
  ADD CONSTRAINT `salary_ibfk_1` FOREIGN KEY (`emp_id`) REFERENCES `employee` (`emp_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
