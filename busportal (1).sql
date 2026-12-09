-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 31, 2026 at 10:53 PM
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
-- Database: `bus_portal`
--

-- --------------------------------------------------------

--
-- Table structure for table `advertisements`
--

CREATE TABLE `advertisements` (
  `advert_id` int(11) NOT NULL,
  `company` varchar(120) NOT NULL,
  `image` varchar(255) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `emergency_contacts`
--

CREATE TABLE `emergency_contacts` (
  `contact_id` int(11) NOT NULL,
  `institution` varchar(120) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `emergency_contacts`
--

INSERT INTO `emergency_contacts` (`contact_id`, `institution`, `phone`, `sort_order`) VALUES
(1, 'Police emergency', '191', 1),
(2, 'Ambulance service', '193', 2),
(3, 'Fire service', '192', 3),
(4, 'Bus operator helpline', '0302 000 000', 4);

-- --------------------------------------------------------

--
-- Table structure for table `faqs`
--

CREATE TABLE `faqs` (
  `faq_id` int(11) NOT NULL,
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faqs`
--

INSERT INTO `faqs` (`faq_id`, `question`, `answer`, `sort_order`) VALUES
(1, 'Do I need internet or mobile data to use this?', 'No. Everything on this portal is stored on the bus itself and streams over the bus Wi-Fi. It costs you no data and works even where there is no network signal.', 1),
(2, 'Why does my browser say there is no internet?', 'That is normal. The bus Wi-Fi is a local network, not an internet connection. This portal will keep working; other apps that need the internet will not.', 2),
(3, 'Will the video stop if many people watch at once?', 'The on-board server is built to serve many passengers at the same time. If playback stutters, pause for a few seconds and continue.', 3),
(4, 'Can I download the movies to my phone?', 'Content plays directly from the bus and is not available for download. It will be here for you on your next trip.', 4);

-- --------------------------------------------------------

--
-- Table structure for table `music`
--

CREATE TABLE `music` (
  `music_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `artist` varchar(100) NOT NULL DEFAULT 'Unknown artist',
  `album_name` varchar(150) DEFAULT NULL,
  `track_number` int(11) DEFAULT NULL,
  `filename` varchar(255) NOT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `size_bytes` bigint(20) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `music`
--

INSERT INTO `music` (`music_id`, `title`, `artist`, `album_name`, `track_number`, `filename`, `cover_image`, `size_bytes`, `created_at`) VALUES
(1, 'Hollow', 'Alan-Walker', NULL, NULL, '20260721_030432_Alan-Walker-K-391-Emelie-Hollow-Lily-via-Naijafinix_com_.mp3', NULL, 1630994, '2026-07-21 01:04:32'),
(2, 'Dull', 'Asake', NULL, NULL, '20260723_141731_Asake_-_Dull.mp3', '20260723_141732_Asake_Dull_Cover.jpg', 1691987, '2026-07-23 12:17:32'),
(3, 'Asake - Dull', 'Asake', NULL, NULL, 'f900008aa1decd65.mp3', NULL, 1691987, '2026-07-23 14:02:45'),
(4, 'Asake - Lonely At The Top', 'Asake', NULL, NULL, '46cd7deec04330d4.mp3', NULL, 3871432, '2026-07-23 14:02:45'),
(5, 'Asake - Ototo', 'Asake', NULL, NULL, '3930d124022421ef.mp3', NULL, 2594357, '2026-07-23 14:02:46'),
(7, 'David Guetta - This Ones For You CeeNaija com', 'Dave', NULL, NULL, '3907e302ae0d90af.mp3', '20260723_190428_Sprinter.jpg', 3395484, '2026-07-23 17:04:28'),
(8, 'Asake-Nzaza-(TrendyBeatz com)', 'Asake', 'Asake Focus', 1, '20260723_235213_Asake-Nzaza-_TrendyBeatz_com_.mp3', '20260723_235213_Asake_Dull_Cover.jpg', 10237177, '2026-07-23 21:52:13'),
(9, 'Asake-Organise-(TrendyBeatz com)', 'Asake', 'Asake Focus', 2, '20260723_235214_Asake-Organise-_TrendyBeatz_com_.mp3', '20260723_235213_Asake_Dull_Cover.jpg', 7782717, '2026-07-23 21:52:14'),
(10, 'Asake-Peace-Be-Unto-You-PBUY', 'Asake', 'Asake Focus', 3, '20260723_235214_Asake-Peace-Be-Unto-You-PBUY.mp3', '20260723_235213_Asake_Dull_Cover.jpg', 2564199, '2026-07-23 21:52:14'),
(11, 'Asake-Terminator-(TrendyBeatz com) (1)', 'Asake', 'Asake Focus', 4, '20260723_235214_Asake-Terminator-_TrendyBeatz_com___1_.mp3', '20260723_235213_Asake_Dull_Cover.jpg', 5941596, '2026-07-23 21:52:14'),
(12, 'Asake-Terminator-(TrendyBeatz com)', 'Asake', 'Asake Focus', 5, '20260723_235214_Asake-Terminator-_TrendyBeatz_com_.mp3', '20260723_235213_Asake_Dull_Cover.jpg', 5941596, '2026-07-23 21:52:14'),
(13, 'Asake - Terminator', 'Asake', 'Asake Focus', 6, '20260723_235214_Asake_-_Terminator.mp3', '20260723_235213_Asake_Dull_Cover.jpg', 3757035, '2026-07-23 21:52:14'),
(14, 'Aurora - Runaway CeeNaija com', 'Asake', 'Asake Focus', 7, '20260723_235214_Aurora_-_Runaway_CeeNaija_com_.mp3', '20260723_235213_Asake_Dull_Cover.jpg', 4057088, '2026-07-23 21:52:14');

-- --------------------------------------------------------

--
-- Table structure for table `news`
--

CREATE TABLE `news` (
  `news_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `news_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `news`
--

INSERT INTO `news` (`news_id`, `title`, `description`, `news_date`, `created_at`) VALUES
(1, 'Welcome aboard', 'Thank you for travelling with us today. This portal gives you free movies, music, news and travel information for the whole journey, with no mobile data needed. Tap Movies or Music to begin, or check Info for your route and safety guidance. We wish you a comfortable trip.', '2026-07-21', '2026-07-21 00:05:11'),
(2, 'How to use the bus portal', 'Connect to the bus Wi-Fi network, open your browser, and visit the portal address shown on the sticker by your seat. Choose what you want to watch or listen to, and it streams straight from the bus. If you lose the page, simply type the address again. The portal is free for all passengers.', '2026-07-21', '2026-07-21 00:05:11');

-- --------------------------------------------------------

--
-- Table structure for table `route_stops`
--

CREATE TABLE `route_stops` (
  `stop_id` int(11) NOT NULL,
  `stop_name` varchar(120) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `layover_time` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `route_stops`
--

INSERT INTO `route_stops` (`stop_id`, `stop_name`, `sort_order`, `layover_time`) VALUES
(1, 'Accra (Tudu Terminal)', 1, 0),
(2, 'Nsawam', 2, 0),
(3, 'Nkawkaw', 3, 0),
(4, 'Konongo', 4, 0),
(5, 'Kumasi (Adum Terminal)', 5, 0);

-- --------------------------------------------------------

--
-- Table structure for table `safety_tips`
--

CREATE TABLE `safety_tips` (
  `tip_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `body` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `safety_tips`
--

INSERT INTO `safety_tips` (`tip_id`, `title`, `body`, `sort_order`) VALUES
(1, 'Keep your seatbelt fastened', 'Wear your seatbelt whenever the bus is moving. It is the single most effective protection in the event of sudden braking or an accident.', 1),
(2, 'Keep the aisle clear', 'Store bags in the overhead rack or under the seat in front of you. Bags in the aisle block the exits for everyone in an emergency.', 2),
(3, 'Know your exits', 'Take a moment to note the emergency exits nearest to your seat. Exit locations are marked in red above the windows.', 3);

-- --------------------------------------------------------

--
-- Table structure for table `search_analytics`
--

CREATE TABLE `search_analytics` (
  `id` int(11) NOT NULL,
  `query` varchar(200) NOT NULL,
  `search_type` varchar(20) NOT NULL DEFAULT 'all',
  `count` int(11) NOT NULL DEFAULT 1,
  `has_results` tinyint(1) NOT NULL DEFAULT 0,
  `first_searched` datetime NOT NULL DEFAULT current_timestamp(),
  `last_searched` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `search_analytics`
--

INSERT INTO `search_analytics` (`id`, `query`, `search_type`, `count`, `has_results`, `first_searched`, `last_searched`) VALUES
(1, 'jko', 'music', 1, 0, '2026-08-27 22:51:43', '2026-08-27 22:51:43'),
(2, 'as', 'music', 2, 1, '2026-08-27 22:51:46', '2026-08-27 22:51:50'),
(3, 'asake', 'music', 1, 1, '2026-08-27 22:51:49', '2026-08-27 22:51:49'),
(5, 'snow', 'movies', 1, 1, '2026-08-27 22:52:11', '2026-08-27 22:52:11'),
(6, 'ra', 'movies', 1, 1, '2026-08-27 22:52:14', '2026-08-27 22:52:14'),
(7, 'joh', 'music', 2, 0, '2026-08-27 23:02:15', '2026-08-27 23:02:17'),
(9, 'Ava', 'movies', 1, 0, '2026-08-30 01:12:57', '2026-08-30 01:12:57'),
(10, 'Avatar', 'movies', 2, 0, '2026-08-30 01:12:58', '2026-08-30 01:12:59'),
(12, 'Avatar the', 'movies', 1, 0, '2026-08-30 01:13:00', '2026-08-30 01:13:00'),
(13, 'Avatar the last a', 'movies', 1, 0, '2026-08-30 01:13:01', '2026-08-30 01:13:01'),
(14, 'Avatar the last air', 'movies', 1, 0, '2026-08-30 01:13:02', '2026-08-30 01:13:02'),
(15, 'Avatar the last air be', 'movies', 1, 0, '2026-08-30 01:13:02', '2026-08-30 01:13:02'),
(16, 'Avatar the last air bender', 'movies', 1, 0, '2026-08-30 01:13:04', '2026-08-30 01:13:04');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `setting_key` varchar(60) NOT NULL,
  `setting_value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('bus_name', 'STC Intercity Coach 07'),
('bus_status', 'at_stop'),
('current_stop_id', '1'),
('route_label', 'Accra to Kumasi'),
('wifi_name', 'Bus_Free_WiFi');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$10$DcF5zOD4BrK5dnNgs6eN9OgTA5a4HTkFUrYf8ouN5Y9gnt4RhZYae', 'admin', '2026-07-21 00:05:07');

-- --------------------------------------------------------

--
-- Table structure for table `videos`
--

CREATE TABLE `videos` (
  `video_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `category` varchar(50) NOT NULL DEFAULT 'Movies',
  `series_name` varchar(150) DEFAULT NULL,
  `season_number` int(11) DEFAULT NULL,
  `episode_number` int(11) DEFAULT NULL,
  `filename` varchar(255) NOT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `duration` varchar(20) DEFAULT NULL,
  `size_bytes` bigint(20) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `videos`
--

INSERT INTO `videos` (`video_id`, `title`, `category`, `series_name`, `season_number`, `episode_number`, `filename`, `cover_image`, `duration`, `size_bytes`, `created_at`) VALUES
(10, 'Nice Girls', 'Movies', NULL, NULL, NULL, '62631b6e5eca2964.mp4', '20260723_185034_Nice_Girls.jpg', NULL, 1179022106, '2026-07-23 16:50:34'),
(11, 'American Tail', 'Kids', NULL, NULL, NULL, '20260723_191323_AmericanTail.mp4', '20260723_191323_American_Tail_Cover.jpg', NULL, 801707715, '2026-07-23 17:13:23'),
(12, 'Gunner 2024', 'Movies', NULL, NULL, NULL, '20260723_191932_G_U_N_N_E_R__2024___480P___Owenbizarremedia_Telegram_.mp4', '20260723_191932_Gunner.png', NULL, 690621445, '2026-07-23 17:19:32'),
(13, 'Not Another Teen Movie', 'Movies', NULL, NULL, NULL, '20260723_192537_Not_Another_Teen_Movie__2001_.mp4', '20260723_192537_Not_Another_Teen_Movie.jpg', NULL, 627772359, '2026-07-23 17:25:37'),
(14, 'Rabel Moon', 'Movies', NULL, NULL, NULL, '20260723_194102_Rebel_Moon_Part_Two_The_Scargiver_2024_480p_OwenBizarreMedia.mp4', '20260723_194102_Rabel_Moon.jpg', NULL, 494877485, '2026-07-23 17:41:02'),
(15, 'Snow Valley', 'Movies', NULL, NULL, NULL, '20260723_195352_Snow_Valley__2024___720p___OwenBizarreMedia_Telegram_.mp4', '20260723_195352_snow_valley.jpg', NULL, 547761797, '2026-07-23 17:53:52'),
(16, 'Shameless 2012', 'Movies', NULL, NULL, NULL, '20260723_215749_Shameless__2012_.mp4', NULL, NULL, 235654275, '2026-07-23 19:57:49');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `advertisements`
--
ALTER TABLE `advertisements`
  ADD PRIMARY KEY (`advert_id`);

--
-- Indexes for table `emergency_contacts`
--
ALTER TABLE `emergency_contacts`
  ADD PRIMARY KEY (`contact_id`);

--
-- Indexes for table `faqs`
--
ALTER TABLE `faqs`
  ADD PRIMARY KEY (`faq_id`);

--
-- Indexes for table `music`
--
ALTER TABLE `music`
  ADD PRIMARY KEY (`music_id`),
  ADD KEY `idx_music_album` (`album_name`,`track_number`);

--
-- Indexes for table `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`news_id`);

--
-- Indexes for table `route_stops`
--
ALTER TABLE `route_stops`
  ADD PRIMARY KEY (`stop_id`);

--
-- Indexes for table `safety_tips`
--
ALTER TABLE `safety_tips`
  ADD PRIMARY KEY (`tip_id`);

--
-- Indexes for table `search_analytics`
--
ALTER TABLE `search_analytics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_search` (`query`,`search_type`),
  ADD KEY `idx_has_results` (`has_results`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `videos`
--
ALTER TABLE `videos`
  ADD PRIMARY KEY (`video_id`),
  ADD KEY `idx_videos_series` (`series_name`,`season_number`,`episode_number`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `advertisements`
--
ALTER TABLE `advertisements`
  MODIFY `advert_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `emergency_contacts`
--
ALTER TABLE `emergency_contacts`
  MODIFY `contact_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `faqs`
--
ALTER TABLE `faqs`
  MODIFY `faq_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `music`
--
ALTER TABLE `music`
  MODIFY `music_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `news`
--
ALTER TABLE `news`
  MODIFY `news_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `route_stops`
--
ALTER TABLE `route_stops`
  MODIFY `stop_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `safety_tips`
--
ALTER TABLE `safety_tips`
  MODIFY `tip_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `search_analytics`
--
ALTER TABLE `search_analytics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `videos`
--
ALTER TABLE `videos`
  MODIFY `video_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
