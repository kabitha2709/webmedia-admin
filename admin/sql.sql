-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 19, 2026 at 11:27 AM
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
-- Database: `news_admin_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `advertisements`
--

CREATE TABLE `advertisements` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `link` varchar(500) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `advertisements`
--

INSERT INTO `advertisements` (`id`, `title`, `image`, `link`, `status`, `created_at`) VALUES
(1, 'hsmkhxdumay', 'uploads/advertisements/ad_6969c78e806d0.jpg', 'https://likedtamil.lk', 'active', '2026-01-16 05:07:26');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `tab_type` varchar(255) DEFAULT NULL,
  `subcategories` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `status`, `tab_type`, `subcategories`, `created_at`, `updated_at`) VALUES
(1, 'Technology', 'technology', 'active', NULL, NULL, '2026-01-13 05:10:37', '2026-01-13 05:10:37'),
(2, 'Lifestyle', 'lifestyle', 'active', NULL, NULL, '2026-01-13 05:10:37', '2026-01-13 05:10:37'),
(3, 'Gaming', 'gaming', 'active', NULL, NULL, '2026-01-13 05:10:37', '2026-01-13 05:10:37'),
(4, 'Business', 'business', 'active', NULL, NULL, '2026-01-13 05:10:37', '2026-01-13 05:10:37'),
(5, 'Sports', 'sports', 'active', NULL, NULL, '2026-01-13 05:10:37', '2026-01-13 05:10:37'),
(6, 'கீஉறளினுகஅட', 'ஓறமபோகதஅறௌஓ', 'active', 'top header', '[{\"name\":\"snhcjshcsujkxh\",\"slug\":\"snhcjshcsujkxh\"},{\"name\":\"உ்உ்வுஒகிஓஒகிஓகொதறிஓ\",\"slug\":\"\"}]', '2026-01-14 06:38:02', '2026-01-14 08:31:05'),
(7, 'முக்கிய செய்தி', 'முக்கிய செய்தி', 'active', '', NULL, '2026-01-14 10:24:55', '2026-01-14 10:24:55'),
(8, 'uxajhz', 'uxajhz', 'active', '', '[{\"name\":\"dtgccccccccccccchf mjhg jyhgy\",\"slug\":\"dtgccccccccccccchf-mjhg-jyhgy\"}]', '2026-01-19 05:21:45', '2026-01-19 07:55:08');

-- --------------------------------------------------------

--
-- Table structure for table `feedbacks`
--

CREATE TABLE `feedbacks` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `message` text NOT NULL,
  `status` enum('new','read','replied') DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `news`
--

CREATE TABLE `news` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `content` longtext NOT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `video_link` varchar(255) DEFAULT NULL,
  `categories` text DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `author_id` int(11) DEFAULT NULL,
  `status` enum('draft','published','archived') DEFAULT 'draft',
  `is_featured` tinyint(1) DEFAULT 0,
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `featured_image_path` varchar(500) DEFAULT NULL,
  `featured_image_url` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `news`
--

INSERT INTO `news` (`id`, `title`, `slug`, `content`, `featured_image`, `video_link`, `categories`, `category_id`, `author_id`, `status`, `is_featured`, `published_at`, `created_at`, `updated_at`, `featured_image_path`, `featured_image_url`) VALUES
(1, 'iqsjakxi', 'jakjkaA', '<p>zxjakxndusdjhshcschjs</p>', '', '', NULL, NULL, 3, '', 0, '2026-01-13 10:06:32', '2026-01-13 06:28:41', '2026-01-13 09:06:32', NULL, NULL),
(2, 'இஓகறபஇகோஎஅஇமெ', '', '<div style=\"font-family: Latha, sans-serif; font-size: 12px; line-height: 1.6;\">இகறபுஇஉஒஇஒமுஎஒமெஅஇஉமொஎஅஇபெ</div>', '', '', NULL, NULL, 3, '', 0, '2026-01-14 06:51:22', '2026-01-14 05:51:22', '2026-01-14 05:51:22', NULL, NULL),
(3, 'hasxhalzu', 'hasxhalzu', '<div style=\"font-family: Latha, sans-serif; font-size: 12px; line-height: 1.6;\">gcsyhhxcluasyhcfgszy vcv k</div>', '', '', NULL, NULL, 3, '', 0, '2026-01-14 07:20:11', '2026-01-14 06:20:11', '2026-01-14 06:20:11', NULL, NULL),
(4, 'டிஜிட்டல் ஊடகங்களில் தமிழ் செய்திகளின் வளர்ச்சி', 'டிஜிட்டல் ஊடகங்களில் தமிழ் செய்திகளின் வளர்ச்சி', '<div style=\"font-family: Latha, sans-serif; font-size: 12px; line-height: 1.6;\">இன்றைய டிஜிட்டல் காலகட்டத்தில் தமிழ் மொழியில் வெளியாகும் வலை செய்திகள் வாசகர்களிடையே அதிக வரவேற்பைப் பெற்றுள்ளன. ஸ்மார்ட்போன் மற்றும் இணைய வசதி அனைவருக்கும் கிடைப்பதால், உடனடி செய்திகளை தமிழ் எழுத்துருவில் படிக்கும் பழக்கம் அதிகரித்துள்ளது. அரசியல், விளையாட்டு, சினிமா, தொழில்நுட்பம் உள்ளிட்ட பல்வேறு பிரிவுகளில் தமிழ் வலைத்தளங்கள் துல்லியமான தகவல்களை வழங்கி வருகின்றன. இதன் மூலம் தமிழ் மொழி உலகளாவிய அளவில் மேலும் வளர்ச்சி பெற்று வருகிறது.</div>', '', '', NULL, NULL, 3, 'published', 0, '2026-01-14 11:09:26', '2026-01-14 10:09:26', '2026-01-14 10:09:26', NULL, NULL),
(5, 'axisaxskhc', 'axisaxskhc', '<div style=\"font-family: Latha, sans-serif; font-size: 12px; line-height: 1.6;\">axhujzc,nfsgycgsboxcgbauzgxcysgxmc vcf\\stuzfgxfasyizgxb</div>', NULL, '', NULL, NULL, 3, 'published', 0, '2026-01-14 11:48:18', '2026-01-14 10:48:18', '2026-01-19 06:24:09', NULL, NULL),
(6, 'hxjhaxaulxa', 'hxjhaxaulxa', '<div style=\"font-family: Latha, sans-serif; font-size: 12px; line-height: 1.6;\">axgaxmlhamxM,AuyhdxquaGVXDgalxu</div>', '', '', '7', NULL, 3, 'published', 0, '2026-01-14 12:01:13', '2026-01-14 11:01:13', '2026-01-14 11:01:13', NULL, NULL),
(7, 'gtfykfky', 'gtfykfky', '<div style=\"font-family: Latha, sans-serif; font-size: 12px; line-height: 1.6;\">xkjashlxuhasludy</div>', '', '', '5', NULL, 3, 'published', 0, '2026-01-15 06:52:48', '2026-01-15 05:52:48', '2026-01-15 05:52:48', NULL, NULL),
(8, 'kxjasxikjuasiluxjasli', 'kxjasxikjuasiluxjasli', '<div style=\"font-family: Latha, sans-serif; font-size: 12px; line-height: 1.6;\"><ul><li>ajxh\\zikjxu;iz\\ujc.hz\\muyh\\p</li></ul></div>', '', 'https://youtube.com/shorts/TZHL6Wq7QGk?si=qLdvjk9Va-zVounp', '7', NULL, 3, 'published', 0, '2026-01-15 14:04:40', '2026-01-15 13:04:40', '2026-01-15 13:04:40', NULL, NULL),
(9, 'க்கக்கக்கக்கக', 'க்கக்கக்கக்கக', '<div style=\"font-family: Latha, sans-serif; font-size: 12px; line-height: 1.6;\">ghgkhgtulk</div>', '', '', '2', NULL, 3, 'draft', 0, NULL, '2026-01-15 13:24:23', '2026-01-15 13:24:23', NULL, NULL),
(10, 'jiklihkhnujhmnolhn', 'jiklihkhnujhmnolhn', '<div style=\"font-family: Latha, sans-serif; font-size: 12px; line-height: 1.6;\">uojioujmiujjpiukkikjuokjk</div>', 'https://www.shutterstock.com/search/beautiful-hd-pic', '', '5', NULL, 3, 'draft', 0, NULL, '2026-01-19 04:10:12', '2026-01-19 04:10:12', NULL, NULL),
(11, 'hxzhx;u', 'hxzhxu', '<div style=\"font-family: Latha, sans-serif; font-size: 12px; line-height: 1.6;\">zj;kxz,jxup\\syhzxu</div>', NULL, '', '7', NULL, 3, 'draft', 0, NULL, '2026-01-19 05:12:03', '2026-01-19 05:12:03', '', ''),
(12, 'ahxdujmashxu', 'ahxdujmashxu', '<div style=\"font-family: Latha, sans-serif; font-size: 12px; line-height: 1.6;\">azujah\\xujla\\gxubgba\\ugxdblu</div>', NULL, '', '5', NULL, 3, 'draft', 0, NULL, '2026-01-19 05:17:07', '2026-01-19 05:17:07', '', ''),
(13, 'hueiyhdoeud', 'hueiyhdoeud', '<div style=\"font-family: Latha, sans-serif; font-size: 12px; line-height: 1.6;\">abzgkhagzua</div>', '', '', '6', NULL, 3, 'draft', 0, NULL, '2026-01-19 06:04:47', '2026-01-19 06:04:47', NULL, NULL),
(14, 'எஉ,ஓறடிஎஓடுஇஏஎஉறட', 'எஉஓறடிஎஓடுஇஏஎஉறட', '<div style=\"font-family: Latha, sans-serif; font-size: 12px; line-height: 1.6;\">ஈஇஉறபஇதபுஓஎளனஈஉஏஎடாஈஇஉ7டாஈப</div>', 'https://pngtree.com/free-backgrounds-photos/nature/7', '', '4', NULL, 3, 'draft', 0, NULL, '2026-01-19 06:06:57', '2026-01-19 06:06:57', NULL, NULL),
(15, 'sjdslajdlsanldu', 'sjdslajdlsanldu', '<div style=\"font-family: Latha, sans-serif; font-size: 12px; line-height: 1.6;\"><ol><ol><li>hzxnhaz\\dhasdglasduasdadmxa bzvalzxa\\hzu</li></ol></ol></div>', '', '', '1', NULL, 3, 'draft', 0, NULL, '2026-01-19 06:20:37', '2026-01-19 06:20:37', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `news_categories`
--

CREATE TABLE `news_categories` (
  `id` int(11) NOT NULL,
  `news_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `news_categories`
--

INSERT INTO `news_categories` (`id`, `news_id`, `category_id`) VALUES
(1, 1, 4),
(2, 2, 2),
(3, 3, 1),
(4, 4, 1),
(17, 5, 2),
(18, 5, 7),
(7, 6, 7),
(8, 7, 5),
(9, 8, 7),
(10, 9, 2),
(11, 10, 5),
(12, 11, 7),
(13, 12, 5),
(14, 13, 6),
(15, 14, 4),
(16, 15, 1);

-- --------------------------------------------------------

--
-- Table structure for table `position_images`
--

CREATE TABLE `position_images` (
  `id` int(11) NOT NULL,
  `news_id` int(11) NOT NULL,
  `position` enum('top','center','bottom') NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `caption` text DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `position_images`
--

INSERT INTO `position_images` (`id`, `news_id`, `position`, `image_path`, `caption`, `display_order`, `created_at`) VALUES
(1, 7, 'top', 'uploads/images/positions/top/1768456368_top_696880b08efd0.jpg', '', 0, '2026-01-15 05:52:48'),
(2, 8, 'top', 'uploads/images/positions/top/1768482280_top_6968e5e86b60b.jpg', '', 0, '2026-01-15 13:04:40'),
(3, 8, 'center', 'uploads/images/positions/center/1768482280_center_6968e5e86da0a.jpg', '', 0, '2026-01-15 13:04:40'),
(4, 8, 'bottom', 'uploads/images/positions/bottom/1768482280_bottom_6968e5e86e7b4.jpg', '', 0, '2026-01-15 13:04:40');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','editor','author') DEFAULT 'author',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `role`, `status`, `created_at`, `updated_at`) VALUES
(3, 'admin', 'admin@newsadmin.com', '$2y$10$VJJmHo70AGvFhJF1WpzzLuBKSFm1r63/caRL1cnF79TtJAYPAKi6S', 'Admin User', 'admin', 'active', '2026-01-13 05:20:59', '2026-01-13 05:27:16'),
(4, 'editor', 'vithu@gmail.com', '$2y$10$9OpbnwrUK7jxLLGmyuFBVu2V2/QyE2Vjtm2NnUBOO22/d.sFlLqeW', 'editor', 'editor', 'active', '2026-01-16 05:08:56', '2026-01-16 05:37:57');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `advertisements`
--
ALTER TABLE `advertisements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `feedbacks`
--
ALTER TABLE `feedbacks`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `author_id` (`author_id`);

--
-- Indexes for table `news_categories`
--
ALTER TABLE `news_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_news_category` (`news_id`,`category_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `position_images`
--
ALTER TABLE `position_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `news_id` (`news_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `advertisements`
--
ALTER TABLE `advertisements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `feedbacks`
--
ALTER TABLE `feedbacks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `news`
--
ALTER TABLE `news`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `news_categories`
--
ALTER TABLE `news_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `position_images`
--
ALTER TABLE `position_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `news`
--
ALTER TABLE `news`
  ADD CONSTRAINT `news_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `news_ibfk_2` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `news_categories`
--
ALTER TABLE `news_categories`
  ADD CONSTRAINT `news_categories_ibfk_1` FOREIGN KEY (`news_id`) REFERENCES `news` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `news_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `position_images`
--
ALTER TABLE `position_images`
  ADD CONSTRAINT `position_images_ibfk_1` FOREIGN KEY (`news_id`) REFERENCES `news` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
