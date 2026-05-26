-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 11, 2026 at 09:15 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `helpdesk_prapa`
--

-- --------------------------------------------------------

--
-- Table structure for table `attachments`
--

CREATE TABLE `attachments` (
  `id` int(11) NOT NULL,
  `ticket_id` int(11) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `file_size` int(11) DEFAULT 0,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attachments`
--

INSERT INTO `attachments` (`id`, `ticket_id`, `filename`, `original_name`, `file_type`, `file_size`, `uploaded_by`, `created_at`) VALUES
(1, 1, 'uploads/2026/01/695f150943825.jpg', 'S__11378723_0.jpg', 'image/jpeg', 278365, NULL, '2026-01-08 09:23:05'),
(2, 3, 'uploads/2026/01/695f6cd7f0d59.jpg', '374228.jpg', 'image/jpeg', 185879, NULL, '2026-01-08 15:37:43'),
(3, 5, 'uploads/2026/01/696079aba904c.png', '4.png', 'image/png', 987166, NULL, '2026-01-09 10:44:43'),
(4, 6, 'uploads/2026/01/6964596bbf16a.jpg', '6.jpg', 'image/jpeg', 129501, NULL, '2026-01-12 09:16:11'),
(5, 11, 'uploads/2026/01/6965b327a3667.MOV', 'IMG_9295.MOV', 'video/quicktime', 1948981, 2, '2026-01-13 09:51:19');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT 'fa-desktop',
  `color` varchar(7) DEFAULT '#6366f1',
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `sort_order` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `icon`, `color`, `description`, `status`, `sort_order`, `created_at`) VALUES
(1, 'คอมพิวเตอร์', 'fa-desktop', '#3b82f6', NULL, 'active', 1, '2026-01-08 09:06:58'),
(2, 'โน๊ตบุ๊ค', 'fa-laptop', '#8b5cf6', NULL, 'active', 2, '2026-01-08 09:06:58'),
(3, 'เครื่องพิมพ์', 'fa-print', '#10b981', NULL, 'active', 3, '2026-01-08 09:06:58'),
(4, 'เครือข่าย/Internet', 'fa-wifi', '#f59e0b', NULL, 'active', 4, '2026-01-08 09:06:58'),
(5, 'โปรแกรม/Software', 'fa-code', '#ef4444', NULL, 'active', 5, '2026-01-08 09:06:58'),
(6, 'อีเมล', 'fa-envelope', '#ec4899', NULL, 'active', 6, '2026-01-08 09:06:58'),
(7, 'อุปกรณ์ต่อพ่วง', 'fa-keyboard', '#6366f1', NULL, 'active', 7, '2026-01-08 09:06:58'),
(8, 'อื่นๆ', 'fa-ellipsis-h', '#6b7280', NULL, 'active', 8, '2026-01-08 09:06:58');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `sort_order` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `code`, `description`, `status`, `sort_order`, `created_at`) VALUES
(1, 'ฝ่ายบริหารงานทั่วไป', 'PRAPA', NULL, 'active', 1, '2026-01-08 09:06:57'),
(2, 'ฝ่ายผลิต', 'HEALTH', NULL, 'active', 2, '2026-01-08 09:06:57'),
(3, 'ฝ่ายการเงิน', 'TECH', NULL, 'active', 3, '2026-01-08 09:06:57');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `description`, `updated_at`) VALUES
(1, 'site_name', 'ระบบแจ้งซ่อมไอที กองการประปา', 'ชื่อระบบ', '2026-01-08 09:06:58'),
(2, 'telegram_bot_token', '8339721727:AAEmW254cv1kjpSf3TBYlrIy4q-lClphSFQ', 'Telegram Bot Token', '2026-01-12 15:37:16'),
(3, 'telegram_chat_id', '8475469377', 'Telegram Group Chat ID', '2026-01-12 16:19:16'),
(4, 'telegram_enabled', '1', 'เปิด/ปิดการแจ้งเตือน Telegram', '2026-01-12 15:43:44'),
(5, 'ticket_prefix', 'PK', 'ตัวนำหน้าหมายเลข Ticket', '2026-01-12 16:28:31'),
(6, 'items_per_page', '25', 'จำนวนรายการต่อหน้า', '2026-01-08 09:06:58');

-- --------------------------------------------------------

--
-- Table structure for table `sub_departments`
--

CREATE TABLE `sub_departments` (
  `id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sub_departments`
--

INSERT INTO `sub_departments` (`id`, `department_id`, `name`, `status`, `created_at`) VALUES
(1, 1, 'งานธุรการ', 'active', '2026-01-08 14:08:04'),
(3, 1, 'งานระบบคอมพิวเตอร์', 'active', '2026-01-08 14:13:29'),
(4, 2, 'งานผลิต', 'active', '2026-01-08 14:14:53'),
(5, 2, 'งานจำหน่ายและบริการ', 'active', '2026-01-08 14:15:11'),
(6, 2, 'งานมาตรวัดน้ำ', 'active', '2026-01-08 14:15:23'),
(7, 3, 'งานการเงินและบัญชี', 'active', '2026-01-08 14:15:48'),
(8, 3, 'งานจัดเก็บรายได้', 'active', '2026-01-08 14:16:02'),
(9, 3, 'งานพัสดุ', 'active', '2026-01-08 14:16:13');

-- --------------------------------------------------------

--
-- Table structure for table `tickets`
--

CREATE TABLE `tickets` (
  `id` int(11) NOT NULL,
  `ticket_number` varchar(20) NOT NULL,
  `department_id` int(11) NOT NULL,
  `sub_department_id` int(11) DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `requester_name` varchar(100) NOT NULL,
  `requester_phone` varchar(20) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `status` enum('open','accepted','in_progress','waiting','resolved','closed','cancelled') DEFAULT 'open',
  `theme_color` varchar(7) DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `resolution` text DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `rating` int(11) DEFAULT NULL,
  `evaluation_comment` text DEFAULT NULL,
  `evaluated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tickets`
--

INSERT INTO `tickets` (`id`, `ticket_number`, `department_id`, `sub_department_id`, `category_id`, `requester_name`, `requester_phone`, `title`, `description`, `priority`, `status`, `theme_color`, `assigned_to`, `resolution`, `resolved_at`, `closed_at`, `created_at`, `updated_at`, `rating`, `evaluation_comment`, `evaluated_at`) VALUES
(1, 'TK2601080001', 1, NULL, 1, 'test1', '084462333', 'เปิดไม่ติด', 'เปิดไม่ติด', 'urgent', 'in_progress', NULL, 2, 'รอสั่งอะไหล่', NULL, NULL, '2026-01-08 09:23:05', '2026-01-08 13:54:17', NULL, NULL, NULL),
(2, 'TK2601080002', 1, NULL, 3, 'บัณฑิต', '', 'พิมพ์ไม่ได้', 'พิมพ์ไม่ออก', 'high', 'open', NULL, NULL, NULL, NULL, NULL, '2026-01-08 10:25:02', '2026-01-08 10:25:02', NULL, NULL, NULL),
(3, 'TK2601080003', 2, 5, 1, 'test3', '', 'เปิดไม่ติด', '', 'medium', 'open', NULL, NULL, NULL, NULL, NULL, '2026-01-08 15:37:43', '2026-01-08 15:37:43', NULL, NULL, NULL),
(4, 'TK2601080004', 1, 1, 4, 'พี่แคทงานธุรการ', '', 'อินเตอร์เน็ตใช้ไม่ได้', '', 'urgent', 'closed', NULL, 2, 'รีสตาร์ทเครื่องใหม่', '2026-01-09 09:31:37', '2026-01-09 09:53:01', '2026-01-08 15:52:22', '2026-01-09 09:53:01', 1, '', '2026-01-09 09:53:01'),
(5, 'TK2601090001', 3, 9, 4, 'test5', '', 'internet ใช้งานไม่ได้', 'internet ใช้งานไม่ได้', 'high', 'accepted', NULL, 2, '', NULL, NULL, '2026-01-09 10:44:43', '2026-01-09 10:48:50', NULL, NULL, NULL),
(6, 'TK2601120001', 1, 3, 3, 'บัณฑิต', '', 'ปริ้นไม่ได้', 'ปริ้นไม่ได้', 'high', 'accepted', NULL, NULL, '', NULL, NULL, '2026-01-12 09:16:11', '2026-01-12 09:34:00', NULL, NULL, NULL),
(7, 'TK2601120002', 1, 1, 4, 'ผู้ดูแลระบบ', '', 'internet ใช้ไม่ได้', 'เน็ตใช้ไม่ได้', 'medium', 'open', NULL, NULL, NULL, NULL, NULL, '2026-01-12 15:44:35', '2026-01-12 15:44:35', NULL, NULL, NULL),
(8, 'TK2601120003', 3, 8, 3, 'test5', '', 'พิมพ์ไม่ได้', 'พิมพ์ไม่ได้', 'urgent', 'closed', NULL, 2, 'กำลังหาสาเหตุ', '2026-01-12 16:23:10', '2026-01-12 16:23:30', '2026-01-12 16:20:09', '2026-01-12 16:23:30', 5, '', '2026-01-12 16:23:30'),
(9, 'TK2601120004', 2, 6, 3, 'ผู้ดูแลระบบ', '', 'เครื่องพิมพ์ใช้งานไม่ได้', 'ใช้งานไม่ได้', 'high', 'open', NULL, NULL, NULL, NULL, NULL, '2026-01-12 16:25:26', '2026-01-12 16:25:26', NULL, NULL, NULL),
(10, 'PK2601120001', 1, 1, 7, 'พี่แคทงานธุรการ', '', 'แจ้งซ่อม', '', 'urgent', 'closed', NULL, NULL, '', '2026-01-13 09:38:18', '2026-01-13 09:53:52', '2026-01-12 16:30:37', '2026-01-13 09:53:52', 5, '', '2026-01-13 09:53:52'),
(11, 'PK2601130001', 3, 8, 7, 'บัณฑิต ปานแก้ว', '', 'test', 'test', 'urgent', 'open', NULL, NULL, NULL, NULL, NULL, '2026-01-13 09:51:19', '2026-01-13 09:51:19', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `ticket_updates`
--

CREATE TABLE `ticket_updates` (
  `id` int(11) NOT NULL,
  `ticket_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `old_value` varchar(100) DEFAULT NULL,
  `new_value` varchar(100) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `is_public` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ticket_updates`
--

INSERT INTO `ticket_updates` (`id`, `ticket_id`, `user_id`, `action`, `old_value`, `new_value`, `comment`, `is_public`, `created_at`) VALUES
(1, 1, NULL, 'created', NULL, 'open', 'สร้างรายการแจ้งซ่อมใหม่', 1, '2026-01-08 09:23:05'),
(2, 1, 1, 'status_change', 'open', 'in_progress', 'ทดสอบความคิดเห็น', 1, '2026-01-08 09:24:10'),
(3, 1, 1, 'status_change', 'in_progress', 'in_progress', 'ทดสอบความคิดเห็น', 1, '2026-01-08 09:55:36'),
(4, 2, NULL, 'created', NULL, 'open', 'สร้างรายการแจ้งซ่อมใหม่', 1, '2026-01-08 10:25:02'),
(5, 1, 1, 'assignment', NULL, 'บัณฑิต ปานแก้ว', '', 1, '2026-01-08 13:54:17'),
(6, 3, NULL, 'created', NULL, 'open', 'สร้างรายการแจ้งซ่อมใหม่', 1, '2026-01-08 15:37:43'),
(7, 4, NULL, 'created', NULL, 'open', 'สร้างรายการแจ้งซ่อมใหม่', 1, '2026-01-08 15:52:22'),
(8, 4, 1, 'assignment', NULL, 'บัณฑิต ปานแก้ว', '', 1, '2026-01-08 15:53:01'),
(9, 4, 1, 'status_change', 'open', 'resolved', '', 1, '2026-01-08 15:53:35'),
(10, 4, 1, 'status_change', 'resolved', 'closed', '', 1, '2026-01-09 09:31:37'),
(11, 5, NULL, 'created', NULL, 'open', 'สร้างรายการแจ้งซ่อมใหม่', 1, '2026-01-09 10:44:43'),
(12, 5, 1, 'status_change', 'open', 'accepted', '', 1, '2026-01-09 10:48:35'),
(13, 5, 1, 'assignment', NULL, 'บัณฑิต ปานแก้ว', '', 1, '2026-01-09 10:48:50'),
(14, 6, NULL, 'created', NULL, 'open', 'สร้างรายการแจ้งซ่อมใหม่', 1, '2026-01-12 09:16:11'),
(15, 6, 2, 'status_change', 'open', 'accepted', '', 1, '2026-01-12 09:34:00'),
(16, 7, 1, 'created', NULL, 'open', 'สร้างโดย Admin', 1, '2026-01-12 15:44:35'),
(17, 8, NULL, 'created', NULL, 'open', 'สร้างรายการแจ้งซ่อมใหม่', 1, '2026-01-12 16:20:09'),
(18, 8, 1, 'status_change', 'open', 'accepted', '', 1, '2026-01-12 16:20:35'),
(19, 8, 1, 'assignment', NULL, 'บัณฑิต ปานแก้ว', '', 1, '2026-01-12 16:20:47'),
(20, 8, 1, 'status_change', 'accepted', 'in_progress', 'ตรวจสอบอินเตอร์เน็ต', 1, '2026-01-12 16:21:28'),
(21, 8, 1, 'status_change', 'in_progress', 'resolved', '', 1, '2026-01-12 16:23:10'),
(22, 8, NULL, 'status_change', 'resolved', 'closed', 'ผู้ใช้งานประเมินความพึงพอใจ: ', 1, '2026-01-12 16:23:30'),
(23, 9, 1, 'created', NULL, 'open', 'สร้างโดย Admin', 1, '2026-01-12 16:25:26'),
(24, 10, NULL, 'created', NULL, 'open', 'สร้างรายการแจ้งซ่อมใหม่', 1, '2026-01-12 16:30:37'),
(25, 10, 1, 'status_change', 'open', 'in_progress', '', 1, '2026-01-13 09:30:24'),
(26, 10, 2, 'status_change', 'in_progress', 'resolved', '', 1, '2026-01-13 09:38:18'),
(27, 11, 2, 'created', NULL, 'open', 'สร้างโดย Admin', 1, '2026-01-13 09:51:19'),
(28, 10, NULL, 'status_change', 'resolved', 'closed', 'ผู้ใช้งานประเมินความพึงพอใจ: ', 1, '2026-01-13 09:53:52');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `position` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','staff') DEFAULT 'staff',
  `status` enum('active','inactive') DEFAULT 'active',
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `fullname`, `position`, `email`, `phone`, `role`, `status`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$1CxtHv4uZuHkuUF4HmmJ1eInk7B2S/Am.ALGVVU4YFHyLIfCjbIJO', 'ผู้ดูแลระบบ', NULL, 'admin@phuketcity.go.th', NULL, 'admin', 'active', '2026-02-09 11:17:32', '2026-01-08 09:06:57', '2026-02-09 11:17:32'),
(2, 'staff1', '$2y$10$Rh/ubNqjNbIIyVOBHeh.C.vq8yicO7t13fAl2ILO6pncoKCBxqOXi', 'บัณฑิต ปานแก้ว', 'ผู้ช่วยนักวิชาการคอมพิวเตอร์', '', '', 'staff', 'active', '2026-01-13 09:35:38', '2026-01-08 13:14:48', '2026-01-13 09:35:38');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_ticket_stats`
-- (See below for the actual view)
--
CREATE TABLE `v_ticket_stats` (
`total` bigint(21)
,`open_count` decimal(22,0)
,`accepted_count` decimal(22,0)
,`in_progress_count` decimal(22,0)
,`resolved_count` decimal(22,0)
,`closed_count` decimal(22,0)
,`cancelled_count` decimal(22,0)
);

-- --------------------------------------------------------

--
-- Structure for view `v_ticket_stats`
--
DROP TABLE IF EXISTS `v_ticket_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_ticket_stats`  AS SELECT count(0) AS `total`, sum(case when `t`.`status` = 'open' then 1 else 0 end) AS `open_count`, sum(case when `t`.`status` = 'accepted' then 1 else 0 end) AS `accepted_count`, sum(case when `t`.`status` = 'in_progress' then 1 else 0 end) AS `in_progress_count`, sum(case when `t`.`status` = 'resolved' then 1 else 0 end) AS `resolved_count`, sum(case when `t`.`status` = 'closed' then 1 else 0 end) AS `closed_count`, sum(case when `t`.`status` = 'cancelled' then 1 else 0 end) AS `cancelled_count` FROM `tickets` AS `t` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attachments`
--
ALTER TABLE `attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ticket_id` (`ticket_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `sub_departments`
--
ALTER TABLE `sub_departments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ticket_number` (`ticket_number`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `assigned_to` (`assigned_to`),
  ADD KEY `status` (`status`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `fk_tickets_sub_dept` (`sub_department_id`);

--
-- Indexes for table `ticket_updates`
--
ALTER TABLE `ticket_updates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ticket_id` (`ticket_id`),
  ADD KEY `user_id` (`user_id`);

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
-- AUTO_INCREMENT for table `attachments`
--
ALTER TABLE `attachments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `sub_departments`
--
ALTER TABLE `sub_departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `ticket_updates`
--
ALTER TABLE `ticket_updates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attachments`
--
ALTER TABLE `attachments`
  ADD CONSTRAINT `fk_attachments_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sub_departments`
--
ALTER TABLE `sub_departments`
  ADD CONSTRAINT `fk_sub_dept_main` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `fk_tickets_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_tickets_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  ADD CONSTRAINT `fk_tickets_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `fk_tickets_sub_dept` FOREIGN KEY (`sub_department_id`) REFERENCES `sub_departments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ticket_updates`
--
ALTER TABLE `ticket_updates`
  ADD CONSTRAINT `fk_updates_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_updates_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
