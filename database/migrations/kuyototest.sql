-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Nov 28, 2026 at 08:09 PM
-- Server version: 8.4.7
-- PHP Version: 8.5.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `kuyototest`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
CREATE TABLE IF NOT EXISTS `admins` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_super` tinyint(1) NOT NULL DEFAULT '0',
  `two_factor_secret` text COLLATE utf8mb4_unicode_ci,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `theme` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'dark',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `last_login_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admins_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admin_logins`
--

DROP TABLE IF EXISTS `admin_logins`;
CREATE TABLE IF NOT EXISTS `admin_logins` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` bigint UNSIGNED DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `success` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `admin_logins_admin_id_foreign` (`admin_id`),
  KEY `admin_logins_created_at_index` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_logins`
--

INSERT INTO `admin_logins` (`id`, `admin_id`, `email`, `ip`, `user_agent`, `success`, `created_at`) VALUES
(1, NULL, 'oyetricky@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 0, '2026-11-28 13:30:55'),
(2, NULL, 'oyetricky@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 0, '2026-11-28 13:32:44');

-- --------------------------------------------------------

--
-- Table structure for table `ads`
--

DROP TABLE IF EXISTS `ads`;
CREATE TABLE IF NOT EXISTS `ads` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `advertiser_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `advertiser_id` bigint UNSIGNED NOT NULL,
  `ad_slot_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_mobile_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `target_url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `targeting` json DEFAULT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `budget` int UNSIGNED NOT NULL DEFAULT '0',
  `spent` int UNSIGNED NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `rejection_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_id` bigint UNSIGNED DEFAULT NULL,
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `impressions` bigint UNSIGNED NOT NULL DEFAULT '0',
  `clicks` bigint UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ads_public_id_unique` (`public_id`),
  KEY `ads_advertiser_type_advertiser_id_index` (`advertiser_type`,`advertiser_id`),
  KEY `ads_payment_id_foreign` (`payment_id`),
  KEY `ads_approved_by_foreign` (`approved_by`),
  KEY `ads_ad_slot_id_status_starts_on_ends_on_index` (`ad_slot_id`,`status`,`starts_on`,`ends_on`),
  KEY `ads_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ad_slots`
--

DROP TABLE IF EXISTS `ad_slots`;
CREATE TABLE IF NOT EXISTS `ad_slots` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `placement` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size_hint` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pricing_model` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fixed_day',
  `price` int UNSIGNED NOT NULL DEFAULT '0',
  `max_active` tinyint UNSIGNED NOT NULL DEFAULT '3',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ad_slots_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ad_slots`
--

INSERT INTO `ad_slots` (`id`, `key`, `name`, `placement`, `size_hint`, `pricing_model`, `price`, `max_active`, `is_active`, `sort`, `created_at`, `updated_at`) VALUES
(1, 'home_banner', 'Homepage banner', 'home_banner', '1200×300', 'fixed_day', 49900, 3, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(2, 'directory_top', 'Directory top', 'directory_top', '1200×200', 'fixed_day', 29900, 2, 1, 1, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(3, 'directory_inline', 'Directory (between cards)', 'directory_inline', 'Card size', 'fixed_day', 19900, 4, 1, 2, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(4, 'profile_sidebar', 'Creator profile', 'profile_sidebar', '600×500', 'fixed_day', 9900, 3, 1, 3, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(5, 'blog_inline', 'Blog article', 'blog_inline', '1200×300', 'fixed_day', 9900, 3, 1, 4, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(6, 'dashboard_card', 'Dashboard card', 'dashboard_card', '600×300', 'fixed_day', 14900, 2, 1, 5, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(7, 'featured_creator', 'Featured creator boost', 'featured_creator', 'Creator card', 'fixed_day', 9900, 6, 1, 6, '2026-11-25 07:30:57', '2026-11-25 07:30:57');

-- --------------------------------------------------------

--
-- Table structure for table `ad_stats_daily`
--

DROP TABLE IF EXISTS `ad_stats_daily`;
CREATE TABLE IF NOT EXISTS `ad_stats_daily` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad_id` bigint UNSIGNED NOT NULL,
  `date` date NOT NULL,
  `impressions` int UNSIGNED NOT NULL DEFAULT '0',
  `clicks` int UNSIGNED NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `ad_stats_daily_ad_id_date_unique` (`ad_id`,`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `affiliates`
--

DROP TABLE IF EXISTS `affiliates`;
CREATE TABLE IF NOT EXISTS `affiliates` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `commission_type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'percent',
  `commission_value` decimal(8,2) NOT NULL DEFAULT '0.00',
  `payout_details` text COLLATE utf8mb4_unicode_ci,
  `balance` int UNSIGNED NOT NULL DEFAULT '0',
  `website` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `affiliates_public_id_unique` (`public_id`),
  UNIQUE KEY `affiliates_email_unique` (`email`),
  UNIQUE KEY `affiliates_code_unique` (`code`),
  KEY `affiliates_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `affiliate_clicks`
--

DROP TABLE IF EXISTS `affiliate_clicks`;
CREATE TABLE IF NOT EXISTS `affiliate_clicks` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `affiliate_id` bigint UNSIGNED NOT NULL,
  `ip_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ua_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `landing` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referer` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `affiliate_clicks_affiliate_id_foreign` (`affiliate_id`),
  KEY `affiliate_clicks_ip_hash_index` (`ip_hash`),
  KEY `affiliate_clicks_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `affiliate_conversions`
--

DROP TABLE IF EXISTS `affiliate_conversions`;
CREATE TABLE IF NOT EXISTS `affiliate_conversions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `affiliate_id` bigint UNSIGNED NOT NULL,
  `convertible_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `convertible_id` bigint UNSIGNED NOT NULL,
  `event` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` int UNSIGNED NOT NULL DEFAULT '0',
  `commission` int UNSIGNED NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `affiliate_conversions_affiliate_id_foreign` (`affiliate_id`),
  KEY `affiliate_conversions_convertible_type_convertible_id_index` (`convertible_type`,`convertible_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `agency_clients`
--

DROP TABLE IF EXISTS `agency_clients`;
CREATE TABLE IF NOT EXISTS `agency_clients` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gstin` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `agency_clients_user_id_foreign` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_usage`
--

DROP TABLE IF EXISTS `ai_usage`;
CREATE TABLE IF NOT EXISTS `ai_usage` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_id` bigint UNSIGNED NOT NULL,
  `feature` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokens` int UNSIGNED NOT NULL DEFAULT '0',
  `cached` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ai_usage_actor_type_actor_id_index` (`actor_type`,`actor_id`),
  KEY `ai_usage_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `analytics_events`
--

DROP TABLE IF EXISTS `analytics_events`;
CREATE TABLE IF NOT EXISTS `analytics_events` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actor_id` bigint UNSIGNED DEFAULT NULL,
  `session_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `props` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `analytics_events_name_created_at_index` (`name`,`created_at`),
  KEY `analytics_events_created_at_index` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `analytics_events`
--

INSERT INTO `analytics_events` (`id`, `name`, `actor_type`, `actor_id`, `session_hash`, `props`, `created_at`) VALUES
(1, 'auth.register', 'user', 3, '91d930367b4e73193ed4e265b92a28b85c94ccf1aa37ffa5faf75afcea14da97', '{\"src\": {\"l\": \"/\", \"s\": \"direct\"}, \"city\": \"Lucknow\", \"role\": \"brand\"}', '2026-11-28 13:24:24'),
(2, 'wizard.step', 'user', 3, '91d930367b4e73193ed4e265b92a28b85c94ccf1aa37ffa5faf75afcea14da97', '{\"step\": 1, \"creator\": \"ananya.styles\"}', '2026-11-28 13:26:29'),
(3, 'wizard.step', 'user', 3, '91d930367b4e73193ed4e265b92a28b85c94ccf1aa37ffa5faf75afcea14da97', '{\"step\": 2, \"creator\": \"ananya.styles\"}', '2026-11-28 13:26:58'),
(4, 'wizard.step', 'user', 3, '91d930367b4e73193ed4e265b92a28b85c94ccf1aa37ffa5faf75afcea14da97', '{\"step\": 1, \"creator\": \"ananya.styles\"}', '2026-11-28 13:27:00'),
(5, 'wizard.step', 'user', 3, '91d930367b4e73193ed4e265b92a28b85c94ccf1aa37ffa5faf75afcea14da97', '{\"step\": 2, \"creator\": \"ananya.styles\"}', '2026-11-28 13:27:12'),
(6, 'wizard.step', 'user', 3, '91d930367b4e73193ed4e265b92a28b85c94ccf1aa37ffa5faf75afcea14da97', '{\"step\": 3, \"creator\": \"ananya.styles\"}', '2026-11-28 13:27:45'),
(7, 'booking.request', 'user', 3, '91d930367b4e73193ed4e265b92a28b85c94ccf1aa37ffa5faf75afcea14da97', '{\"src\": {\"l\": \"/\", \"s\": \"direct\"}, \"booking\": 1}', '2026-11-28 13:29:32'),
(8, 'auth.login', 'user', 3, '9a837d1511423811c2a20ff366ead4356377ca5e8d4b8b70b503499ab59a7f6a', '[]', '2026-11-28 13:35:10');

-- --------------------------------------------------------

--
-- Table structure for table `api_keys`
--

DROP TABLE IF EXISTS `api_keys`;
CREATE TABLE IF NOT EXISTS `api_keys` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `key_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_four` varchar(4) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` json DEFAULT NULL,
  `rate_limit` smallint UNSIGNED NOT NULL DEFAULT '60',
  `last_used_at` timestamp NULL DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_keys_key_hash_unique` (`key_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `api_tokens`
--

DROP TABLE IF EXISTS `api_tokens`;
CREATE TABLE IF NOT EXISTS `api_tokens` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint UNSIGNED NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'app',
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `api_tokens_token_unique` (`token`),
  KEY `api_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `appeals`
--

DROP TABLE IF EXISTS `appeals`;
CREATE TABLE IF NOT EXISTS `appeals` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `strike_id` bigint UNSIGNED NOT NULL,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_admin` tinyint(1) NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `admin_note` text COLLATE utf8mb4_unicode_ci,
  `decided_by` bigint UNSIGNED DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `appeals_strike_id_foreign` (`strike_id`),
  KEY `appeals_influencer_id_foreign` (`influencer_id`),
  KEY `appeals_decided_by_foreign` (`decided_by`),
  KEY `appeals_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audience_insights`
--

DROP TABLE IF EXISTS `audience_insights`;
CREATE TABLE IF NOT EXISTS `audience_insights` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `top_cities` json DEFAULT NULL,
  `age_split` json DEFAULT NULL,
  `gender_split` json DEFAULT NULL,
  `proof_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audience_insights_influencer_id_foreign` (`influencer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actor_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_type` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint UNSIGNED DEFAULT NULL,
  `before` json DEFAULT NULL,
  `after` json DEFAULT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `audit_logs_actor_type_actor_id_index` (`actor_type`,`actor_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `authors`
--

DROP TABLE IF EXISTS `authors`;
CREATE TABLE IF NOT EXISTS `authors` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bio` text COLLATE utf8mb4_unicode_ci,
  `avatar_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admin_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `authors_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `availability_blocks`
--

DROP TABLE IF EXISTS `availability_blocks`;
CREATE TABLE IF NOT EXISTS `availability_blocks` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `availability_blocks_influencer_id_foreign` (`influencer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blacklist`
--

DROP TABLE IF EXISTS `blacklist`;
CREATE TABLE IF NOT EXISTS `blacklist` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blacklist_type_value_unique` (`type`,`value`),
  KEY `blacklist_created_by_foreign` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blog_categories`
--

DROP TABLE IF EXISTS `blog_categories`;
CREATE TABLE IF NOT EXISTS `blog_categories` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` json NOT NULL,
  `sort` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blog_categories_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blog_posts`
--

DROP TABLE IF EXISTS `blog_posts`;
CREATE TABLE IF NOT EXISTS `blog_posts` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` json NOT NULL,
  `excerpt` json DEFAULT NULL,
  `body` json NOT NULL,
  `cover_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `author_id` bigint UNSIGNED DEFAULT NULL,
  `blog_category_id` bigint UNSIGNED DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `published_at` timestamp NULL DEFAULT NULL,
  `reading_minutes` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `is_sponsored` tinyint(1) NOT NULL DEFAULT '0',
  `sponsor_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `allow_comments` tinyint(1) NOT NULL DEFAULT '1',
  `views` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blog_posts_slug_unique` (`slug`),
  KEY `blog_posts_author_id_foreign` (`author_id`),
  KEY `blog_posts_blog_category_id_foreign` (`blog_category_id`),
  KEY `blog_posts_status_index` (`status`),
  KEY `blog_posts_published_at_index` (`published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blog_post_tag`
--

DROP TABLE IF EXISTS `blog_post_tag`;
CREATE TABLE IF NOT EXISTS `blog_post_tag` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `blog_post_id` bigint UNSIGNED NOT NULL,
  `blog_tag_id` bigint UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blog_post_tag_blog_post_id_blog_tag_id_unique` (`blog_post_id`,`blog_tag_id`),
  KEY `blog_post_tag_blog_tag_id_foreign` (`blog_tag_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blog_tags`
--

DROP TABLE IF EXISTS `blog_tags`;
CREATE TABLE IF NOT EXISTS `blog_tags` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blog_tags_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `campaign_id` bigint UNSIGNED DEFAULT NULL,
  `rate_card_id` bigint UNSIGNED DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `brief` text COLLATE utf8mb4_unicode_ci,
  `deliverables` json DEFAULT NULL,
  `quoted_rate` int UNSIGNED NOT NULL,
  `counter_rate` int UNSIGNED DEFAULT NULL,
  `state` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'requested',
  `due_date` date DEFAULT NULL,
  `usage_rights_days` smallint UNSIGNED NOT NULL DEFAULT '30',
  `cancellation_policy_snapshot` text COLLATE utf8mb4_unicode_ci,
  `terms_snapshot` text COLLATE utf8mb4_unicode_ci,
  `offline` tinyint(1) NOT NULL DEFAULT '0',
  `expires_at` timestamp NULL DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `auto_approve_at` timestamp NULL DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancel_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `is_barter` tinyint(1) NOT NULL DEFAULT '0',
  `barter_offer` text COLLATE utf8mb4_unicode_ci,
  `barter_value` bigint UNSIGNED NOT NULL DEFAULT '0',
  `repeat_of_id` bigint UNSIGNED DEFAULT NULL,
  `client_id` bigint UNSIGNED DEFAULT NULL,
  `squad_id` bigint UNSIGNED DEFAULT NULL,
  `retainer_id` bigint UNSIGNED DEFAULT NULL,
  `draft_required` tinyint(1) NOT NULL DEFAULT '0',
  `advance_released` bigint UNSIGNED NOT NULL DEFAULT '0',
  `checkin_lat` decimal(10,7) DEFAULT NULL,
  `checkin_lng` decimal(10,7) DEFAULT NULL,
  `checkin_at` timestamp NULL DEFAULT NULL,
  `checkin_distance_m` int UNSIGNED DEFAULT NULL,
  `sign_meta` json DEFAULT NULL,
  `venue_type` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `venue_address` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `venue_lat` decimal(10,7) DEFAULT NULL,
  `venue_lng` decimal(10,7) DEFAULT NULL,
  `venue_accuracy_m` int UNSIGNED DEFAULT NULL,
  `venue_captured_at` timestamp NULL DEFAULT NULL,
  `risk_score` smallint UNSIGNED NOT NULL DEFAULT '0',
  `risk_reasons` json DEFAULT NULL,
  `held_for_review_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bookings_public_id_unique` (`public_id`),
  KEY `bookings_campaign_id_foreign` (`campaign_id`),
  KEY `bookings_rate_card_id_foreign` (`rate_card_id`),
  KEY `bookings_influencer_id_state_index` (`influencer_id`,`state`),
  KEY `bookings_user_id_state_index` (`user_id`,`state`),
  KEY `bookings_state_expires_at_index` (`state`,`expires_at`),
  KEY `bookings_state_auto_approve_at_index` (`state`,`auto_approve_at`),
  KEY `bk_user_state_idx` (`user_id`,`state`,`created_at`),
  KEY `bk_creator_state_idx` (`influencer_id`,`state`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `public_id`, `user_id`, `influencer_id`, `campaign_id`, `rate_card_id`, `title`, `brief`, `deliverables`, `quoted_rate`, `counter_rate`, `state`, `due_date`, `usage_rights_days`, `cancellation_policy_snapshot`, `terms_snapshot`, `offline`, `expires_at`, `paid_at`, `delivered_at`, `auto_approve_at`, `approved_at`, `completed_at`, `cancelled_at`, `cancel_reason`, `created_at`, `updated_at`, `is_barter`, `barter_offer`, `barter_value`, `repeat_of_id`, `client_id`, `squad_id`, `retainer_id`, `draft_required`, `advance_released`, `checkin_lat`, `checkin_lng`, `checkin_at`, `checkin_distance_m`, `sign_meta`, `venue_type`, `venue_address`, `venue_lat`, `venue_lng`, `venue_accuracy_m`, `venue_captured_at`, `risk_score`, `risk_reasons`, `held_for_review_at`) VALUES
(1, '01M8HRDQ952MCBM1HGRC059WJ3', 3, 2, NULL, 4, 'Reel', 'About us: Raju Chai wala, Lucknow.\n\nWhat we want: Please visit our shop and make a reel showing what we sell and the feel of the place. Mention our name and location. Best time: evening.\n\nPlease show in the Reel:\n• Our shop / product clearly in the first 3 seconds\n• What makes it special (taste, price, offer)\n• How to reach us (area / landmark — no phone number in the video caption)\n\nStyle: natural, in your own voice — your followers should feel it is your honest take.\nMust have: tag our page and mention the offer.', '[{\"qty\": 1, \"type\": \"reel\"}]', 250000, NULL, 'requested', '2026-11-30', 30, '', '', 0, '2026-11-30 13:29:30', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-28 13:29:30', '2026-11-28 13:29:30', 0, NULL, 0, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, 'onsite', NULL, 26.8885890, 80.9888760, 118, '2026-11-28 13:29:30', 28, '[\"new_account_1h\", \"email_unverified\"]', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `booking_drafts`
--

DROP TABLE IF EXISTS `booking_drafts`;
CREATE TABLE IF NOT EXISTS `booking_drafts` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` bigint UNSIGNED NOT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `feedback` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `booking_drafts_booking_id_foreign` (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `booking_events`
--

DROP TABLE IF EXISTS `booking_events`;
CREATE TABLE IF NOT EXISTS `booking_events` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` bigint UNSIGNED NOT NULL,
  `from_state` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `to_state` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actor_id` bigint UNSIGNED DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `booking_events_booking_id_foreign` (`booking_id`),
  KEY `booking_events_created_at_index` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booking_events`
--

INSERT INTO `booking_events` (`id`, `booking_id`, `from_state`, `to_state`, `actor_type`, `actor_id`, `note`, `created_at`) VALUES
(1, 1, NULL, 'requested', 'user', 3, NULL, '2026-11-28 13:29:30');

-- --------------------------------------------------------

--
-- Table structure for table `booking_financials`
--

DROP TABLE IF EXISTS `booking_financials`;
CREATE TABLE IF NOT EXISTS `booking_financials` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` bigint UNSIGNED NOT NULL,
  `influencer_rate` int UNSIGNED NOT NULL,
  `extras_amount` int UNSIGNED NOT NULL DEFAULT '0',
  `brand_markup` int UNSIGNED NOT NULL,
  `platform_fee` int UNSIGNED NOT NULL,
  `gst_on_fees` int UNSIGNED NOT NULL,
  `coupon_discount` int UNSIGNED NOT NULL DEFAULT '0',
  `coupon_id` bigint UNSIGNED DEFAULT NULL,
  `brand_pays_total` int UNSIGNED NOT NULL,
  `influencer_commission` int UNSIGNED NOT NULL,
  `influencer_net_payout` int UNSIGNED NOT NULL,
  `platform_revenue` int UNSIGNED NOT NULL,
  `markup_percent` decimal(5,2) NOT NULL,
  `commission_percent` decimal(5,2) NOT NULL,
  `gst_percent` decimal(5,2) NOT NULL,
  `rule_source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `booking_financials_booking_id_foreign` (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `booking_metrics`
--

DROP TABLE IF EXISTS `booking_metrics`;
CREATE TABLE IF NOT EXISTS `booking_metrics` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` bigint UNSIGNED NOT NULL,
  `views` bigint UNSIGNED DEFAULT NULL,
  `reach` bigint UNSIGNED DEFAULT NULL,
  `likes` bigint UNSIGNED DEFAULT NULL,
  `comments` bigint UNSIGNED DEFAULT NULL,
  `shares` bigint UNSIGNED DEFAULT NULL,
  `saves` bigint UNSIGNED DEFAULT NULL,
  `clicks` bigint UNSIGNED DEFAULT NULL,
  `screenshot_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reported_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `booking_metrics_booking_id_unique` (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `booking_unlocks`
--

DROP TABLE IF EXISTS `booking_unlocks`;
CREATE TABLE IF NOT EXISTS `booking_unlocks` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `unlocked_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `booking_unlocks_booking_id_foreign` (`booking_id`),
  KEY `booking_unlocks_influencer_id_foreign` (`influencer_id`),
  KEY `booking_unlocks_user_id_influencer_id_index` (`user_id`,`influencer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `campaigns`
--

DROP TABLE IF EXISTS `campaigns`;
CREATE TABLE IF NOT EXISTS `campaigns` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'brief',
  `description` text COLLATE utf8mb4_unicode_ci,
  `budget_min` int UNSIGNED NOT NULL DEFAULT '0',
  `budget_max` int UNSIGNED NOT NULL DEFAULT '0',
  `deliverables` json DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `dos` text COLLATE utf8mb4_unicode_ci,
  `donts` text COLLATE utf8mb4_unicode_ci,
  `hashtags` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `references` json DEFAULT NULL,
  `city_id` bigint UNSIGNED DEFAULT NULL,
  `category_id` bigint UNSIGNED DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `applications_count` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `campaigns_public_id_unique` (`public_id`),
  KEY `campaigns_user_id_foreign` (`user_id`),
  KEY `campaigns_city_id_foreign` (`city_id`),
  KEY `campaigns_category_id_foreign` (`category_id`),
  KEY `campaigns_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `campaign_applications`
--

DROP TABLE IF EXISTS `campaign_applications`;
CREATE TABLE IF NOT EXISTS `campaign_applications` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `campaign_id` bigint UNSIGNED NOT NULL,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'applied',
  `pitch` text COLLATE utf8mb4_unicode_ci,
  `quote` int UNSIGNED NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'applied',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `campaign_applications_campaign_id_influencer_id_unique` (`campaign_id`,`influencer_id`),
  KEY `campaign_applications_influencer_id_foreign` (`influencer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` bigint UNSIGNED DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_hi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `accent` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort` int UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `creators_count` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_slug_unique` (`slug`),
  KEY `categories_parent_id_foreign` (`parent_id`),
  KEY `categories_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `parent_id`, `name`, `name_hi`, `slug`, `icon`, `image_path`, `accent`, `sort`, `is_active`, `is_featured`, `creators_count`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Food', 'खाना', 'food', 'fa-utensils', NULL, 'pop', 0, 1, 1, 2, '2026-11-25 07:30:57', '2026-11-25 07:31:01'),
(2, NULL, 'Fashion', 'फैशन', 'fashion', 'fa-shirt', NULL, 'accent', 1, 1, 1, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01'),
(3, NULL, 'Beauty', 'ब्यूटी', 'beauty', 'fa-wand-magic-sparkles', NULL, 'pop', 2, 1, 1, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01'),
(4, NULL, 'Fitness', 'फिटनेस', 'fitness', 'fa-dumbbell', NULL, 'brand', 3, 1, 1, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01'),
(5, NULL, 'Tech', 'टेक', 'tech', 'fa-mobile-screen', NULL, 'info', 4, 1, 1, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01'),
(6, NULL, 'Travel', 'ट्रैवल', 'travel', 'fa-plane', NULL, 'info', 5, 1, 1, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01'),
(7, NULL, 'Comedy', 'कॉमेडी', 'comedy', 'fa-face-laugh-squint', NULL, 'accent', 6, 1, 1, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01'),
(8, NULL, 'Education', 'शिक्षा', 'education', 'fa-graduation-cap', NULL, 'brand', 7, 1, 1, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01'),
(9, NULL, 'Lifestyle', 'लाइफस्टाइल', 'lifestyle', 'fa-mug-hot', NULL, 'accent', 8, 1, 0, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(10, NULL, 'Parenting', 'पेरेंटिंग', 'parenting', 'fa-baby', NULL, 'pop', 9, 1, 0, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01'),
(11, NULL, 'Finance', 'फाइनेंस', 'finance', 'fa-indian-rupee-sign', NULL, 'brand', 10, 1, 0, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(12, NULL, 'Gaming', 'गेमिंग', 'gaming', 'fa-gamepad', NULL, 'info', 11, 1, 0, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(13, NULL, 'Music', 'संगीत', 'music', 'fa-music', NULL, 'accent', 12, 1, 0, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(14, NULL, 'Dance', 'डांस', 'dance', 'fa-person-running', NULL, 'pop', 13, 1, 0, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(15, NULL, 'Automobile', 'ऑटो', 'automobile', 'fa-motorcycle', NULL, 'info', 14, 1, 0, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01'),
(16, NULL, 'Health', 'हेल्थ', 'health', 'fa-heart-pulse', NULL, 'brand', 15, 1, 0, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(17, NULL, 'Home & Decor', 'घर सजावट', 'home-decor', 'fa-couch', NULL, 'accent', 16, 1, 0, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01'),
(18, NULL, 'Photography', 'फोटोग्राफी', 'photography', 'fa-camera', NULL, 'info', 17, 1, 0, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(19, NULL, 'Devotional', 'भक्ति', 'devotional', 'fa-om', NULL, 'accent', 18, 1, 0, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(20, NULL, 'Agriculture', 'खेती', 'agriculture', 'fa-seedling', NULL, 'brand', 19, 1, 0, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57');

-- --------------------------------------------------------

--
-- Table structure for table `category_influencer`
--

DROP TABLE IF EXISTS `category_influencer`;
CREATE TABLE IF NOT EXISTS `category_influencer` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` bigint UNSIGNED NOT NULL,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `category_influencer_category_id_influencer_id_unique` (`category_id`,`influencer_id`),
  KEY `category_influencer_influencer_id_category_id_index` (`influencer_id`,`category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `category_influencer`
--

INSERT INTO `category_influencer` (`id`, `category_id`, `influencer_id`, `is_primary`) VALUES
(1, 1, 1, 1),
(2, 2, 2, 1),
(3, 4, 3, 1),
(4, 3, 4, 1),
(5, 5, 5, 1),
(6, 6, 6, 1),
(7, 7, 7, 1),
(8, 1, 8, 1),
(9, 8, 9, 1),
(10, 17, 10, 1),
(11, 15, 11, 1),
(12, 10, 12, 1);

-- --------------------------------------------------------

--
-- Table structure for table `city_votes`
--

DROP TABLE IF EXISTS `city_votes`;
CREATE TABLE IF NOT EXISTS `city_votes` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `location_id` bigint UNSIGNED DEFAULT NULL,
  `city_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state_name` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lat` decimal(10,7) DEFAULT NULL,
  `lng` decimal(10,7) DEFAULT NULL,
  `role` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'brand',
  `voter_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `voter_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `voter_id` bigint UNSIGNED DEFAULT NULL,
  `contact` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `city_votes_location_id_voter_hash_unique` (`location_id`,`voter_hash`),
  KEY `city_votes_city_name_index` (`city_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

DROP TABLE IF EXISTS `comments`;
CREATE TABLE IF NOT EXISTS `comments` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `blog_post_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `comments_blog_post_id_foreign` (`blog_post_id`),
  KEY `comments_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `commission_rules`
--

DROP TABLE IF EXISTS `commission_rules`;
CREATE TABLE IF NOT EXISTS `commission_rules` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `scope` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `influencer_id` bigint UNSIGNED DEFAULT NULL,
  `city_id` bigint UNSIGNED DEFAULT NULL,
  `category_id` bigint UNSIGNED DEFAULT NULL,
  `brand_markup_percent` decimal(5,2) DEFAULT NULL,
  `platform_fee_flat` int UNSIGNED DEFAULT NULL,
  `influencer_commission_percent` decimal(5,2) DEFAULT NULL,
  `gst_percent` decimal(5,2) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `commission_rules_influencer_id_foreign` (`influencer_id`),
  KEY `commission_rules_city_id_foreign` (`city_id`),
  KEY `commission_rules_category_id_foreign` (`category_id`),
  KEY `commission_rules_scope_index` (`scope`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `conversations`
--

DROP TABLE IF EXISTS `conversations`;
CREATE TABLE IF NOT EXISTS `conversations` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `booking_id` bigint UNSIGNED DEFAULT NULL,
  `campaign_id` bigint UNSIGNED DEFAULT NULL,
  `last_message_at` timestamp NULL DEFAULT NULL,
  `user_last_read_at` timestamp NULL DEFAULT NULL,
  `influencer_last_read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `conversations_public_id_unique` (`public_id`),
  UNIQUE KEY `conversations_user_id_influencer_id_booking_id_unique` (`user_id`,`influencer_id`,`booking_id`),
  KEY `conversations_influencer_id_foreign` (`influencer_id`),
  KEY `conversations_booking_id_foreign` (`booking_id`),
  KEY `conversations_campaign_id_foreign` (`campaign_id`),
  KEY `conversations_last_message_at_index` (`last_message_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `conversations`
--

INSERT INTO `conversations` (`id`, `public_id`, `user_id`, `influencer_id`, `booking_id`, `campaign_id`, `last_message_at`, `user_last_read_at`, `influencer_last_read_at`, `created_at`, `updated_at`) VALUES
(1, '01M8HRDQ9RVGHSTCNA6VSJ2FZ2', 3, 2, 1, NULL, NULL, NULL, NULL, '2026-11-28 13:29:30', '2026-11-28 13:29:30');

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

DROP TABLE IF EXISTS `coupons`;
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` int UNSIGNED NOT NULL,
  `max_discount` int UNSIGNED DEFAULT NULL,
  `min_amount` int UNSIGNED NOT NULL DEFAULT '0',
  `audience` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `applies_to` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'booking',
  `first_order_only` tinyint(1) NOT NULL DEFAULT '0',
  `usage_limit` int UNSIGNED DEFAULT NULL,
  `per_user_limit` int UNSIGNED NOT NULL DEFAULT '1',
  `used_count` int UNSIGNED NOT NULL DEFAULT '0',
  `user_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coupons_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coupon_redemptions`
--

DROP TABLE IF EXISTS `coupon_redemptions`;
CREATE TABLE IF NOT EXISTS `coupon_redemptions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `coupon_id` bigint UNSIGNED NOT NULL,
  `redeemer_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `redeemer_id` bigint UNSIGNED NOT NULL,
  `reference_type` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint UNSIGNED DEFAULT NULL,
  `discount` int UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `coupon_redemptions_coupon_id_foreign` (`coupon_id`),
  KEY `coupon_redemptions_redeemer_type_redeemer_id_index` (`redeemer_type`,`redeemer_id`),
  KEY `coupon_redemptions_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `creator_links`
--

DROP TABLE IF EXISTS `creator_links`;
CREATE TABLE IF NOT EXISTS `creator_links` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `label` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort` smallint UNSIGNED NOT NULL DEFAULT '0',
  `clicks` int UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `creator_links_influencer_id_foreign` (`influencer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `creator_links`
--

INSERT INTO `creator_links` (`id`, `influencer_id`, `label`, `url`, `icon`, `sort`, `clicks`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Book me on Kuyoto', 'http://localhost:8000/@aarav.eats', 'bolt', 0, 0, 1, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(2, 1, 'My food vlogs', 'https://youtube.com/@aarav.eats', 'youtube', 1, 0, 1, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(3, 1, 'Best chai spots (blog)', 'https://example.com/chai', 'mug-hot', 2, 0, 1, '2026-11-25 07:31:01', '2026-11-25 07:31:01');

-- --------------------------------------------------------

--
-- Table structure for table `creator_password_reset_tokens`
--

DROP TABLE IF EXISTS `creator_password_reset_tokens`;
CREATE TABLE IF NOT EXISTS `creator_password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `credits`
--

DROP TABLE IF EXISTS `credits`;
CREATE TABLE IF NOT EXISTS `credits` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner_id` bigint UNSIGNED NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` int NOT NULL,
  `reason` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `credits_owner_type_owner_id_index` (`owner_type`,`owner_id`),
  KEY `credits_owner_type_owner_id_type_index` (`owner_type`,`owner_id`,`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `deliverables`
--

DROP TABLE IF EXISTS `deliverables`;
CREATE TABLE IF NOT EXISTS `deliverables` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` bigint UNSIGNED NOT NULL,
  `kind` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'link',
  `url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `version` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `feedback` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `deliverables_booking_id_foreign` (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `device_links`
--

DROP TABLE IF EXISTS `device_links`;
CREATE TABLE IF NOT EXISTS `device_links` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `device_hash` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_id` bigint UNSIGNED NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ua` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hits` int UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `device_links_device_hash_actor_type_actor_id_unique` (`device_hash`,`actor_type`,`actor_id`),
  KEY `device_links_actor_type_actor_id_index` (`actor_type`,`actor_id`),
  KEY `device_links_device_hash_index` (`device_hash`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `device_links`
--

INSERT INTO `device_links` (`id`, `device_hash`, `actor_type`, `actor_id`, `ip`, `ua`, `hits`, `created_at`, `updated_at`) VALUES
(1, '085219badf7327c68e45d8982bbbfb909a75f4b803fa66afe1356de3bf146c2c', 'user', 3, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 4, '2026-11-28 13:24:24', '2026-11-28 13:35:10');

-- --------------------------------------------------------

--
-- Table structure for table `device_tokens`
--

DROP TABLE IF EXISTS `device_tokens`;
CREATE TABLE IF NOT EXISTS `device_tokens` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner_id` bigint UNSIGNED NOT NULL,
  `platform` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'android',
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `device_tokens_token_unique` (`token`),
  KEY `device_tokens_owner_type_owner_id_index` (`owner_type`,`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `disputes`
--

DROP TABLE IF EXISTS `disputes`;
CREATE TABLE IF NOT EXISTS `disputes` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `booking_id` bigint UNSIGNED NOT NULL,
  `raised_by_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `raised_by_id` bigint UNSIGNED NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `resolution_note` text COLLATE utf8mb4_unicode_ci,
  `refund_amount` int UNSIGNED NOT NULL DEFAULT '0',
  `decided_by` bigint UNSIGNED DEFAULT NULL,
  `decided_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `disputes_public_id_unique` (`public_id`),
  KEY `disputes_booking_id_foreign` (`booking_id`),
  KEY `disputes_decided_by_foreign` (`decided_by`),
  KEY `disputes_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dispute_evidence`
--

DROP TABLE IF EXISTS `dispute_evidence`;
CREATE TABLE IF NOT EXISTS `dispute_evidence` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `dispute_id` bigint UNSIGNED NOT NULL,
  `uploader_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `uploader_id` bigint UNSIGNED NOT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dispute_evidence_dispute_id_foreign` (`dispute_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `email_logs`
--

DROP TABLE IF EXISTS `email_logs`;
CREATE TABLE IF NOT EXISTS `email_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `to` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mailer` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sent',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `email_logs_created_at_index` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `email_logs`
--

INSERT INTO `email_logs` (`id`, `to`, `subject`, `mailer`, `status`, `created_at`) VALUES
(1, 'ananya.styles@demo.kuyoto.test', 'New booking request from Raju Chai wala', 'log', 'sent', '2026-11-28 13:29:32');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
CREATE TABLE IF NOT EXISTS `events` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `city_id` bigint UNSIGNED DEFAULT NULL,
  `venue` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `starts_at` timestamp NOT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `price` bigint UNSIGNED NOT NULL DEFAULT '0',
  `capacity` int UNSIGNED DEFAULT NULL,
  `cover_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `audience` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `events_slug_unique` (`slug`),
  KEY `events_city_id_foreign` (`city_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `slug`, `title`, `city_id`, `venue`, `starts_at`, `ends_at`, `price`, `capacity`, `cover_path`, `description`, `audience`, `is_published`, `created_at`, `updated_at`) VALUES
(1, 'creator-meetup-varanasi', 'Creator meetup — Varanasi', 3, 'Assi Ghat Café', '2026-12-07 11:30:00', '2026-12-07 13:30:00', 0, 60, NULL, 'Meet local creators and café owners over chai. Bring your phone, we shoot a reel together.', 'all', 1, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(2, 'reels-workshop-for-shop-owners', 'Reels workshop for shop owners', 2, 'Hazratganj Co-work', '2026-12-20 11:30:00', '2026-12-20 13:30:00', 29900, 40, NULL, 'Two hours, hands-on: plan, shoot and post a reel that brings walk-ins.', 'brand', 1, '2026-11-25 07:31:01', '2026-11-25 07:31:01');

-- --------------------------------------------------------

--
-- Table structure for table `event_tickets`
--

DROP TABLE IF EXISTS `event_tickets`;
CREATE TABLE IF NOT EXISTS `event_tickets` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` varchar(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_id` bigint UNSIGNED NOT NULL,
  `buyer_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `buyer_id` bigint UNSIGNED NOT NULL,
  `qty` smallint UNSIGNED NOT NULL DEFAULT '1',
  `amount` bigint UNSIGNED NOT NULL DEFAULT '0',
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `checked_in_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `event_tickets_public_id_unique` (`public_id`),
  KEY `event_tickets_event_id_foreign` (`event_id`),
  KEY `event_tickets_buyer_type_buyer_id_index` (`buyer_type`,`buyer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `forms`
--

DROP TABLE IF EXISTS `forms`;
CREATE TABLE IF NOT EXISTS `forms` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fields` json NOT NULL,
  `notify_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `success_message` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `forms_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `forms`
--

INSERT INTO `forms` (`id`, `slug`, `name`, `fields`, `notify_email`, `success_message`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'contact', 'Contact', '[{\"name\": \"name\", \"type\": \"text\", \"label\": \"Your name\", \"options\": [], \"required\": true}, {\"name\": \"email\", \"type\": \"email\", \"label\": \"Email\", \"options\": [], \"required\": true}, {\"name\": \"phone\", \"type\": \"tel\", \"label\": \"Phone (optional)\", \"options\": [], \"required\": false}, {\"name\": \"topic\", \"type\": \"select\", \"label\": \"Topic\", \"options\": [\"Brand\", \"Creator\", \"Partnership\", \"Press\", \"Other\"], \"required\": true}, {\"name\": \"message\", \"type\": \"textarea\", \"label\": \"Message\", \"options\": [], \"required\": true}]', NULL, '{\"en\": \"Thanks! We’ll reply within one working day.\", \"hi\": \"धन्यवाद! हम एक वर्किंग डे में जवाब देंगे।\"}', 1, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(2, 'newsletter', 'Newsletter', '[{\"name\": \"email\", \"type\": \"email\", \"label\": \"Email\", \"options\": [], \"required\": true}]', NULL, NULL, 1, '2026-11-25 07:30:57', '2026-11-25 07:30:57');

-- --------------------------------------------------------

--
-- Table structure for table `form_submissions`
--

DROP TABLE IF EXISTS `form_submissions`;
CREATE TABLE IF NOT EXISTS `form_submissions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `form_id` bigint UNSIGNED NOT NULL,
  `data` json NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `form_submissions_form_id_foreign` (`form_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gift_cards`
--

DROP TABLE IF EXISTS `gift_cards`;
CREATE TABLE IF NOT EXISTS `gift_cards` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` bigint UNSIGNED NOT NULL,
  `purchaser_id` bigint UNSIGNED DEFAULT NULL,
  `recipient_email` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `redeemer_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `redeemer_id` bigint UNSIGNED DEFAULT NULL,
  `redeemed_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `gift_cards_code_unique` (`code`),
  KEY `gift_cards_purchaser_id_foreign` (`purchaser_id`),
  KEY `gift_cards_redeemer_type_redeemer_id_index` (`redeemer_type`,`redeemer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `help_articles`
--

DROP TABLE IF EXISTS `help_articles`;
CREATE TABLE IF NOT EXISTS `help_articles` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` json NOT NULL,
  `body` json NOT NULL,
  `category` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort` int UNSIGNED NOT NULL DEFAULT '0',
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `views` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `help_articles_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `help_articles`
--

INSERT INTO `help_articles` (`id`, `slug`, `title`, `body`, `category`, `sort`, `is_published`, `views`, `created_at`, `updated_at`) VALUES
(1, 'what-is-kuyoto', '{\"en\": \"What is Kuyoto?\"}', '{\"en\": \"<p>Kuyoto is a marketplace where local businesses find and book creators in their own city. Creators list themselves for free, brands book packages and pay safely.</p>\"}', 'getting-started', 0, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(2, 'create-account', '{\"en\": \"How do I create an account?\"}', '{\"en\": \"<p>Pick “Join as creator” or “Join as brand” on the homepage, fill the short form and you are in. Your account is active immediately.</p>\"}', 'getting-started', 1, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(3, 'book-a-creator', '{\"en\": \"How do I book a creator?\"}', '{\"en\": \"<p>Search by city and category, open a profile, choose a package and send a request with your brief. Once the creator accepts, pay to confirm.</p>\"}', 'brands', 2, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(4, 'why-no-phone-number', '{\"en\": \"Why can’t I see the creator’s phone number?\"}', '{\"en\": \"<p>For both sides’ safety, all communication stays in Kuyoto chat. This protects your payment and gives us evidence if something goes wrong.</p>\"}', 'brands', 3, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(5, 'get-more-bookings', '{\"en\": \"How do I get more bookings?\"}', '{\"en\": \"<p>Add a clear face photo, at least 3 portfolio items, honest rates, and reply fast. Verified creators show up higher in search.</p>\"}', 'creators', 4, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(6, 'get-verified', '{\"en\": \"How does verification work?\"}', '{\"en\": \"<p>Go to Verification in your dashboard. Each type (phone, KYC, social) is checked separately. Some features need certain verifications.</p>\"}', 'creators', 5, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(7, 'when-do-creators-get-paid', '{\"en\": \"When do creators get paid?\"}', '{\"en\": \"<p>After the brand approves the content (or automatically after the approval window), the money moves to your Kuyoto balance. Request a payout to your bank/UPI anytime above the minimum.</p>\"}', 'payments', 6, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(8, 'refunds', '{\"en\": \"How do refunds work?\"}', '{\"en\": \"<p>See our <a href=\\\"/refund-policy\\\">refund policy</a>. Refunds go back to the original payment method or wallet.</p>\"}', 'payments', 7, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(9, 'gst-invoice', '{\"en\": \"Do I get a GST invoice?\"}', '{\"en\": \"<p>Yes — every paid booking has an invoice in Billing → Invoices. Add your GSTIN in Settings to claim input credit.</p>\"}', 'payments', 8, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(10, 'strikes', '{\"en\": \"What are strikes?\"}', '{\"en\": \"<p>Strikes are warnings for breaking community rules, like sharing contact details or not delivering. Strikes expire after some time. You can appeal from Account health.</p>\"}', 'safety', 9, 1, 0, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(11, 'delete-account', '{\"en\": \"How do I delete my account?\"}', '{\"en\": \"<p>Settings → Danger zone. Finish or cancel any paid bookings first.</p>\"}', 'account', 10, 1, 0, '2026-11-25 07:30:58', '2026-11-25 07:30:58');

-- --------------------------------------------------------

--
-- Table structure for table `influencers`
--

DROP TABLE IF EXISTS `influencers`;
CREATE TABLE IF NOT EXISTS `influencers` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `phone_verified_at` timestamp NULL DEFAULT NULL,
  `face_photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cover_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bio` text COLLATE utf8mb4_unicode_ci,
  `city_id` bigint UNSIGNED DEFAULT NULL,
  `travel_radius_km` smallint UNSIGNED NOT NULL DEFAULT '0',
  `gender` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `age_band` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `languages` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `followers_count` bigint UNSIGNED NOT NULL DEFAULT '0',
  `avg_engagement` decimal(5,2) NOT NULL DEFAULT '0.00',
  `starting_rate` int UNSIGNED NOT NULL DEFAULT '0',
  `rating` decimal(3,2) NOT NULL DEFAULT '0.00',
  `reviews_count` int UNSIGNED NOT NULL DEFAULT '0',
  `response_minutes` int UNSIGNED DEFAULT NULL,
  `completion_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `profile_strength` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `trust_score` smallint UNSIGNED NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hidden_until` timestamp NULL DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT '0',
  `verified_at` timestamp NULL DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `featured_until` timestamp NULL DEFAULT NULL,
  `vacation_mode` tinyint(1) NOT NULL DEFAULT '0',
  `vacation_until` date DEFAULT NULL,
  `profile_views` bigint UNSIGNED NOT NULL DEFAULT '0',
  `search_appearances` bigint UNSIGNED NOT NULL DEFAULT '0',
  `commission_due` int UNSIGNED NOT NULL DEFAULT '0',
  `dashboard_prefs` json DEFAULT NULL,
  `locale` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en',
  `theme` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system',
  `accent` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referral_code` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referred_by_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referred_by_id` bigint UNSIGNED DEFAULT NULL,
  `google_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_active_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `accepts_barter` tinyint(1) NOT NULL DEFAULT '0',
  `is_ambassador` tinyint(1) NOT NULL DEFAULT '0',
  `ambassador_city_id` bigint UNSIGNED DEFAULT NULL,
  `level` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `interests` json DEFAULT NULL,
  `interest_alert_at` timestamp NULL DEFAULT NULL,
  `geo_lat` decimal(8,4) DEFAULT NULL,
  `geo_lng` decimal(8,4) DEFAULT NULL,
  `geo_at` timestamp NULL DEFAULT NULL,
  `risk_score` smallint UNSIGNED NOT NULL DEFAULT '0',
  `is_trusted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `influencers_public_id_unique` (`public_id`),
  UNIQUE KEY `influencers_username_unique` (`username`),
  UNIQUE KEY `influencers_email_unique` (`email`),
  UNIQUE KEY `influencers_phone_unique` (`phone`),
  UNIQUE KEY `influencers_referral_code_unique` (`referral_code`),
  UNIQUE KEY `influencers_google_id_unique` (`google_id`),
  KEY `influencers_city_id_foreign` (`city_id`),
  KEY `influencers_status_city_id_followers_count_index` (`status`,`city_id`,`followers_count`),
  KEY `influencers_status_is_featured_rating_index` (`status`,`is_featured`,`rating`),
  KEY `influencers_followers_count_index` (`followers_count`),
  KEY `inf_search_idx` (`status`,`city_id`,`trust_score`),
  KEY `inf_active_idx` (`status`,`last_active_at`),
  KEY `inf_rank_idx` (`status`,`is_featured`,`trust_score`,`rating`,`id`),
  KEY `inf_city_rank_idx` (`status`,`city_id`,`is_featured`,`trust_score`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `influencers`
--

INSERT INTO `influencers` (`id`, `public_id`, `name`, `username`, `email`, `phone`, `password`, `email_verified_at`, `phone_verified_at`, `face_photo_path`, `cover_path`, `bio`, `city_id`, `travel_radius_km`, `gender`, `age_band`, `date_of_birth`, `languages`, `followers_count`, `avg_engagement`, `starting_rate`, `rating`, `reviews_count`, `response_minutes`, `completion_rate`, `profile_strength`, `trust_score`, `status`, `status_reason`, `hidden_until`, `is_verified`, `verified_at`, `is_featured`, `featured_until`, `vacation_mode`, `vacation_until`, `profile_views`, `search_appearances`, `commission_due`, `dashboard_prefs`, `locale`, `theme`, `accent`, `referral_code`, `referred_by_type`, `referred_by_id`, `google_id`, `last_active_at`, `remember_token`, `created_at`, `updated_at`, `deleted_at`, `accepts_barter`, `is_ambassador`, `ambassador_city_id`, `level`, `interests`, `interest_alert_at`, `geo_lat`, `geo_lng`, `geo_at`, `risk_score`, `is_trusted`) VALUES
(1, '01M89CQ23VSDRF8K3E05J11M4H', 'Aarav Mishra', 'aarav.eats', 'aarav.eats@demo.kuyoto.test', NULL, '$2y$12$24/GFVMK7Gv/tVNjwO3D.ur7HTRupmtvIpadY4y1FkBD0iUgbe7T6', '2026-11-25 07:30:58', NULL, 'images/placeholders/face-1.svg', NULL, 'Demo creator from Varanasi. Local collabs, honest reviews.', 3, 0, NULL, NULL, NULL, 'Hindi, English', 48000, 2.00, 120000, 4.20, 3, 30, 92.00, 80, 70, 'active', NULL, NULL, 1, '2026-11-25 07:30:58', 1, NULL, 0, NULL, 0, 0, 0, NULL, 'en', 'system', NULL, 'AU1XTSTM', NULL, NULL, NULL, NULL, NULL, '2026-11-25 07:30:58', '2026-11-25 07:30:58', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(2, '01M89CQ2APV0RBGWQZJ2V31JQE', 'Ananya Singh', 'ananya.styles', 'ananya.styles@demo.kuyoto.test', NULL, '$2y$12$XVf6hy6aXeM0jX9lp5JRfeFi6taurZtU4VEqthcdFCW2JlovY9eWG', '2026-11-25 07:30:58', NULL, 'images/placeholders/face-2.svg', NULL, 'Demo creator from Lucknow. Local collabs, honest reviews.', 2, 0, NULL, NULL, NULL, 'Hindi, English', 92000, 2.80, 250000, 4.30, 4, 40, 93.00, 80, 71, 'active', NULL, NULL, 0, NULL, 1, NULL, 0, NULL, 0, 0, 0, NULL, 'en', 'system', NULL, '8HOMBK7T', NULL, NULL, NULL, NULL, NULL, '2026-11-25 07:30:58', '2026-11-25 07:30:58', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(3, '01M89CQ2H9M03M2P78Y9YFQH8T', 'Kabir Yadav', 'kabir.fit', 'kabir.fit@demo.kuyoto.test', NULL, '$2y$12$512Mwgt6suwg4kVowjwMbOCOGaiGnFI9gjMkzgteu/Ztu5hdJ0bsW', '2026-11-25 07:30:58', NULL, 'images/placeholders/face-3.svg', NULL, 'Demo creator from Prayagraj. Local collabs, honest reviews.', 4, 0, NULL, NULL, NULL, 'Hindi, English', 31000, 3.60, 90000, 4.40, 5, 50, 94.00, 80, 72, 'active', NULL, NULL, 0, NULL, 1, NULL, 0, NULL, 0, 0, 0, NULL, 'en', 'system', NULL, 'OG1PGJY3', NULL, NULL, NULL, NULL, NULL, '2026-11-25 07:30:58', '2026-11-25 07:30:58', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(4, '01M89CQ2R22YNPZYFM0AXFQ29Z', 'Ishita Verma', 'ishita.glow', 'ishita.glow@demo.kuyoto.test', NULL, '$2y$12$qeTOfdjMvRCUkTdnCPf.J.n4jwiVkga99GfbFSr686iPaL.vfzQeG', '2026-11-25 07:30:58', NULL, 'images/placeholders/face-4.svg', NULL, 'Demo creator from Kanpur. Local collabs, honest reviews.', 5, 0, NULL, NULL, NULL, 'Hindi, English', 67000, 4.40, 180000, 4.50, 6, 60, 95.00, 80, 73, 'active', NULL, NULL, 1, '2026-11-25 07:30:58', 1, NULL, 0, NULL, 0, 0, 0, NULL, 'en', 'system', NULL, 'TJIEJXQ0', NULL, NULL, NULL, NULL, NULL, '2026-11-25 07:30:59', '2026-11-25 07:30:59', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(5, '01M89CQ2YQX2EPR41DZFP5JB7P', 'Rohan Gupta', 'rohan.techbhai', 'rohan.techbhai@demo.kuyoto.test', NULL, '$2y$12$1LYXTqKkqTTlY6xdNjTApuWG97/S21QpTUEYHDg8k6UQ9mY3/muIm', '2026-11-25 07:30:59', NULL, 'images/placeholders/face-5.svg', NULL, 'Demo creator from Patna. Local collabs, honest reviews.', 21, 0, NULL, NULL, NULL, 'Hindi, English', 154000, 5.20, 400000, 4.60, 7, 70, 96.00, 80, 74, 'active', NULL, NULL, 0, NULL, 0, NULL, 0, NULL, 0, 0, 0, NULL, 'en', 'system', NULL, 'NLEDD5QC', NULL, NULL, NULL, NULL, NULL, '2026-11-25 07:30:59', '2026-11-25 07:30:59', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(6, '01M89CQ357Z0B1FQ68GDGFTHBH', 'Meera Joshi', 'meera.travels', 'meera.travels@demo.kuyoto.test', NULL, '$2y$12$A3Po/r1myJIuM1qMp76iPOsdE2hpyk42LISOsY2YpF7ifUnwBtJgm', '2026-11-25 07:30:59', NULL, 'images/placeholders/face-6.svg', NULL, 'Demo creator from Jaipur. Local collabs, honest reviews.', 35, 0, NULL, NULL, NULL, 'Hindi, English', 76000, 2.00, 220000, 4.70, 8, 80, 97.00, 80, 75, 'active', NULL, NULL, 0, NULL, 0, NULL, 0, NULL, 0, 0, 0, NULL, 'en', 'system', NULL, 'VOQCV51R', NULL, NULL, NULL, NULL, NULL, '2026-11-25 07:30:59', '2026-11-25 07:30:59', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(7, '01M89CQ3BVQNP7M7653WA2AQZ6', 'Arjun Patel', 'arjun.lolz', 'arjun.lolz@demo.kuyoto.test', NULL, '$2y$12$LjupqKH.ecfe2QeH29CQ4edCYjuJVql9g0ciq7/dIr6wRvrngA.YG', '2026-11-25 07:30:59', NULL, 'images/placeholders/face-7.svg', NULL, 'Demo creator from Indore. Local collabs, honest reviews.', 28, 0, NULL, NULL, NULL, 'Hindi, English', 210000, 2.80, 500000, 4.80, 9, 90, 98.00, 80, 76, 'active', NULL, NULL, 1, '2026-11-25 07:30:59', 0, NULL, 0, NULL, 0, 0, 0, NULL, 'en', 'system', NULL, '93CKPZNI', NULL, NULL, NULL, NULL, NULL, '2026-11-25 07:30:59', '2026-11-25 07:30:59', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(8, '01M89CQ3JGHZCZ0H6HKBTB0NWK', 'Sana Khan', 'sana.bakes', 'sana.bakes@demo.kuyoto.test', NULL, '$2y$12$6.55bpD.vwOrdkcUPgN02u7nI.USX1YRJV8dIGfNMIYO3.oggLku.', '2026-11-25 07:30:59', NULL, 'images/placeholders/face-8.svg', NULL, 'Demo creator from Bhopal. Local collabs, honest reviews.', 29, 0, NULL, NULL, NULL, 'Hindi, English', 22000, 3.60, 60000, 4.90, 10, 100, 99.00, 80, 77, 'active', NULL, NULL, 0, NULL, 0, NULL, 0, NULL, 0, 0, 0, NULL, 'en', 'system', NULL, 'CV5XX0BT', NULL, NULL, NULL, NULL, NULL, '2026-11-25 07:30:59', '2026-11-25 07:30:59', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(9, '01M89CQ3S8WYZ0DBX56F0CNYQV', 'Vivek Tiwari', 'vivek.padhai', 'vivek.padhai@demo.kuyoto.test', NULL, '$2y$12$VpYnXxyUBQlXik2NdKGOB.iSLF9j9zHABte9PwyVHdRhWoouTsSB2', '2026-11-25 07:30:59', NULL, 'images/placeholders/face-9.svg', NULL, 'Demo creator from Gorakhpur. Local collabs, honest reviews.', 9, 0, NULL, NULL, NULL, 'Hindi, English', 58000, 4.40, 150000, 4.20, 11, 110, 92.00, 80, 78, 'active', NULL, NULL, 0, NULL, 0, NULL, 0, NULL, 0, 0, 0, NULL, 'en', 'system', NULL, 'APA2TENI', NULL, NULL, NULL, NULL, NULL, '2026-11-25 07:31:00', '2026-11-25 07:31:00', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(10, '01M89CQ3ZW93GHQADDVN0NYZ16', 'Priya Nair', 'priya.home', 'priya.home@demo.kuyoto.test', NULL, '$2y$12$73xjQ8V5FkA5FxLaeyXCje.dWvd86DIe5oiggk2ChpYzbTh3pqpCW', '2026-11-25 07:31:00', NULL, 'images/placeholders/face-10.svg', NULL, 'Demo creator from Kochi. Local collabs, honest reviews.', 103, 0, NULL, NULL, NULL, 'Hindi, English', 39000, 5.20, 110000, 4.30, 12, 120, 93.00, 80, 79, 'active', NULL, NULL, 1, '2026-11-25 07:31:00', 0, NULL, 0, NULL, 0, 0, 0, NULL, 'en', 'system', NULL, 'ZO0UAHYC', NULL, NULL, NULL, NULL, NULL, '2026-11-25 07:31:00', '2026-11-25 07:31:00', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(11, '01M89CQ46ZG4YADWPGDPRN0DV2', 'Dev Chauhan', 'dev.rides', 'dev.rides@demo.kuyoto.test', NULL, '$2y$12$Ww2lrBYJDipzyRRs/GuBOuefwPXUucMutMAnWIdrfmrt5km/xBc.a', '2026-11-25 07:31:00', NULL, 'images/placeholders/face-11.svg', NULL, 'Demo creator from Dehradun. Local collabs, honest reviews.', 88, 0, NULL, NULL, NULL, 'Hindi, English', 45000, 2.00, 130000, 4.40, 13, 130, 94.00, 80, 80, 'active', NULL, NULL, 0, NULL, 0, NULL, 0, NULL, 0, 0, 0, NULL, 'en', 'system', NULL, 'FOMKWW1D', NULL, NULL, NULL, NULL, NULL, '2026-11-25 07:31:00', '2026-11-25 07:31:00', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(12, '01M89CQ4DGF4GMEMK2MH10XTBQ', 'Neha Pandey', 'neha.mom', 'neha.mom@demo.kuyoto.test', NULL, '$2y$12$MtqeXn2TpxA/rOhAVJP9D.wsFxF6kCv9HxKUdUK4YoSDHX1CyT7Le', '2026-11-25 07:31:00', NULL, 'images/placeholders/face-12.svg', NULL, 'Demo creator from Ayodhya. Local collabs, honest reviews.', 12, 0, NULL, NULL, NULL, 'Hindi, English', 18000, 2.80, 50000, 4.50, 14, 140, 95.00, 80, 81, 'active', NULL, NULL, 0, NULL, 0, NULL, 0, NULL, 0, 0, 0, NULL, 'en', 'system', NULL, 'TDG2YUYH', NULL, NULL, NULL, NULL, NULL, '2026-11-25 07:31:00', '2026-11-25 07:31:00', NULL, 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `influencer_cities`
--

DROP TABLE IF EXISTS `influencer_cities`;
CREATE TABLE IF NOT EXISTS `influencer_cities` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `location_id` bigint UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `influencer_cities_influencer_id_location_id_unique` (`influencer_id`,`location_id`),
  KEY `influencer_cities_location_id_foreign` (`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `number` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoiceable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoiceable_id` bigint UNSIGNED NOT NULL,
  `billed_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `billed_id` bigint UNSIGNED NOT NULL,
  `seller_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `seller_gstin` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `buyer_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `buyer_gstin` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lines` json NOT NULL,
  `subtotal` int UNSIGNED NOT NULL,
  `tax` int UNSIGNED NOT NULL,
  `total` int UNSIGNED NOT NULL,
  `pdf_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `issued_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_number_unique` (`number`),
  KEY `invoices_invoiceable_type_invoiceable_id_index` (`invoiceable_type`,`invoiceable_id`),
  KEY `invoices_billed_type_billed_id_index` (`billed_type`,`billed_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ledger_entries`
--

DROP TABLE IF EXISTS `ledger_entries`;
CREATE TABLE IF NOT EXISTS `ledger_entries` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `txn_id` varchar(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `debit` int UNSIGNED NOT NULL DEFAULT '0',
  `credit` int UNSIGNED NOT NULL DEFAULT '0',
  `reference_type` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint UNSIGNED DEFAULT NULL,
  `memo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ledger_entries_txn_id_index` (`txn_id`),
  KEY `ledger_entries_account_index` (`account`),
  KEY `ledger_entries_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lessons`
--

DROP TABLE IF EXISTS `lessons`;
CREATE TABLE IF NOT EXISTS `lessons` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` json NOT NULL,
  `summary` json DEFAULT NULL,
  `body` json DEFAULT NULL,
  `video_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `audience` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'creator',
  `minutes` smallint UNSIGNED NOT NULL DEFAULT '3',
  `sort` smallint UNSIGNED NOT NULL DEFAULT '0',
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lessons_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lessons`
--

INSERT INTO `lessons` (`id`, `slug`, `title`, `summary`, `body`, `video_url`, `audience`, `minutes`, `sort`, `is_published`, `created_at`, `updated_at`) VALUES
(1, 'first-booking', '{\"en\": \"How to get your first booking\"}', '{\"en\": \"Five things that make brands pick you.\"}', '{\"en\": \"<ol><li><strong>Clear face photo</strong> — good light, no text.</li><li><strong>3 work samples</strong> from local shops, even unpaid ones.</li><li><strong>Honest starting price</strong> — start low, raise after 5 reviews.</li><li><strong>Reply within an hour</strong> to earn the Fast responder badge.</li><li><strong>Share your Kuyoto link</strong> in your Instagram bio.</li></ol>\"}', NULL, 'creator', 2, 0, 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(2, 'pricing-yourself', '{\"en\": \"What should I charge?\"}', '{\"en\": \"A simple way to set your rate.\"}', '{\"en\": \"<p>Look at the suggestion on the Rates page — it shows what creators with similar followers in your city charge. Price a reel at roughly 3× a story. Add a rush fee instead of saying no to urgent work.</p>\"}', NULL, 'creator', 2, 1, 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(3, 'safe-payments', '{\"en\": \"How payments stay safe\"}', '{\"en\": \"Why you should never take a deal off Kuyoto.\"}', '{\"en\": \"<p>The brand pays before you start. The money is held and released to you when they approve — or automatically after the approval window. If a brand asks you to deal on WhatsApp, you lose this protection.</p>\"}', NULL, 'creator', 2, 2, 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(4, 'write-a-brief', '{\"en\": \"How to write a brief creators love\"}', '{\"en\": \"Three lines are enough.\"}', '{\"en\": \"<ol><li>What you sell and what is special about it.</li><li>What the video must show (shop front, price, offer).</li><li>The date you need it by.</li></ol><p>Keep the script loose — creators know what their followers like.</p>\"}', NULL, 'brand', 2, 3, 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(5, 'pick-a-creator', '{\"en\": \"Choosing the right creator\"}', '{\"en\": \"Followers are not everything.\"}', '{\"en\": \"<p>For a local shop, a creator with 8,000 followers in your own city beats one with 2 lakh spread across India. Check where their audience lives, their past work and their reply time.</p>\"}', NULL, 'brand', 2, 4, 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58');

-- --------------------------------------------------------

--
-- Table structure for table `lesson_progress`
--

DROP TABLE IF EXISTS `lesson_progress`;
CREATE TABLE IF NOT EXISTS `lesson_progress` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `lesson_id` bigint UNSIGNED NOT NULL,
  `learner_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `learner_id` bigint UNSIGNED NOT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lesson_progress_lesson_id_learner_type_learner_id_unique` (`lesson_id`,`learner_type`,`learner_id`),
  KEY `lesson_progress_learner_type_learner_id_index` (`learner_type`,`learner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `link_conversions`
--

DROP TABLE IF EXISTS `link_conversions`;
CREATE TABLE IF NOT EXISTS `link_conversions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `tracked_link_id` bigint UNSIGNED NOT NULL,
  `order_ref` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` bigint UNSIGNED NOT NULL DEFAULT '0',
  `commission` bigint UNSIGNED NOT NULL DEFAULT '0',
  `status` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'due',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `link_conversions_tracked_link_id_order_ref_unique` (`tracked_link_id`,`order_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

DROP TABLE IF EXISTS `locations`;
CREATE TABLE IF NOT EXISTS `locations` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` bigint UNSIGNED DEFAULT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name_hi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pincode` varchar(6) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lat` decimal(10,7) DEFAULT NULL,
  `lng` decimal(10,7) DEFAULT NULL,
  `tier` tinyint UNSIGNED DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT '1',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `suggested_by_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `suggested_by_id` bigint UNSIGNED DEFAULT NULL,
  `creators_count` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `is_live` tinyint(1) NOT NULL DEFAULT '1',
  `votes_count` int UNSIGNED NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `locations_parent_id_slug_unique` (`parent_id`,`slug`),
  KEY `locations_type_is_approved_creators_count_index` (`type`,`is_approved`,`creators_count`),
  KEY `locations_type_index` (`type`),
  KEY `locations_slug_index` (`slug`),
  KEY `locations_pincode_index` (`pincode`),
  KEY `locations_is_approved_index` (`is_approved`),
  KEY `locations_lat_lng_index` (`lat`,`lng`),
  KEY `locations_is_live_index` (`is_live`)
) ENGINE=InnoDB AUTO_INCREMENT=116 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`id`, `parent_id`, `type`, `name`, `name_hi`, `slug`, `pincode`, `lat`, `lng`, `tier`, `is_approved`, `is_featured`, `suggested_by_type`, `suggested_by_id`, `creators_count`, `created_at`, `updated_at`, `is_live`, `votes_count`) VALUES
(1, NULL, 'state', 'Uttar Pradesh', 'उत्तर प्रदेश', 'uttar-pradesh', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(2, 1, 'city', 'Lucknow', 'लखनऊ', 'lucknow', NULL, 26.8467000, 80.9462000, 2, 1, 1, NULL, NULL, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(3, 1, 'city', 'Varanasi', 'वाराणसी', 'varanasi', NULL, 25.3176000, 82.9739000, 2, 1, 1, NULL, NULL, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(4, 1, 'city', 'Prayagraj', 'प्रयागराज', 'prayagraj', NULL, 25.4358000, 81.8463000, 2, 1, 1, NULL, NULL, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(5, 1, 'city', 'Kanpur', 'कानपुर', 'kanpur', NULL, 26.4499000, 80.3319000, 2, 1, 1, NULL, NULL, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(6, 1, 'city', 'Agra', 'आगरा', 'agra', NULL, 27.1767000, 78.0081000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(7, 1, 'city', 'Noida', NULL, 'noida', NULL, 28.5355000, 77.3910000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(8, 1, 'city', 'Ghaziabad', NULL, 'ghaziabad', NULL, 28.6692000, 77.4538000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(9, 1, 'city', 'Gorakhpur', 'गोरखपुर', 'gorakhpur', NULL, 26.7606000, 83.3732000, 3, 1, 0, NULL, NULL, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(10, 1, 'city', 'Meerut', NULL, 'meerut', NULL, 28.9845000, 77.7064000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(11, 1, 'city', 'Bareilly', NULL, 'bareilly', NULL, 28.3670000, 79.4304000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(12, 1, 'city', 'Ayodhya', 'अयोध्या', 'ayodhya', NULL, 26.7922000, 82.1998000, 3, 1, 0, NULL, NULL, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(13, 1, 'city', 'Aligarh', NULL, 'aligarh', NULL, 27.8974000, 78.0880000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(14, 1, 'city', 'Jhansi', NULL, 'jhansi', NULL, 25.4484000, 78.5685000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(15, 1, 'city', 'Mathura', NULL, 'mathura', NULL, 27.4924000, 77.6737000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(16, 1, 'city', 'Mirzapur', NULL, 'mirzapur', NULL, 25.1337000, 82.5644000, 4, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(17, 1, 'city', 'Azamgarh', NULL, 'azamgarh', NULL, 26.0739000, 83.1859000, 4, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(18, 1, 'city', 'Ballia', NULL, 'ballia', NULL, 25.7584000, 84.1487000, 4, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(19, 1, 'city', 'Jaunpur', NULL, 'jaunpur', NULL, 25.7464000, 82.6837000, 4, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(20, NULL, 'state', 'Bihar', 'बिहार', 'bihar', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(21, 20, 'city', 'Patna', 'पटना', 'patna', NULL, 25.5941000, 85.1376000, 2, 1, 1, NULL, NULL, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(22, 20, 'city', 'Gaya', NULL, 'gaya', NULL, 24.7914000, 85.0002000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(23, 20, 'city', 'Muzaffarpur', NULL, 'muzaffarpur', NULL, 26.1209000, 85.3647000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(24, 20, 'city', 'Bhagalpur', NULL, 'bhagalpur', NULL, 25.2425000, 86.9842000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(25, 20, 'city', 'Darbhanga', NULL, 'darbhanga', NULL, 26.1542000, 85.8918000, 4, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(26, 20, 'city', 'Purnia', NULL, 'purnia', NULL, 25.7771000, 87.4753000, 4, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(27, NULL, 'state', 'Madhya Pradesh', NULL, 'madhya-pradesh', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(28, 27, 'city', 'Indore', 'इंदौर', 'indore', NULL, 22.7196000, 75.8577000, 2, 1, 1, NULL, NULL, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(29, 27, 'city', 'Bhopal', 'भोपाल', 'bhopal', NULL, 23.2599000, 77.4126000, 2, 1, 0, NULL, NULL, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(30, 27, 'city', 'Jabalpur', NULL, 'jabalpur', NULL, 23.1815000, 79.9864000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(31, 27, 'city', 'Gwalior', NULL, 'gwalior', NULL, 26.2183000, 78.1828000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(32, 27, 'city', 'Ujjain', NULL, 'ujjain', NULL, 23.1765000, 75.7885000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(33, 27, 'city', 'Rewa', NULL, 'rewa', NULL, 24.5362000, 81.3037000, 4, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(34, NULL, 'state', 'Rajasthan', NULL, 'rajasthan', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(35, 34, 'city', 'Jaipur', 'जयपुर', 'jaipur', NULL, 26.9124000, 75.7873000, 2, 1, 1, NULL, NULL, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(36, 34, 'city', 'Jodhpur', NULL, 'jodhpur', NULL, 26.2389000, 73.0243000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(37, 34, 'city', 'Udaipur', NULL, 'udaipur', NULL, 24.5854000, 73.7125000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(38, 34, 'city', 'Kota', NULL, 'kota', NULL, 25.2138000, 75.8648000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(39, 34, 'city', 'Ajmer', NULL, 'ajmer', NULL, 26.4499000, 74.6399000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(40, 34, 'city', 'Bikaner', NULL, 'bikaner', NULL, 28.0229000, 73.3119000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(41, NULL, 'state', 'Maharashtra', NULL, 'maharashtra', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(42, 41, 'city', 'Mumbai', 'मुंबई', 'mumbai', NULL, 19.0760000, 72.8777000, 1, 1, 1, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(43, 41, 'city', 'Pune', NULL, 'pune', NULL, 18.5204000, 73.8567000, 1, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(44, 41, 'city', 'Nagpur', NULL, 'nagpur', NULL, 21.1458000, 79.0882000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(45, 41, 'city', 'Nashik', NULL, 'nashik', NULL, 19.9975000, 73.7898000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(46, 41, 'city', 'Aurangabad', NULL, 'aurangabad', NULL, 19.8762000, 75.3433000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(47, 41, 'city', 'Kolhapur', NULL, 'kolhapur', NULL, 16.7050000, 74.2433000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(48, NULL, 'state', 'Delhi', NULL, 'delhi', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(49, 48, 'city', 'New Delhi', 'नई दिल्ली', 'new-delhi', NULL, 28.6139000, 77.2090000, 1, 1, 1, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(50, NULL, 'state', 'Haryana', NULL, 'haryana', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(51, 50, 'city', 'Gurugram', NULL, 'gurugram', NULL, 28.4595000, 77.0266000, 1, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(52, 50, 'city', 'Faridabad', NULL, 'faridabad', NULL, 28.4089000, 77.3178000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(53, 50, 'city', 'Panipat', NULL, 'panipat', NULL, 29.3909000, 76.9635000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(54, 50, 'city', 'Rohtak', NULL, 'rohtak', NULL, 28.8955000, 76.6066000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(55, NULL, 'state', 'Karnataka', NULL, 'karnataka', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(56, 55, 'city', 'Bengaluru', NULL, 'bengaluru', NULL, 12.9716000, 77.5946000, 1, 1, 1, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(57, 55, 'city', 'Mysuru', NULL, 'mysuru', NULL, 12.2958000, 76.6394000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(58, 55, 'city', 'Mangaluru', NULL, 'mangaluru', NULL, 12.9141000, 74.8560000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(59, 55, 'city', 'Hubballi', NULL, 'hubballi', NULL, 15.3647000, 75.1240000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(60, NULL, 'state', 'Tamil Nadu', NULL, 'tamil-nadu', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(61, 60, 'city', 'Chennai', NULL, 'chennai', NULL, 13.0827000, 80.2707000, 1, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(62, 60, 'city', 'Coimbatore', NULL, 'coimbatore', NULL, 11.0168000, 76.9558000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(63, 60, 'city', 'Madurai', NULL, 'madurai', NULL, 9.9252000, 78.1198000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(64, 60, 'city', 'Tiruchirappalli', NULL, 'tiruchirappalli', NULL, 10.7905000, 78.7047000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(65, NULL, 'state', 'Telangana', NULL, 'telangana', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(66, 65, 'city', 'Hyderabad', NULL, 'hyderabad', NULL, 17.3850000, 78.4867000, 1, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(67, 65, 'city', 'Warangal', NULL, 'warangal', NULL, 17.9689000, 79.5941000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(68, NULL, 'state', 'Andhra Pradesh', NULL, 'andhra-pradesh', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(69, 68, 'city', 'Visakhapatnam', NULL, 'visakhapatnam', NULL, 17.6868000, 83.2185000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(70, 68, 'city', 'Vijayawada', NULL, 'vijayawada', NULL, 16.5062000, 80.6480000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(71, 68, 'city', 'Tirupati', NULL, 'tirupati', NULL, 13.6288000, 79.4192000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(72, NULL, 'state', 'West Bengal', NULL, 'west-bengal', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(73, 72, 'city', 'Kolkata', 'कोलकाता', 'kolkata', NULL, 22.5726000, 88.3639000, 1, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(74, 72, 'city', 'Siliguri', NULL, 'siliguri', NULL, 26.7271000, 88.3953000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(75, 72, 'city', 'Durgapur', NULL, 'durgapur', NULL, 23.5204000, 87.3119000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(76, NULL, 'state', 'Gujarat', NULL, 'gujarat', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(77, 76, 'city', 'Ahmedabad', NULL, 'ahmedabad', NULL, 23.0225000, 72.5714000, 1, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(78, 76, 'city', 'Surat', NULL, 'surat', NULL, 21.1702000, 72.8311000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(79, 76, 'city', 'Vadodara', NULL, 'vadodara', NULL, 22.3072000, 73.1812000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(80, 76, 'city', 'Rajkot', NULL, 'rajkot', NULL, 22.3039000, 70.8022000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(81, NULL, 'state', 'Punjab', NULL, 'punjab', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(82, 81, 'city', 'Ludhiana', NULL, 'ludhiana', NULL, 30.9010000, 75.8573000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(83, 81, 'city', 'Amritsar', NULL, 'amritsar', NULL, 31.6340000, 74.8723000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(84, 81, 'city', 'Jalandhar', NULL, 'jalandhar', NULL, 31.3260000, 75.5762000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(85, NULL, 'state', 'Chandigarh', NULL, 'chandigarh', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(86, 85, 'city', 'Chandigarh', NULL, 'chandigarh', NULL, 30.7333000, 76.7794000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(87, NULL, 'state', 'Uttarakhand', NULL, 'uttarakhand', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(88, 87, 'city', 'Dehradun', NULL, 'dehradun', NULL, 30.3165000, 78.0322000, 2, 1, 0, NULL, NULL, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(89, 87, 'city', 'Haridwar', NULL, 'haridwar', NULL, 29.9457000, 78.1642000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(90, 87, 'city', 'Rishikesh', NULL, 'rishikesh', NULL, 30.0869000, 78.2676000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(91, 87, 'city', 'Haldwani', NULL, 'haldwani', NULL, 29.2183000, 79.5130000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(92, NULL, 'state', 'Jharkhand', NULL, 'jharkhand', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(93, 92, 'city', 'Ranchi', NULL, 'ranchi', NULL, 23.3441000, 85.3096000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(94, 92, 'city', 'Jamshedpur', NULL, 'jamshedpur', NULL, 22.8046000, 86.2029000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(95, 92, 'city', 'Dhanbad', NULL, 'dhanbad', NULL, 23.7957000, 86.4304000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(96, NULL, 'state', 'Chhattisgarh', NULL, 'chhattisgarh', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(97, 96, 'city', 'Raipur', NULL, 'raipur', NULL, 21.2514000, 81.6296000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(98, 96, 'city', 'Bilaspur', NULL, 'bilaspur', NULL, 22.0797000, 82.1409000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(99, NULL, 'state', 'Odisha', NULL, 'odisha', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(100, 99, 'city', 'Bhubaneswar', NULL, 'bhubaneswar', NULL, 20.2961000, 85.8245000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(101, 99, 'city', 'Cuttack', NULL, 'cuttack', NULL, 20.4625000, 85.8830000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(102, NULL, 'state', 'Kerala', NULL, 'kerala', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(103, 102, 'city', 'Kochi', NULL, 'kochi', NULL, 9.9312000, 76.2673000, 2, 1, 0, NULL, NULL, 1, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(104, 102, 'city', 'Thiruvananthapuram', NULL, 'thiruvananthapuram', NULL, 8.5241000, 76.9366000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(105, 102, 'city', 'Kozhikode', NULL, 'kozhikode', NULL, 11.2588000, 75.7804000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(106, NULL, 'state', 'Assam', NULL, 'assam', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(107, 106, 'city', 'Guwahati', NULL, 'guwahati', NULL, 26.1445000, 91.7362000, 2, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(108, NULL, 'state', 'Himachal Pradesh', NULL, 'himachal-pradesh', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(109, 108, 'city', 'Shimla', NULL, 'shimla', NULL, 31.1048000, 77.1734000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(110, 108, 'city', 'Manali', NULL, 'manali', NULL, 32.2432000, 77.1892000, 4, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(111, NULL, 'state', 'Jammu & Kashmir', NULL, 'jammu-kashmir', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(112, 111, 'city', 'Srinagar', NULL, 'srinagar', NULL, 34.0837000, 74.7973000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(113, 111, 'city', 'Jammu', NULL, 'jammu', NULL, 32.7266000, 74.8570000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(114, NULL, 'state', 'Goa', NULL, 'goa', NULL, NULL, NULL, NULL, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0),
(115, 114, 'city', 'Panaji', NULL, 'panaji', NULL, 15.4909000, 73.8278000, 3, 1, 0, NULL, NULL, 0, '2026-11-25 07:30:57', '2026-11-25 07:31:01', 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `media`
--

DROP TABLE IF EXISTS `media`;
CREATE TABLE IF NOT EXISTS `media` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `disk` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'public',
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` int UNSIGNED NOT NULL,
  `width` int UNSIGNED DEFAULT NULL,
  `height` int UNSIGNED DEFAULT NULL,
  `alt` json DEFAULT NULL,
  `folder` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cms',
  `uploaded_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `media_folder_index` (`folder`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `media_kits`
--

DROP TABLE IF EXISTS `media_kits`;
CREATE TABLE IF NOT EXISTS `media_kits` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `headline` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sections` json DEFAULT NULL,
  `accent` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT '1',
  `views` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `media_kits_slug_unique` (`slug`),
  KEY `media_kits_influencer_id_foreign` (`influencer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `menus`
--

DROP TABLE IF EXISTS `menus`;
CREATE TABLE IF NOT EXISTS `menus` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `location` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `menus_location_unique` (`location`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menus`
--

INSERT INTO `menus` (`id`, `location`, `name`, `title`, `created_at`, `updated_at`) VALUES
(1, 'header', 'Header', NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(2, 'header_cta', 'Header button', NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(3, 'mobile_tabs', 'Mobile bottom tabs', NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(4, 'footer_1', 'Footer — Brands', '{\"en\": \"Brands\", \"hi\": \"ब्रांड्स\"}', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(5, 'footer_2', 'Footer — Creators', '{\"en\": \"Creators\", \"hi\": \"क्रिएटर्स\"}', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(6, 'footer_3', 'Footer — Company', '{\"en\": \"Company\", \"hi\": \"कंपनी\"}', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(7, 'footer_legal', 'Footer — Legal', NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57');

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

DROP TABLE IF EXISTS `menu_items`;
CREATE TABLE IF NOT EXISTS `menu_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `menu_id` bigint UNSIGNED NOT NULL,
  `parent_id` bigint UNSIGNED DEFAULT NULL,
  `label` json NOT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `badge` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_tab` tinyint(1) NOT NULL DEFAULT '0',
  `is_visible` tinyint(1) NOT NULL DEFAULT '1',
  `sort` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `menu_items_menu_id_foreign` (`menu_id`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `menu_items`
--

INSERT INTO `menu_items` (`id`, `menu_id`, `parent_id`, `label`, `url`, `icon`, `badge`, `new_tab`, `is_visible`, `sort`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, '{\"en\": \"Find creators\", \"hi\": \"हमारे क्रिएटर्स\"}', '/creators', NULL, NULL, 0, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(2, 1, NULL, '{\"en\": \"For brands\", \"hi\": \"ब्रांड्स के लिए\"}', '/for-brands', NULL, NULL, 0, 1, 1, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(3, 1, NULL, '{\"en\": \"For creators\", \"hi\": \"क्रिएटर्स के लिए\"}', '/for-creators', NULL, NULL, 0, 1, 2, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(4, 1, NULL, '{\"en\": \"Pricing\", \"hi\": \"कीमतें\"}', '/pricing', NULL, NULL, 0, 1, 3, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(5, 1, NULL, '{\"en\": \"Blog\", \"hi\": \"ब्लॉग\"}', '/blog', NULL, NULL, 0, 1, 4, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(6, 2, NULL, '{\"en\": \"Join as creator\", \"hi\": \"क्रिएटर बनें\"}', '/creator/register', NULL, NULL, 0, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(7, 3, NULL, '{\"en\": \"Home\", \"hi\": \"होम\"}', '/', 'house', NULL, 0, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(8, 3, NULL, '{\"en\": \"Search\", \"hi\": \"खोजें\"}', '/creators', 'magnifying-glass', NULL, 0, 1, 1, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(9, 3, NULL, '{\"en\": \"Brands\", \"hi\": \"ब्रांड्स\"}', '/for-brands', 'store', NULL, 0, 1, 2, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(10, 3, NULL, '{\"en\": \"Join\", \"hi\": \"जुड़ें\"}', '/creator/register', 'user-plus', NULL, 0, 1, 3, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(11, 4, NULL, '{\"en\": \"Find creators\", \"hi\": \"क्रिएटर खोजें\"}', '/creators', NULL, NULL, 0, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(12, 4, NULL, '{\"en\": \"How it works\", \"hi\": \"कैसे काम करता है\"}', '/for-brands', NULL, NULL, 0, 1, 1, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(13, 4, NULL, '{\"en\": \"Pricing\", \"hi\": \"कीमतें\"}', '/pricing', NULL, NULL, 0, 1, 2, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(14, 4, NULL, '{\"en\": \"Brand login\", \"hi\": \"ब्रांड लॉग इन\"}', '/login', NULL, NULL, 0, 1, 3, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(15, 5, NULL, '{\"en\": \"Become a creator\", \"hi\": \"क्रिएटर बनें\"}', '/creator/register', NULL, NULL, 0, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(16, 5, NULL, '{\"en\": \"Earnings calculator\", \"hi\": \"कमाई कैलकुलेटर\"}', '/for-creators', NULL, NULL, 0, 1, 1, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(17, 5, NULL, '{\"en\": \"Creator login\", \"hi\": \"क्रिएटर लॉग इन\"}', '/creator/login', NULL, NULL, 0, 1, 2, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(18, 6, NULL, '{\"en\": \"About\", \"hi\": \"हमारे बारे में\"}', '/about', NULL, NULL, 0, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(19, 6, NULL, '{\"en\": \"Blog\", \"hi\": \"ब्लॉग\"}', '/blog', NULL, NULL, 0, 1, 1, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(20, 6, NULL, '{\"en\": \"Help centre\", \"hi\": \"हेल्प सेंटर\"}', '/help', NULL, NULL, 0, 1, 2, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(21, 6, NULL, '{\"en\": \"Contact\", \"hi\": \"संपर्क\"}', '/contact', NULL, NULL, 0, 1, 3, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(22, 7, NULL, '{\"en\": \"Terms\", \"hi\": \"नियम\"}', '/terms', NULL, NULL, 0, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(23, 7, NULL, '{\"en\": \"Privacy\", \"hi\": \"प्राइवेसी\"}', '/privacy', NULL, NULL, 0, 1, 1, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(24, 7, NULL, '{\"en\": \"Refunds\", \"hi\": \"रिफंड\"}', '/refund-policy', NULL, NULL, 0, 1, 2, '2026-11-25 07:30:57', '2026-11-25 07:30:57');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
CREATE TABLE IF NOT EXISTS `messages` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `conversation_id` bigint UNSIGNED NOT NULL,
  `sender_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sender_id` bigint UNSIGNED NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci,
  `attachment_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_flagged` tinyint(1) NOT NULL DEFAULT '0',
  `flag_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `messages_conversation_id_id_index` (`conversation_id`,`id`),
  KEY `msg_conv_idx` (`conversation_id`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mgmt_content_items`
--

DROP TABLE IF EXISTS `mgmt_content_items`;
CREATE TABLE IF NOT EXISTS `mgmt_content_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `platform` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `format` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'idea',
  `due_at` timestamp NULL DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `link` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `mgmt_content_items_influencer_id_foreign` (`influencer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mgmt_deals`
--

DROP TABLE IF EXISTS `mgmt_deals`;
CREATE TABLE IF NOT EXISTS `mgmt_deals` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `brand_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` int UNSIGNED NOT NULL DEFAULT '0',
  `stage` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'lead',
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'outside',
  `booking_id` bigint UNSIGNED DEFAULT NULL,
  `next_follow_up` date DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `mgmt_deals_influencer_id_foreign` (`influencer_id`),
  KEY `mgmt_deals_booking_id_foreign` (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mgmt_invoices`
--

DROP TABLE IF EXISTS `mgmt_invoices`;
CREATE TABLE IF NOT EXISTS `mgmt_invoices` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `number` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `client_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `client_gstin` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `client_address` text COLLATE utf8mb4_unicode_ci,
  `items` json NOT NULL,
  `subtotal` int UNSIGNED NOT NULL DEFAULT '0',
  `tax_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `tax` int UNSIGNED NOT NULL DEFAULT '0',
  `total` int UNSIGNED NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `due_date` date DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `mgmt_invoices_influencer_id_foreign` (`influencer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mgmt_ledger_items`
--

DROP TABLE IF EXISTS `mgmt_ledger_items`;
CREATE TABLE IF NOT EXISTS `mgmt_ledger_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `kind` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` int UNSIGNED NOT NULL,
  `occurred_on` date NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `mgmt_ledger_items_influencer_id_foreign` (`influencer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mgmt_tasks`
--

DROP TABLE IF EXISTS `mgmt_tasks`;
CREATE TABLE IF NOT EXISTS `mgmt_tasks` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `due_at` timestamp NULL DEFAULT NULL,
  `done_at` timestamp NULL DEFAULT NULL,
  `remind` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `mgmt_tasks_influencer_id_foreign` (`influencer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=113 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_core_framework_tables', 1),
(2, '0001_01_01_000100_create_permission_tables', 1),
(3, '2026_01_01_000010_create_locations_table', 1),
(4, '2026_01_01_000020_create_categories_table', 1),
(5, '2026_01_01_000030_create_users_table', 1),
(6, '2026_01_01_000040_create_influencers_table', 1),
(7, '2026_01_01_000050_create_category_influencer_table', 1),
(8, '2026_01_01_000060_create_influencer_cities_table', 1),
(9, '2026_01_01_000070_create_admins_table', 1),
(10, '2026_01_01_000080_create_admin_logins_table', 1),
(11, '2026_01_01_000090_create_social_accounts_table', 1),
(12, '2026_01_01_000100_create_audience_insights_table', 1),
(13, '2026_01_01_000110_create_portfolios_table', 1),
(14, '2026_01_01_000120_create_rate_cards_table', 1),
(15, '2026_01_01_000130_create_rate_card_extras_table', 1),
(16, '2026_01_01_000140_create_availability_blocks_table', 1),
(17, '2026_01_01_000150_create_verifications_table', 1),
(18, '2026_01_01_000160_create_otp_codes_table', 1),
(19, '2026_01_01_000170_create_campaigns_table', 1),
(20, '2026_01_01_000180_create_campaign_applications_table', 1),
(21, '2026_01_01_000190_create_bookings_table', 1),
(22, '2026_01_01_000200_create_booking_financials_table', 1),
(23, '2026_01_01_000210_create_booking_unlocks_table', 1),
(24, '2026_01_01_000220_create_booking_events_table', 1),
(25, '2026_01_01_000230_create_deliverables_table', 1),
(26, '2026_01_01_000240_create_reviews_table', 1),
(27, '2026_01_01_000250_create_disputes_table', 1),
(28, '2026_01_01_000260_create_dispute_evidence_table', 1),
(29, '2026_01_01_000270_create_reports_table', 1),
(30, '2026_01_01_000280_create_strikes_table', 1),
(31, '2026_01_01_000290_create_appeals_table', 1),
(32, '2026_01_01_000300_create_blacklist_table', 1),
(33, '2026_01_01_000310_create_wallets_table', 1),
(34, '2026_01_01_000320_create_wallet_transactions_table', 1),
(35, '2026_01_01_000330_create_payments_table', 1),
(36, '2026_01_01_000340_create_refunds_table', 1),
(37, '2026_01_01_000350_create_payout_accounts_table', 1),
(38, '2026_01_01_000360_create_payouts_table', 1),
(39, '2026_01_01_000370_create_ledger_entries_table', 1),
(40, '2026_01_01_000380_create_invoices_table', 1),
(41, '2026_01_01_000390_create_commission_rules_table', 1),
(42, '2026_01_01_000400_create_tds_records_table', 1),
(43, '2026_01_01_000410_create_webhook_events_table', 1),
(44, '2026_01_01_000420_create_plans_table', 1),
(45, '2026_01_01_000430_create_plan_entitlements_table', 1),
(46, '2026_01_01_000440_create_subscriptions_table', 1),
(47, '2026_01_01_000450_create_credits_table', 1),
(48, '2026_01_01_000460_create_coupons_table', 1),
(49, '2026_01_01_000470_create_coupon_redemptions_table', 1),
(50, '2026_01_01_000480_create_offers_table', 1),
(51, '2026_01_01_000490_create_referrals_table', 1),
(52, '2026_01_01_000500_create_affiliates_table', 1),
(53, '2026_01_01_000510_create_affiliate_clicks_table', 1),
(54, '2026_01_01_000520_create_affiliate_conversions_table', 1),
(55, '2026_01_01_000530_create_saved_searches_table', 1),
(56, '2026_01_01_000540_create_shortlists_table', 1),
(57, '2026_01_01_000550_create_shortlist_items_table', 1),
(58, '2026_01_01_000560_create_conversations_table', 1),
(59, '2026_01_01_000570_create_messages_table', 1),
(60, '2026_01_01_000580_create_notification_templates_table', 1),
(61, '2026_01_01_000590_create_push_subscriptions_table', 1),
(62, '2026_01_01_000600_create_support_tickets_table', 1),
(63, '2026_01_01_000610_create_ticket_replies_table', 1),
(64, '2026_01_01_000620_create_help_articles_table', 1),
(65, '2026_01_01_000630_create_pages_table', 1),
(66, '2026_01_01_000640_create_page_sections_table', 1),
(67, '2026_01_01_000650_create_page_revisions_table', 1),
(68, '2026_01_01_000660_create_menus_table', 1),
(69, '2026_01_01_000670_create_menu_items_table', 1),
(70, '2026_01_01_000680_create_media_table', 1),
(71, '2026_01_01_000690_create_forms_table', 1),
(72, '2026_01_01_000700_create_form_submissions_table', 1),
(73, '2026_01_01_000710_create_authors_table', 1),
(74, '2026_01_01_000720_create_blog_categories_table', 1),
(75, '2026_01_01_000730_create_blog_tags_table', 1),
(76, '2026_01_01_000740_create_blog_posts_table', 1),
(77, '2026_01_01_000750_create_blog_post_tag_table', 1),
(78, '2026_01_01_000760_create_comments_table', 1),
(79, '2026_01_01_000770_create_sponsored_post_packages_table', 1),
(80, '2026_01_01_000780_create_sponsored_post_orders_table', 1),
(81, '2026_01_01_000790_create_ad_slots_table', 1),
(82, '2026_01_01_000800_create_ads_table', 1),
(83, '2026_01_01_000810_create_ad_stats_daily_table', 1),
(84, '2026_01_01_000820_create_seo_meta_table', 1),
(85, '2026_01_01_000830_create_redirects_table', 1),
(86, '2026_01_01_000840_create_not_found_logs_table', 1),
(87, '2026_01_01_000850_create_translations_table', 1),
(88, '2026_01_01_000860_create_settings_table', 1),
(89, '2026_01_01_000870_create_setting_history_table', 1),
(90, '2026_01_01_000880_create_themes_table', 1),
(91, '2026_01_01_000890_create_waitlist_table', 1),
(92, '2026_01_01_000900_create_api_keys_table', 1),
(93, '2026_01_01_000910_create_webhooks_table', 1),
(94, '2026_01_01_000920_create_webhook_deliveries_table', 1),
(95, '2026_01_01_000930_create_analytics_events_table', 1),
(96, '2026_01_01_000940_create_audit_logs_table', 1),
(97, '2026_01_01_000950_create_tenants_table', 1),
(98, '2026_01_01_000960_create_mgmt_content_items_table', 1),
(99, '2026_01_01_000970_create_mgmt_deals_table', 1),
(100, '2026_01_01_000980_create_mgmt_invoices_table', 1),
(101, '2026_01_01_000990_create_mgmt_ledger_items_table', 1),
(102, '2026_01_01_001000_create_mgmt_tasks_table', 1),
(103, '2026_01_01_001010_create_media_kits_table', 1),
(104, '2026_01_01_001020_create_ai_usage_table', 1),
(105, '2026_02_01_000000_create_api_and_device_tokens', 1),
(106, '2026_02_01_000100_create_growth_feature_tables', 1),
(107, '2026_11_20_000000_add_interests_and_push_fields', 1),
(108, '2026_11_22_000000_v16_geo_security_pricing', 1),
(109, '2026_11_22_000100_v16_trusted_accounts', 1),
(110, '2026_11_22_000200_v16_rank_index', 1),
(111, '2026_11_25_000000_v17_email_logs', 1),
(112, '2026_11_25_000100_v19_showcase', 1);

-- --------------------------------------------------------

--
-- Table structure for table `model_has_permissions`
--

DROP TABLE IF EXISTS `model_has_permissions`;
CREATE TABLE IF NOT EXISTS `model_has_permissions` (
  `permission_id` bigint UNSIGNED NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint UNSIGNED NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `model_has_roles`
--

DROP TABLE IF EXISTS `model_has_roles`;
CREATE TABLE IF NOT EXISTS `model_has_roles` (
  `role_id` bigint UNSIGNED NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint UNSIGNED NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`),
  KEY `notif_unread_idx` (`notifiable_type`,`notifiable_id`,`read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `type`, `notifiable_type`, `notifiable_id`, `data`, `read_at`, `created_at`, `updated_at`) VALUES
('7cb7883a-cb19-4474-ba65-a4c1465844da', 'App\\Notifications\\TemplatedNotification', 'influencer', 2, '{\"event\":\"booking.requested\",\"title\":\"New booking request\",\"body\":\"Raju Chai wala wants to book you for Reel.\",\"url\":\"http:\\/\\/localhost:8000\\/creator\\/bookings\\/01M8HRDQ952MCBM1HGRC059WJ3\"}', NULL, '2026-11-28 13:29:30', '2026-11-28 13:29:30'),
('f9d0a99a-b4e5-4449-9f3b-48f28310f8d4', 'App\\Notifications\\TemplatedNotification', 'user', 3, '{\"event\":\"brand.welcome\",\"title\":\"Welcome to Kuyoto!\",\"body\":\"\",\"url\":\"http:\\/\\/localhost:8000\\/app\\/onboarding\"}', NULL, '2026-11-28 13:24:24', '2026-11-28 13:24:24');

-- --------------------------------------------------------

--
-- Table structure for table `notification_templates`
--

DROP TABLE IF EXISTS `notification_templates`;
CREATE TABLE IF NOT EXISTS `notification_templates` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `channel` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `locale` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_templates_key_channel_locale_unique` (`key`,`channel`,`locale`)
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_templates`
--

INSERT INTO `notification_templates` (`id`, `key`, `channel`, `locale`, `subject`, `body`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'booking.requested', 'push', 'en', 'New booking request', '{brand} wants to book you for {package}.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(2, 'booking.requested', 'email', 'en', 'New booking request from {brand}', 'Hi {name},\n\n{brand} sent you a booking request for {package}. Reply within 48 hours so it doesn\'t expire.\n\n{url}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(3, 'booking.accepted', 'push', 'en', 'Booking accepted', '{creator} accepted — pay to confirm.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(4, 'booking.accepted', 'email', 'en', '{creator} accepted your booking', 'Hi {name},\n\n{creator} accepted your request. Pay now to lock the slot.\n\n{url}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(5, 'booking.countered', 'push', 'en', 'New price offered', '{creator} suggested a new price.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(6, 'booking.rejected', 'push', 'en', 'Request declined', '{creator} couldn’t take this one. Try similar creators.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(7, 'booking.paid', 'push', 'en', 'Booking paid — start work', '{brand} paid. You can start now.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(8, 'booking.paid', 'email', 'en', 'Booking confirmed — start work', 'Hi {name},\n\n{brand} has paid. The money is held safely until they approve your delivery.\n\n{url}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(9, 'booking.payment_received', 'push', 'en', 'Payment received', 'Your payment is held safely until you approve the content.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(10, 'booking.payment_received', 'email', 'en', 'Payment received', 'Hi {name},\n\nWe received your payment of {amount}. It is held safely until you approve the content.\n\n{url}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(11, 'booking.delivered', 'push', 'en', 'Content delivered', '{creator} delivered. Review and approve.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(12, 'booking.delivered', 'email', 'en', '{creator} delivered your content', 'Hi {name},\n\nYour content is ready. Approve it or request changes.\n\n{url}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(13, 'booking.revision', 'push', 'en', 'Changes requested', '{brand} asked for changes.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(14, 'booking.completed', 'push', 'en', 'Booking completed', 'Approved — payment released.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(15, 'booking.completed', 'email', 'en', 'Payment released', 'Hi {name},\n\nThe booking is complete and the payment has been released.\n\n{url}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(16, 'booking.review_prompt', 'push', 'en', 'How did it go?', 'Leave a quick review — it helps others.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(17, 'booking.cancelled', 'push', 'en', 'Booking cancelled', 'A booking was cancelled.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(18, 'booking.disputed', 'push', 'en', 'Dispute opened', 'A dispute was opened. Our team will review it.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(19, 'booking.disputed', 'email', 'en', 'A dispute was opened', 'Hi {name},\n\nA dispute was opened on your booking. Add your evidence here:\n\n{url}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(20, 'payout.requested', 'push', 'en', 'Payout requested', 'We received your payout request for {amount}.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(21, 'payout.paid', 'push', 'en', 'Payout sent', '{amount} is on its way to your account.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(22, 'payout.paid', 'email', 'en', 'Payout sent: {amount}', 'Hi {name},\n\n{amount} has been sent to your account.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(23, 'chat.message', 'push', 'en', 'New message', '{from}: {preview}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(24, 'campaign.invited', 'push', 'en', 'You’re invited to a campaign', '{brand} invited you to “{campaign}”.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(25, 'campaign.application', 'push', 'en', 'New campaign application', '{creator} applied to “{campaign}”.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(26, 'verification.approved', 'push', 'en', 'Verification approved', 'Your {type} verification is approved.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(27, 'verification.rejected', 'push', 'en', 'Verification needs another try', 'Your {type} verification was not approved: {reason}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(28, 'strike.issued', 'push', 'en', 'Account warning', 'You received a strike: {reason}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(29, 'strike.issued', 'email', 'en', 'Account warning', 'Hi {name},\n\nYou received a strike: {reason}\n\nYou can appeal from Account health.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(30, 'appeal.accepted', 'push', 'en', 'Appeal accepted', 'Your appeal was accepted and the strike removed.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(31, 'appeal.rejected', 'push', 'en', 'Appeal update', 'Your appeal was reviewed and not accepted.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(32, 'account.suspended', 'push', 'en', 'Account suspended', 'Your account was suspended: {reason}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(33, 'account.suspended', 'email', 'en', 'Your Kuyoto account was suspended', 'Hi {name},\n\nYour account was suspended: {reason}\n\nReply to appeal.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(34, 'support.replied', 'push', 'en', 'Support replied', 'We replied to your ticket.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(35, 'search.new_matches', 'push', 'en', 'New creators match your search', '{count} new creators match “{search}”.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(36, 'sponsored.published', 'push', 'en', 'Your sponsored post is live', '{url}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(37, 'sponsored.approve', 'push', 'en', 'Sponsored post approved', 'Your sponsored article was approved.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(38, 'sponsored.reject', 'push', 'en', 'Sponsored post update', 'Your sponsored article needs changes: {reason}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(39, 'ads.approved', 'push', 'en', 'Your ad is live', '“{title}” is now running.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(40, 'ads.rejected', 'push', 'en', 'Your ad was not approved', '“{title}”: {reason}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(41, 'plan.activated', 'push', 'en', 'Plan activated', 'You are now on {plan}.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(42, 'booking.advance', 'push', 'en', 'Advance released', '{amount} of “{title}” is now in your wallet.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(43, 'cashback.credited', 'push', 'en', 'Cashback added', '{amount} cashback for “{title}” is in your wallet.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(44, 'tracked.paid', 'push', 'en', 'Sales commission received', '{brand} paid you {amount} sales commission.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(45, 'squad.invited', 'push', 'en', 'Squad invite', '{from} invited you to the squad “{squad}”.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(46, 'draft.submitted', 'push', 'en', 'Draft ready to review', '{creator} shared a draft for “{title}”.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(47, 'draft.reviewed', 'push', 'en', 'Draft reviewed', '{brand} reviewed your draft: {status}.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(48, 'report.request', 'push', 'en', 'Share your results', 'Add views and likes for “{title}” so the brand sees the result.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(49, 'retainer.due', 'push', 'en', 'Monthly package: new booking', 'This month\'s booking for “{title}” is ready.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(50, 'giftcard.received', 'push', 'en', 'You got a gift card', '{amount} gift card code: {code}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(51, 'giftcard.received', 'email', 'en', 'A Kuyoto gift card for you', 'Hi,\n\nYou received a {amount} Kuyoto gift card.\nCode: {code}\n{message}\n\nRedeem: {url}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(52, 'ambassador.reward', 'push', 'en', 'Ambassador reward', '{amount} added for recruiting {creator}.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(53, 'event.ticket', 'push', 'en', 'Your ticket', 'Ticket for “{title}” is confirmed.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(54, 'team.invited', 'push', 'en', 'Team access', 'You were added to {business} on Kuyoto.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(55, 'team.invited', 'email', 'en', 'You were added to {business} on Kuyoto', 'Hi {name},\n\n{business} added you as {role}.\nLog in: {url}\nEmail: {email}\nTemporary password: {password}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(56, 'city.live', 'push', 'en', 'Kuyoto is live in {city}!', 'You voted for {city} — creators there are now bookable.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(57, 'booking.held', 'push', 'en', 'Your request is being checked', 'We review some first requests to keep Kuyoto safe. This usually takes under an hour.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(58, 'interest.new_creator', 'push', 'en', 'New {category} creator in {city}', '{name} just joined Kuyoto — matches what you look for.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(59, 'interest.new_campaign', 'push', 'en', 'New campaign for you', '{brand} is looking for creators: “{title}”.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(60, 'booking.reminder_reply', 'push', 'en', 'Reply to keep this booking', '{brand} is waiting for your answer on {package}.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(61, 'waitlist.invited', 'push', 'en', 'You’re in!', 'Your Kuyoto invite is ready.', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(62, 'waitlist.invited', 'email', 'en', 'Your Kuyoto invite is here', 'Hi {name},\n\nYour spot came up — create your account now:\n\n{url}', 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58');

-- --------------------------------------------------------

--
-- Table structure for table `not_found_logs`
--

DROP TABLE IF EXISTS `not_found_logs`;
CREATE TABLE IF NOT EXISTS `not_found_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hits` int UNSIGNED NOT NULL DEFAULT '1',
  `last_referer` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `not_found_logs_path_unique` (`path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `offers`
--

DROP TABLE IF EXISTS `offers`;
CREATE TABLE IF NOT EXISTS `offers` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `banner_text` json NOT NULL,
  `link` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `audience` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `theme_id` bigint UNSIGNED DEFAULT NULL,
  `starts_at` timestamp NOT NULL,
  `ends_at` timestamp NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `offers_is_active_starts_at_ends_at_index` (`is_active`,`starts_at`,`ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `otp_codes`
--

DROP TABLE IF EXISTS `otp_codes`;
CREATE TABLE IF NOT EXISTS `otp_codes` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `identifier` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purpose` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `expires_at` timestamp NOT NULL,
  `used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `otp_codes_identifier_index` (`identifier`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `otp_codes`
--

INSERT INTO `otp_codes` (`id`, `identifier`, `purpose`, `code_hash`, `attempts`, `expires_at`, `used_at`, `created_at`, `updated_at`) VALUES
(1, '8278734368', 'verify:brand', '$2y$12$KDi5604WhBHyDmga4d.VnOvlGPBRGCpD1mnAnweZCyhh9XE18lC7O', 0, '2026-11-28 13:37:53', '2026-11-28 13:29:30', '2026-11-28 13:27:53', '2026-11-28 13:29:30');

-- --------------------------------------------------------

--
-- Table structure for table `pages`
--

DROP TABLE IF EXISTS `pages`;
CREATE TABLE IF NOT EXISTS `pages` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` json NOT NULL,
  `template` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'default',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `show_in_sitemap` tinyint(1) NOT NULL DEFAULT '1',
  `published_at` timestamp NULL DEFAULT NULL,
  `updated_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pages_slug_unique` (`slug`),
  KEY `pages_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pages`
--

INSERT INTO `pages` (`id`, `slug`, `title`, `template`, `status`, `is_system`, `show_in_sitemap`, `published_at`, `updated_by`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'home', '{\"en\": \"Kuyoto — Find. Book. Go viral.\", \"hi\": \"Kuyoto — खोजो. बुक करो. वायरल हो जाओ.\"}', 'default', 'published', 1, 1, '2026-11-25 07:30:57', NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57', NULL),
(2, 'for-brands', '{\"en\": \"For brands — book local creators\", \"hi\": \"ब्रांड्स के लिए\"}', 'landing', 'published', 0, 1, '2026-11-25 07:30:57', NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57', NULL),
(3, 'for-creators', '{\"en\": \"For creators — get booked by local brands\", \"hi\": \"क्रिएटर्स के लिए\"}', 'landing', 'published', 0, 1, '2026-11-25 07:30:57', NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57', NULL),
(4, 'pricing', '{\"en\": \"Pricing\", \"hi\": \"कीमतें\"}', 'default', 'published', 0, 1, '2026-11-25 07:30:57', NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57', NULL),
(5, 'about', '{\"en\": \"About Kuyoto\", \"hi\": \"हमारे बारे में\"}', 'default', 'published', 0, 1, '2026-11-25 07:30:57', NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57', NULL),
(6, 'contact', '{\"en\": \"Contact us\", \"hi\": \"संपर्क\"}', 'default', 'published', 0, 1, '2026-11-25 07:30:57', NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57', NULL),
(7, 'waitlist', '{\"en\": \"Join the waitlist\", \"hi\": \"वेटलिस्ट\"}', 'waitlist', 'published', 1, 0, '2026-11-25 07:30:57', NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57', NULL),
(8, 'terms', '{\"en\": \"Terms of use\"}', 'legal', 'published', 1, 1, '2026-11-25 07:30:57', NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57', NULL),
(9, 'privacy', '{\"en\": \"Privacy policy\"}', 'legal', 'published', 1, 1, '2026-11-25 07:30:57', NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57', NULL),
(10, 'refund-policy', '{\"en\": \"Refund & cancellation policy\"}', 'legal', 'published', 1, 1, '2026-11-25 07:30:57', NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `page_revisions`
--

DROP TABLE IF EXISTS `page_revisions`;
CREATE TABLE IF NOT EXISTS `page_revisions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `page_id` bigint UNSIGNED NOT NULL,
  `snapshot` json NOT NULL,
  `admin_id` bigint UNSIGNED DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `page_revisions_page_id_foreign` (`page_id`),
  KEY `page_revisions_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `page_sections`
--

DROP TABLE IF EXISTS `page_sections`;
CREATE TABLE IF NOT EXISTS `page_sections` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `page_id` bigint UNSIGNED NOT NULL,
  `type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` json NOT NULL,
  `settings` json DEFAULT NULL,
  `sort` int UNSIGNED NOT NULL DEFAULT '0',
  `is_visible` tinyint(1) NOT NULL DEFAULT '1',
  `visible_from` timestamp NULL DEFAULT NULL,
  `visible_until` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `page_sections_page_id_is_visible_sort_index` (`page_id`,`is_visible`,`sort`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `page_sections`
--

INSERT INTO `page_sections` (`id`, `page_id`, `type`, `label`, `content`, `settings`, `sort`, `is_visible`, `visible_from`, `visible_until`, `created_at`, `updated_at`) VALUES
(1, 1, 'hero_facewall', NULL, '{\"en\": {\"primary_button\": {\"url\": \"/creator/register\", \"label\": \"Join as creator\", \"style\": \"primary\"}, \"secondary_button\": {\"url\": \"/register\", \"label\": \"Join as brand\", \"style\": \"outline\"}}, \"hi\": {\"badge\": \"भारत का लोकल क्रिएटर मार्केटप्लेस\", \"subtitle\": \"अपने शहर के क्रिएटर्स 2 मिनट में बुक करें — सुरक्षित पेमेंट, वेरिफाइड प्रोफाइल, ₹500 से शुरू।\", \"search_button\": \"क्रिएटर खोजें\", \"primary_button\": {\"label\": \"क्रिएटर बनें\"}, \"secondary_button\": {\"label\": \"ब्रांड बनें\"}}}', '{\"animate\": \"none\", \"spacing\": \"none\"}', 0, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(2, 1, 'stats_band', NULL, '{\"en\": []}', '{\"spacing\": \"sm\"}', 1, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(3, 1, 'categories_grid', NULL, '{\"en\": []}', '[]', 2, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(4, 1, 'creators_spotlight', NULL, '{\"en\": []}', '{\"background\": \"surface\"}', 3, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(5, 1, 'ad_slot', NULL, '{\"en\": {\"slot_key\": \"home_banner\"}}', '{\"spacing\": \"sm\"}', 4, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(6, 1, 'how_it_works', NULL, '{\"en\": []}', '[]', 5, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(7, 1, 'audience_split', NULL, '{\"en\": []}', '[]', 6, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(8, 1, 'bento_features', NULL, '{\"en\": []}', '{\"background\": \"soft\"}', 7, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(9, 1, 'cities_marquee', NULL, '{\"en\": []}', '{\"spacing\": \"sm\"}', 8, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(10, 1, 'work_showcase', NULL, '{\"en\": []}', '[]', 9, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(11, 1, 'earning_calculator', NULL, '{\"en\": []}', '{\"background\": \"surface\"}', 10, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(12, 1, 'management_tool', NULL, '{\"en\": []}', '[]', 11, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(13, 1, 'testimonials', NULL, '{\"en\": []}', '{\"background\": \"soft\"}', 12, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(14, 1, 'faq', NULL, '{\"en\": []}', '[]', 13, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(15, 1, 'cta_banner', NULL, '{\"en\": []}', '{\"spacing\": \"lg\"}', 14, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(16, 2, 'hero_split', NULL, '{\"en\": {\"eyebrow\": \"For brands & local business\", \"primary_button\": {\"url\": \"/register\", \"label\": \"Create free account\", \"style\": \"primary\"}, \"secondary_button\": {\"url\": \"/creators\", \"label\": \"Browse creators\", \"style\": \"outline\"}}}', '{\"align\": \"left\"}', 0, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(17, 2, 'stats_band', NULL, '{\"en\": []}', '{\"spacing\": \"sm\"}', 1, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(18, 2, 'how_it_works', NULL, '{\"en\": {\"tab_creator\": \"\"}}', '[]', 2, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(19, 2, 'bento_features', NULL, '{\"en\": []}', '{\"background\": \"soft\"}', 3, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(20, 2, 'comparison_table', NULL, '{\"en\": []}', '[]', 4, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(21, 2, 'pricing_plans', NULL, '{\"en\": {\"audience\": \"brand\"}}', '{\"background\": \"surface\"}', 5, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(22, 2, 'faq', NULL, '{\"en\": []}', '[]', 6, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(23, 2, 'cta_banner', NULL, '{\"en\": {\"title\": \"Your first booking\", \"highlight\": \"today\", \"primary_button\": {\"url\": \"/creators\", \"label\": \"Find creators\", \"style\": \"primary\"}, \"secondary_button\": {\"url\": \"/contact\", \"label\": \"Talk to us\", \"style\": \"outline\"}}}', '[]', 7, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(24, 3, 'hero_split', NULL, '{\"en\": {\"title\": \"Turn followers\", \"points\": [\"Free forever profile\", \"No agency cut\", \"Payout to bank/UPI\"], \"eyebrow\": \"For creators\", \"subtitle\": \"Create a free profile, get direct bookings from local brands, and get paid on time.\", \"highlight\": \"into income\", \"primary_button\": {\"url\": \"/creator/register\", \"label\": \"Join as creator\", \"style\": \"primary\"}, \"secondary_button\": {\"url\": \"#how\", \"label\": \"See how it works\", \"style\": \"outline\"}}}', '{\"align\": \"left\"}', 0, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(25, 3, 'earning_calculator', NULL, '{\"en\": []}', '{\"background\": \"surface\"}', 1, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(26, 3, 'how_it_works', NULL, '{\"en\": []}', '{\"anchor\": \"how\"}', 2, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(27, 3, 'management_tool', NULL, '{\"en\": []}', '{\"background\": \"soft\"}', 3, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(28, 3, 'testimonials', NULL, '{\"en\": []}', '[]', 4, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(29, 3, 'pricing_plans', NULL, '{\"en\": {\"audience\": \"creator\"}}', '{\"background\": \"surface\"}', 5, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(30, 3, 'faq', NULL, '{\"en\": []}', '[]', 6, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(31, 3, 'cta_banner', NULL, '{\"en\": {\"primary_button\": {\"url\": \"/creator/register\", \"label\": \"Create my profile\", \"style\": \"primary\"}, \"secondary_button\": {\"url\": \"/creator/login\", \"label\": \"Log in\", \"style\": \"outline\"}}}', '[]', 7, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(32, 4, 'pricing_plans', NULL, '{\"en\": {\"audience\": \"both\"}}', '[]', 0, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(33, 4, 'comparison_table', NULL, '{\"en\": []}', '{\"background\": \"surface\"}', 1, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(34, 4, 'faq', NULL, '{\"en\": []}', '[]', 2, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(35, 5, 'image_text', NULL, '{\"en\": {\"text\": \"<p>Kuyoto is built for the creators and businesses of small-town and big-city India alike. A salon in Varanasi should be able to book a creator whose followers actually live nearby — in two minutes, with a fair price and safe payment.</p><p>We keep chats and payments on-platform, release money only after the brand approves, and give every booking a GST invoice.</p>\"}}', '[]', 0, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(36, 5, 'stats_band', NULL, '{\"en\": []}', '{\"spacing\": \"sm\"}', 1, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(37, 5, 'cities_marquee', NULL, '{\"en\": []}', '[]', 2, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(38, 5, 'cta_banner', NULL, '{\"en\": []}', '[]', 3, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(39, 6, 'custom_form', NULL, '{\"en\": {\"subtitle\": \"Brand, creator, press or partnership — write to us and we\'ll reply within 1 working day.\"}}', '[]', 0, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(40, 7, 'waitlist_form', NULL, '{\"en\": []}', '{\"spacing\": \"lg\"}', 0, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(41, 8, 'rich_text', NULL, '{\"en\": {\"body\": \"<p><em>Draft template — get this reviewed by a lawyer before launch. Edit in Superadmin → Pages.</em></p><h2>1. Who we are</h2><p>Kuyoto is a marketplace that connects businesses (\\\"Brands\\\") with content creators (\\\"Creators\\\") in India. Kuyoto is not a party to the creative work itself.</p><h2>2. Accounts</h2><p>You must give true details and keep your login safe. One person or business per account.</p><h2>3. Bookings & payments</h2><p>Brands pay the all-inclusive price shown at checkout. Payment is held by our licensed payment partner and released to the Creator after the Brand approves the delivery, or automatically after the approval window.</p><h2>4. Off-platform dealing</h2><p>Sharing contact details to move a deal off Kuyoto is not allowed and may lead to strikes or suspension.</p><h2>5. Content & usage rights</h2><p>Usage rights are as stated on the package. Creators confirm they own or have rights to everything they deliver.</p><h2>6. Disputes</h2><p>Either side can open a dispute before approval. Kuyoto reviews evidence and may release, partially refund or fully refund.</p><h2>7. Liability</h2><p>To the extent allowed by law, Kuyoto\'s liability is limited to the platform fee paid for the booking in question.</p><h2>8. Governing law</h2><p>These terms are governed by the laws of India.</p>\", \"title\": \"Terms of use\"}}', '[]', 0, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(42, 9, 'rich_text', NULL, '{\"en\": {\"body\": \"<p><em>Draft template — get this reviewed by a lawyer before launch. Edit in Superadmin → Pages.</em></p><h2>What we collect</h2><p>Account details (name, email, phone), profile information you choose to publish, booking and payment records, and basic usage analytics.</p><h2>Why</h2><p>To run the marketplace, prevent fraud, process payments and payouts, issue invoices and send you service messages.</p><h2>Who we share with</h2><p>Payment and payout partners, messaging providers (email/SMS/WhatsApp) and cloud hosting — only what they need. We never sell your data.</p><h2>Your choices</h2><p>You can edit or delete your account from Settings. Some records (invoices, tax) are kept as required by law.</p><h2>Contact</h2><p>Write to the support email listed on the Contact page.</p>\", \"title\": \"Privacy policy\"}}', '[]', 0, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(43, 10, 'rich_text', NULL, '{\"en\": {\"body\": \"<p><em>Draft template — get this reviewed by a lawyer before launch. Edit in Superadmin → Pages.</em></p><h2>Before the creator accepts</h2><p>Cancel any time — full refund.</p><h2>After payment, before work starts</h2><p>Full refund of the booking amount.</p><h2>After work has started</h2><p>A partial refund as set in the booking policy shown at checkout.</p><h2>Disputes</h2><p>If the delivery does not match the brief, open a dispute before approving. Our team decides within 5 working days.</p><h2>Refund timeline</h2><p>Refunds go back to the original payment method or your Kuyoto wallet within 5–7 working days.</p>\", \"title\": \"Refund & cancellation policy\"}}', '[]', 0, 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
CREATE TABLE IF NOT EXISTS `payments` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payable_id` bigint UNSIGNED NOT NULL,
  `payer_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payer_id` bigint UNSIGNED NOT NULL,
  `gateway` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gateway_order_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_payment_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` int UNSIGNED NOT NULL,
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INR',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'created',
  `method` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `raw` json DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_public_id_unique` (`public_id`),
  KEY `payments_payable_type_payable_id_index` (`payable_type`,`payable_id`),
  KEY `payments_payer_type_payer_id_index` (`payer_type`,`payer_id`),
  KEY `payments_gateway_order_id_index` (`gateway_order_id`),
  KEY `payments_gateway_payment_id_index` (`gateway_payment_id`),
  KEY `payments_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payouts`
--

DROP TABLE IF EXISTS `payouts`;
CREATE TABLE IF NOT EXISTS `payouts` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `payout_account_id` bigint UNSIGNED DEFAULT NULL,
  `amount` int UNSIGNED NOT NULL,
  `tds_amount` int UNSIGNED NOT NULL DEFAULT '0',
  `net_amount` int UNSIGNED NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'requested',
  `gateway_ref` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requested_at` timestamp NOT NULL,
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `is_instant` tinyint(1) NOT NULL DEFAULT '0',
  `fee` bigint UNSIGNED NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `payouts_public_id_unique` (`public_id`),
  KEY `payouts_influencer_id_foreign` (`influencer_id`),
  KEY `payouts_payout_account_id_foreign` (`payout_account_id`),
  KEY `payouts_approved_by_foreign` (`approved_by`),
  KEY `payouts_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payout_accounts`
--

DROP TABLE IF EXISTS `payout_accounts`;
CREATE TABLE IF NOT EXISTS `payout_accounts` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_number` text COLLATE utf8mb4_unicode_ci,
  `ifsc` varchar(11) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `upi_id` text COLLATE utf8mb4_unicode_ci,
  `last_four` varchar(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payout_accounts_influencer_id_foreign` (`influencer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
CREATE TABLE IF NOT EXISTS `permissions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `guard_name`, `created_at`, `updated_at`) VALUES
(1, 'analytics.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(2, 'cms.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(3, 'cms.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(4, 'blog.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(5, 'blog.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(6, 'showcase.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(7, 'appearance.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(8, 'seo.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(9, 'seo.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(10, 'translations.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(11, 'creators.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(12, 'creators.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(13, 'brands.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(14, 'brands.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(15, 'verification.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(16, 'verification.decide', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(17, 'trust.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(18, 'trust.act', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(19, 'reviews.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(20, 'bookings.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(21, 'bookings.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(22, 'disputes.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(23, 'disputes.decide', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(24, 'catalog.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(25, 'finance.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(26, 'finance.act', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(27, 'plans.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(28, 'plans.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(29, 'pricing.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(30, 'growth.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(31, 'growth.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(32, 'ads.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(33, 'ads.approve', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(34, 'ads.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(35, 'support.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(36, 'support.reply', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(37, 'help.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(38, 'forms.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(39, 'forms.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(40, 'templates.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(41, 'maintenance.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(42, 'maintenance.run', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(43, 'maintenance.update', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(44, 'emails.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(45, 'emails.send', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(46, 'settings.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(47, 'settings.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(48, 'system.view', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(49, 'system.edit', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(50, 'staff.manage', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56');

-- --------------------------------------------------------

--
-- Table structure for table `plans`
--

DROP TABLE IF EXISTS `plans`;
CREATE TABLE IF NOT EXISTS `plans` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` json NOT NULL,
  `description` json DEFAULT NULL,
  `audience` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` int UNSIGNED NOT NULL DEFAULT '0',
  `interval` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'month',
  `trial_days` smallint UNSIGNED NOT NULL DEFAULT '0',
  `badge` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `sort` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plans_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plans`
--

INSERT INTO `plans` (`id`, `slug`, `name`, `description`, `audience`, `price`, `interval`, `trial_days`, `badge`, `is_active`, `is_default`, `sort`, `created_at`, `updated_at`) VALUES
(1, 'brand-free', '{\"en\": \"Starter\", \"hi\": \"स्टार्टर\"}', '{\"en\": \"Book creators, pay per booking.\"}', 'brand', 0, 'month', 0, NULL, 1, 1, 0, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(2, 'brand-growth', '{\"en\": \"Growth\", \"hi\": \"ग्रोथ\"}', '{\"en\": \"For businesses running collabs every month.\"}', 'brand', 99900, 'month', 0, 'popular', 1, 0, 1, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(3, 'brand-agency', '{\"en\": \"Agency\", \"hi\": \"एजेंसी\"}', '{\"en\": \"Multiple clients, bigger teams.\"}', 'brand', 299900, 'month', 0, NULL, 1, 0, 2, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(4, 'creator-free', '{\"en\": \"Free\", \"hi\": \"फ्री\"}', '{\"en\": \"Get listed and get booked. Free forever.\"}', 'creator', 0, 'month', 0, NULL, 1, 1, 3, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(5, 'creator-pro', '{\"en\": \"Pro\", \"hi\": \"प्रो\"}', '{\"en\": \"Run your creator business: deals, invoices, content calendar, media kit.\"}', 'creator', 19900, 'month', 14, 'popular', 1, 0, 4, '2026-11-25 07:30:57', '2026-11-25 07:30:57');

-- --------------------------------------------------------

--
-- Table structure for table `plan_entitlements`
--

DROP TABLE IF EXISTS `plan_entitlements`;
CREATE TABLE IF NOT EXISTS `plan_entitlements` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `plan_id` bigint UNSIGNED NOT NULL,
  `key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plan_entitlements_plan_id_key_unique` (`plan_id`,`key`)
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plan_entitlements`
--

INSERT INTO `plan_entitlements` (`id`, `plan_id`, `key`, `value`, `created_at`, `updated_at`) VALUES
(1, 1, 'brand.bookings_per_month', '-1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(2, 1, 'shortlists', '3', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(3, 1, 'saved_searches', '1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(4, 1, 'campaigns.active', '1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(5, 1, 'compare.max', '2', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(6, 1, 'ai.requests_per_month', '0', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(7, 1, 'ads.monthly_credits', '0', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(8, 1, 'markup_discount', '0', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(9, 1, 'chat.before_booking', '1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(10, 1, 'team.seats', '1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(11, 1, 'priority_support', '0', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(12, 2, 'brand.bookings_per_month', '-1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(13, 2, 'shortlists', '-1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(14, 2, 'saved_searches', '10', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(15, 2, 'campaigns.active', '5', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(16, 2, 'compare.max', '4', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(17, 2, 'ai.requests_per_month', '50', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(18, 2, 'ads.monthly_credits', '50000', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(19, 2, 'markup_discount', '2', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(20, 2, 'chat.before_booking', '1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(21, 2, 'team.seats', '3', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(22, 2, 'priority_support', '1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(23, 3, 'brand.bookings_per_month', '-1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(24, 3, 'shortlists', '-1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(25, 3, 'saved_searches', '-1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(26, 3, 'campaigns.active', '-1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(27, 3, 'compare.max', '6', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(28, 3, 'ai.requests_per_month', '300', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(29, 3, 'ads.monthly_credits', '200000', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(30, 3, 'markup_discount', '4', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(31, 3, 'chat.before_booking', '1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(32, 3, 'team.seats', '10', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(33, 3, 'priority_support', '1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(34, 4, 'tool.access', '0', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(35, 4, 'tool.modules', '', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(36, 4, 'portfolio.items', '12', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(37, 4, 'rate_cards', '5', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(38, 4, 'campaign.apply_per_month', '10', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(39, 4, 'ai.requests_per_month', '0', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(40, 4, 'ads.monthly_credits', '0', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(41, 4, 'commission_discount', '0', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(42, 4, 'badge.pro', '0', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(43, 4, 'mediakit.custom', '0', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(44, 4, 'analytics.advanced', '0', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(45, 4, 'priority_support', '0', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(46, 5, 'tool.access', '1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(47, 5, 'tool.modules', '*', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(48, 5, 'portfolio.items', '-1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(49, 5, 'rate_cards', '-1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(50, 5, 'campaign.apply_per_month', '-1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(51, 5, 'ai.requests_per_month', '100', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(52, 5, 'ads.monthly_credits', '20000', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(53, 5, 'commission_discount', '3', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(54, 5, 'badge.pro', '1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(55, 5, 'mediakit.custom', '1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(56, 5, 'analytics.advanced', '1', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(57, 5, 'priority_support', '1', '2026-11-25 07:30:57', '2026-11-25 07:30:57');

-- --------------------------------------------------------

--
-- Table structure for table `portfolios`
--

DROP TABLE IF EXISTS `portfolios`;
CREATE TABLE IF NOT EXISTS `portfolios` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'reel',
  `platform` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `thumbnail_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `video_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `caption` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `metric` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_showcased` tinyint(1) NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'visible',
  `sort` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `portfolios_influencer_id_foreign` (`influencer_id`),
  KEY `portfolios_is_showcased_index` (`is_showcased`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `push_subscriptions`
--

DROP TABLE IF EXISTS `push_subscriptions`;
CREATE TABLE IF NOT EXISTS `push_subscriptions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscriber_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subscriber_id` bigint UNSIGNED NOT NULL,
  `endpoint` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `keys` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `endpoint_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `device` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `push_subscriptions_subscriber_type_subscriber_id_index` (`subscriber_type`,`subscriber_id`),
  KEY `push_subscriptions_endpoint_hash_index` (`endpoint_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rate_cards`
--

DROP TABLE IF EXISTS `rate_cards`;
CREATE TABLE IF NOT EXISTS `rate_cards` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `deliverable` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rate` int UNSIGNED NOT NULL,
  `delivery_days` smallint UNSIGNED NOT NULL DEFAULT '3',
  `revisions` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `usage_rights_days` smallint UNSIGNED NOT NULL DEFAULT '30',
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `billing` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'once',
  `posts_per_month` smallint UNSIGNED NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `rate_cards_influencer_id_deliverable_unique` (`influencer_id`,`deliverable`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rate_cards`
--

INSERT INTO `rate_cards` (`id`, `influencer_id`, `deliverable`, `title`, `rate`, `delivery_days`, `revisions`, `usage_rights_days`, `description`, `is_active`, `created_at`, `updated_at`, `billing`, `posts_per_month`) VALUES
(1, 1, 'reel', 'Instagram Reel', 120000, 3, 1, 30, NULL, 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58', 'once', 0),
(2, 1, 'story', 'Story (3 frames)', 50000, 1, 1, 30, NULL, 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58', 'once', 0),
(3, 1, 'visit', 'Store visit + reel', 216000, 5, 1, 30, NULL, 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58', 'once', 0),
(4, 2, 'reel', 'Instagram Reel', 250000, 3, 1, 30, NULL, 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58', 'once', 0),
(5, 2, 'story', 'Story (3 frames)', 100000, 1, 1, 30, NULL, 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58', 'once', 0),
(6, 2, 'visit', 'Store visit + reel', 450000, 5, 1, 30, NULL, 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58', 'once', 0),
(7, 3, 'reel', 'Instagram Reel', 90000, 3, 1, 30, NULL, 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58', 'once', 0),
(8, 3, 'story', 'Story (3 frames)', 50000, 1, 1, 30, NULL, 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58', 'once', 0),
(9, 3, 'visit', 'Store visit + reel', 162000, 5, 1, 30, NULL, 1, '2026-11-25 07:30:58', '2026-11-25 07:30:58', 'once', 0),
(10, 4, 'reel', 'Instagram Reel', 180000, 3, 1, 30, NULL, 1, '2026-11-25 07:30:59', '2026-11-25 07:30:59', 'once', 0),
(11, 4, 'story', 'Story (3 frames)', 72000, 1, 1, 30, NULL, 1, '2026-11-25 07:30:59', '2026-11-25 07:30:59', 'once', 0),
(12, 4, 'visit', 'Store visit + reel', 324000, 5, 1, 30, NULL, 1, '2026-11-25 07:30:59', '2026-11-25 07:30:59', 'once', 0),
(13, 5, 'reel', 'Instagram Reel', 400000, 3, 1, 30, NULL, 1, '2026-11-25 07:30:59', '2026-11-25 07:30:59', 'once', 0),
(14, 5, 'story', 'Story (3 frames)', 160000, 1, 1, 30, NULL, 1, '2026-11-25 07:30:59', '2026-11-25 07:30:59', 'once', 0),
(15, 5, 'visit', 'Store visit + reel', 720000, 5, 1, 30, NULL, 1, '2026-11-25 07:30:59', '2026-11-25 07:30:59', 'once', 0),
(16, 6, 'reel', 'Instagram Reel', 220000, 3, 1, 30, NULL, 1, '2026-11-25 07:30:59', '2026-11-25 07:30:59', 'once', 0),
(17, 6, 'story', 'Story (3 frames)', 88000, 1, 1, 30, NULL, 1, '2026-11-25 07:30:59', '2026-11-25 07:30:59', 'once', 0),
(18, 6, 'visit', 'Store visit + reel', 396000, 5, 1, 30, NULL, 1, '2026-11-25 07:30:59', '2026-11-25 07:30:59', 'once', 0),
(19, 7, 'reel', 'Instagram Reel', 500000, 3, 1, 30, NULL, 1, '2026-11-25 07:30:59', '2026-11-25 07:30:59', 'once', 0),
(20, 7, 'story', 'Story (3 frames)', 200000, 1, 1, 30, NULL, 1, '2026-11-25 07:30:59', '2026-11-25 07:30:59', 'once', 0),
(21, 7, 'visit', 'Store visit + reel', 900000, 5, 1, 30, NULL, 1, '2026-11-25 07:30:59', '2026-11-25 07:30:59', 'once', 0),
(22, 8, 'reel', 'Instagram Reel', 60000, 3, 1, 30, NULL, 1, '2026-11-25 07:30:59', '2026-11-25 07:30:59', 'once', 0),
(23, 8, 'story', 'Story (3 frames)', 50000, 1, 1, 30, NULL, 1, '2026-11-25 07:30:59', '2026-11-25 07:30:59', 'once', 0),
(24, 8, 'visit', 'Store visit + reel', 108000, 5, 1, 30, NULL, 1, '2026-11-25 07:30:59', '2026-11-25 07:30:59', 'once', 0),
(25, 9, 'reel', 'Instagram Reel', 150000, 3, 1, 30, NULL, 1, '2026-11-25 07:31:00', '2026-11-25 07:31:00', 'once', 0),
(26, 9, 'story', 'Story (3 frames)', 60000, 1, 1, 30, NULL, 1, '2026-11-25 07:31:00', '2026-11-25 07:31:00', 'once', 0),
(27, 9, 'visit', 'Store visit + reel', 270000, 5, 1, 30, NULL, 1, '2026-11-25 07:31:00', '2026-11-25 07:31:00', 'once', 0),
(28, 10, 'reel', 'Instagram Reel', 110000, 3, 1, 30, NULL, 1, '2026-11-25 07:31:00', '2026-11-25 07:31:00', 'once', 0),
(29, 10, 'story', 'Story (3 frames)', 50000, 1, 1, 30, NULL, 1, '2026-11-25 07:31:00', '2026-11-25 07:31:00', 'once', 0),
(30, 10, 'visit', 'Store visit + reel', 198000, 5, 1, 30, NULL, 1, '2026-11-25 07:31:00', '2026-11-25 07:31:00', 'once', 0),
(31, 11, 'reel', 'Instagram Reel', 130000, 3, 1, 30, NULL, 1, '2026-11-25 07:31:00', '2026-11-25 07:31:00', 'once', 0),
(32, 11, 'story', 'Story (3 frames)', 52000, 1, 1, 30, NULL, 1, '2026-11-25 07:31:00', '2026-11-25 07:31:00', 'once', 0),
(33, 11, 'visit', 'Store visit + reel', 234000, 5, 1, 30, NULL, 1, '2026-11-25 07:31:00', '2026-11-25 07:31:00', 'once', 0),
(34, 12, 'reel', 'Instagram Reel', 50000, 3, 1, 30, NULL, 1, '2026-11-25 07:31:00', '2026-11-25 07:31:00', 'once', 0),
(35, 12, 'story', 'Story (3 frames)', 50000, 1, 1, 30, NULL, 1, '2026-11-25 07:31:00', '2026-11-25 07:31:00', 'once', 0),
(36, 12, 'visit', 'Store visit + reel', 90000, 5, 1, 30, NULL, 1, '2026-11-25 07:31:00', '2026-11-25 07:31:00', 'once', 0);

-- --------------------------------------------------------

--
-- Table structure for table `rate_card_extras`
--

DROP TABLE IF EXISTS `rate_card_extras`;
CREATE TABLE IF NOT EXISTS `rate_card_extras` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `kind` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` int UNSIGNED NOT NULL DEFAULT '0',
  `percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rate_card_extras_influencer_id_foreign` (`influencer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `redirects`
--

DROP TABLE IF EXISTS `redirects`;
CREATE TABLE IF NOT EXISTS `redirects` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `from_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `to_url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_code` smallint UNSIGNED NOT NULL DEFAULT '301',
  `hits` int UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `redirects_from_path_unique` (`from_path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referrals`
--

DROP TABLE IF EXISTS `referrals`;
CREATE TABLE IF NOT EXISTS `referrals` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `referrer_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `referrer_id` bigint UNSIGNED NOT NULL,
  `referred_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `referred_id` bigint UNSIGNED NOT NULL,
  `code` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reward` int UNSIGNED NOT NULL DEFAULT '0',
  `qualified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `referrals_referrer_type_referrer_id_index` (`referrer_type`,`referrer_id`),
  KEY `referrals_referred_type_referred_id_index` (`referred_type`,`referred_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `referral_contests`
--

DROP TABLE IF EXISTS `referral_contests`;
CREATE TABLE IF NOT EXISTS `referral_contests` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `audience` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `starts_at` timestamp NOT NULL,
  `ends_at` timestamp NOT NULL,
  `prizes` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `referral_contests`
--

INSERT INTO `referral_contests` (`id`, `name`, `audience`, `starts_at`, `ends_at`, `prizes`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Launch month challenge', 'creator', '2026-11-23 07:31:01', '2026-12-23 07:31:01', '[\"₹5,000\", \"₹2,000\", \"₹1,000\"]', 1, '2026-11-25 07:31:01', '2026-11-25 07:31:01');

-- --------------------------------------------------------

--
-- Table structure for table `refunds`
--

DROP TABLE IF EXISTS `refunds`;
CREATE TABLE IF NOT EXISTS `refunds` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `payment_id` bigint UNSIGNED NOT NULL,
  `amount` int UNSIGNED NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'requested',
  `gateway_refund_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requested_by` bigint UNSIGNED DEFAULT NULL,
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `refunds_payment_id_foreign` (`payment_id`),
  KEY `refunds_requested_by_foreign` (`requested_by`),
  KEY `refunds_approved_by_foreign` (`approved_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

DROP TABLE IF EXISTS `reports`;
CREATE TABLE IF NOT EXISTS `reports` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `reporter_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reporter_id` bigint UNSIGNED NOT NULL,
  `reportable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reportable_id` bigint UNSIGNED NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `details` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `handled_by` bigint UNSIGNED DEFAULT NULL,
  `handled_at` timestamp NULL DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reports_reportable_type_reportable_id_index` (`reportable_type`,`reportable_id`),
  KEY `reports_handled_by_foreign` (`handled_by`),
  KEY `reports_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `retainers`
--

DROP TABLE IF EXISTS `retainers`;
CREATE TABLE IF NOT EXISTS `retainers` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` varchar(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `rate_card_id` bigint UNSIGNED NOT NULL,
  `brief` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `months_total` smallint UNSIGNED DEFAULT NULL,
  `months_done` smallint UNSIGNED NOT NULL DEFAULT '0',
  `auto_pay` tinyint(1) NOT NULL DEFAULT '0',
  `next_run_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `retainers_public_id_unique` (`public_id`),
  KEY `retainers_user_id_foreign` (`user_id`),
  KEY `retainers_influencer_id_foreign` (`influencer_id`),
  KEY `retainers_rate_card_id_foreign` (`rate_card_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` bigint UNSIGNED NOT NULL,
  `reviewer_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reviewer_id` bigint UNSIGNED NOT NULL,
  `reviewee_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reviewee_id` bigint UNSIGNED NOT NULL,
  `rating` tinyint UNSIGNED NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `reply` text COLLATE utf8mb4_unicode_ci,
  `replied_at` timestamp NULL DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'visible',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reviews_booking_id_reviewer_type_unique` (`booking_id`,`reviewer_type`),
  KEY `reviews_reviewee_type_reviewee_id_status_index` (`reviewee_type`,`reviewee_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
CREATE TABLE IF NOT EXISTS `roles` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `guard_name`, `created_at`, `updated_at`) VALUES
(1, 'Admin', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(2, 'Content editor', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(3, 'Moderator', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(4, 'Finance', 'admin', '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(5, 'Support', 'admin', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(6, 'HR', 'admin', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(7, 'Sales', 'admin', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(8, 'Developer', 'admin', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(9, 'SEO', 'admin', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(10, 'Marketing', 'admin', '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(11, 'Operations', 'admin', '2026-11-25 07:30:57', '2026-11-25 07:30:57');

-- --------------------------------------------------------

--
-- Table structure for table `role_has_permissions`
--

DROP TABLE IF EXISTS `role_has_permissions`;
CREATE TABLE IF NOT EXISTS `role_has_permissions` (
  `permission_id` bigint UNSIGNED NOT NULL,
  `role_id` bigint UNSIGNED NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_has_permissions`
--

INSERT INTO `role_has_permissions` (`permission_id`, `role_id`) VALUES
(1, 1),
(2, 1),
(3, 1),
(4, 1),
(5, 1),
(6, 1),
(7, 1),
(8, 1),
(9, 1),
(10, 1),
(11, 1),
(12, 1),
(13, 1),
(14, 1),
(15, 1),
(16, 1),
(17, 1),
(18, 1),
(19, 1),
(20, 1),
(21, 1),
(22, 1),
(23, 1),
(24, 1),
(25, 1),
(26, 1),
(27, 1),
(28, 1),
(29, 1),
(30, 1),
(31, 1),
(32, 1),
(33, 1),
(34, 1),
(35, 1),
(36, 1),
(37, 1),
(38, 1),
(39, 1),
(40, 1),
(41, 1),
(42, 1),
(43, 1),
(44, 1),
(45, 1),
(46, 1),
(47, 1),
(48, 1),
(49, 1),
(50, 1),
(1, 2),
(2, 2),
(3, 2),
(4, 2),
(5, 2),
(6, 2),
(8, 2),
(10, 2),
(37, 2),
(1, 3),
(11, 3),
(12, 3),
(13, 3),
(15, 3),
(16, 3),
(17, 3),
(18, 3),
(19, 3),
(20, 3),
(32, 3),
(33, 3),
(1, 4),
(20, 4),
(21, 4),
(22, 4),
(23, 4),
(25, 4),
(26, 4),
(27, 4),
(29, 4),
(11, 5),
(13, 5),
(20, 5),
(22, 5),
(35, 5),
(36, 5),
(37, 5),
(38, 5),
(44, 5),
(1, 6),
(11, 6),
(12, 6),
(13, 6),
(15, 6),
(16, 6),
(30, 6),
(35, 6),
(37, 6),
(38, 6),
(1, 7),
(6, 7),
(11, 7),
(13, 7),
(14, 7),
(20, 7),
(27, 7),
(30, 7),
(31, 7),
(32, 7),
(33, 7),
(38, 7),
(7, 8),
(10, 8),
(41, 8),
(42, 8),
(43, 8),
(44, 8),
(45, 8),
(46, 8),
(47, 8),
(48, 8),
(49, 8),
(1, 9),
(2, 9),
(3, 9),
(4, 9),
(5, 9),
(6, 9),
(8, 9),
(9, 9),
(10, 9),
(41, 9),
(1, 10),
(4, 10),
(5, 10),
(6, 10),
(8, 10),
(30, 10),
(31, 10),
(32, 10),
(33, 10),
(34, 10),
(40, 10),
(44, 10),
(45, 10),
(1, 11),
(11, 11),
(13, 11),
(15, 11),
(16, 11),
(20, 11),
(21, 11),
(22, 11),
(23, 11),
(24, 11),
(35, 11),
(36, 11);

-- --------------------------------------------------------

--
-- Table structure for table `saved_searches`
--

DROP TABLE IF EXISTS `saved_searches`;
CREATE TABLE IF NOT EXISTS `saved_searches` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `query` json NOT NULL,
  `alert` tinyint(1) NOT NULL DEFAULT '0',
  `last_alerted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `saved_searches_user_id_foreign` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `security_events`
--

DROP TABLE IF EXISTS `security_events`;
CREATE TABLE IF NOT EXISTS `security_events` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actor_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actor_id` bigint UNSIGNED DEFAULT NULL,
  `path` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `security_events_type_index` (`type`),
  KEY `security_events_ip_index` (`ip`),
  KEY `security_events_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `seo_meta`
--

DROP TABLE IF EXISTS `seo_meta`;
CREATE TABLE IF NOT EXISTS `seo_meta` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `seoable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `seoable_id` bigint UNSIGNED NOT NULL,
  `locale` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(320) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keyword` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `canonical` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `og_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `noindex` tinyint(1) NOT NULL DEFAULT '0',
  `schema_json` text COLLATE utf8mb4_unicode_ci,
  `score` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `seo_meta_seoable_type_seoable_id_locale_unique` (`seoable_type`,`seoable_id`,`locale`),
  KEY `seo_meta_seoable_type_seoable_id_index` (`seoable_type`,`seoable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
CREATE TABLE IF NOT EXISTS `settings` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `group` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'string',
  `label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `help` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `options` text COLLATE utf8mb4_unicode_ci,
  `sort` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_group_key_unique` (`group`,`key`),
  KEY `settings_group_index` (`group`)
) ENGINE=InnoDB AUTO_INCREMENT=316 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `group`, `key`, `value`, `type`, `label`, `help`, `options`, `sort`, `created_at`, `updated_at`) VALUES
(1, 'site', 'name', 'Kuyoto', 'string', 'Site name', NULL, NULL, 1, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(2, 'site', 'legal_name', 'Kuyoto', 'string', 'Legal / company name', 'Invoices aur footer me', NULL, 2, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(3, 'site', 'tagline', 'India\'s location-aware influencer marketplace', 'string', 'Tagline', NULL, NULL, 3, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(4, 'site', 'support_email', 'support@kuyoto.in', 'email', 'Support email', NULL, NULL, 4, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(5, 'site', 'support_whatsapp', '', 'string', 'Support WhatsApp number', 'Format: 9198XXXXXXXX. Khali = WhatsApp button hidden', NULL, 5, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(6, 'site', 'footer_about_en', 'Kuyoto connects local businesses with creators in their own city — from metros to mohallas.', 'textarea', 'Footer about (English)', NULL, NULL, 6, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(7, 'site', 'footer_about_hi', 'Kuyoto लोकल बिज़नेस को उनके अपने शहर के क्रिएटर्स से जोड़ता है — मेट्रो से मोहल्ले तक।', 'textarea', 'Footer about (Hindi)', NULL, NULL, 7, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(8, 'site', 'made_in_en', 'Made in Bharat, for Bharat.', 'string', 'Footer line (English)', NULL, NULL, 8, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(9, 'site', 'made_in_hi', 'भारत में बना, भारत के लिए।', 'string', 'Footer line (Hindi)', NULL, NULL, 9, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(10, 'site', 'social_links', '{\"instagram\":\"https:\\/\\/instagram.com\\/kuyoto.in\",\"youtube\":\"\",\"x\":\"\",\"linkedin\":\"\",\"facebook\":\"\"}', 'json', 'Social links', 'Khali link = icon hidden', NULL, 10, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(11, 'work', 'enabled', '1', 'bool', '“Our work” page is on', '/work page + case study pages', NULL, 11, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(12, 'work', 'show_in_menus', '1', 'bool', 'Show “Our work” in website menus', NULL, NULL, 12, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(13, 'work', 'page_title', 'Our work — reels, results & reviews', 'string', 'Our work page title', NULL, NULL, 13, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(14, 'work', 'page_subtitle', 'Collabs we have done for local businesses, the reels that came out of them, and what our clients say.', 'textarea', 'Our work page sub-title', NULL, NULL, 14, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(15, 'work', 'login_proof', '1', 'bool', 'Show our work on login / register', 'Client brands + one review or reel (only items you tick for “Login / register”)', NULL, 15, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(16, 'ui', 'card_style', 'ticket', 'select', 'Card style', 'Ticket = Kuyoto signature (perforated edges, crisp borders). Soft = rounded shadow cards. Outline = flat lines only', '{\"ticket\":\"Ticket (signature)\",\"soft\":\"Soft\",\"outline\":\"Outline\"}', 16, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(17, 'ui', 'button_style', 'pressed', 'select', 'Button style', 'Pressed = solid button with a hard offset edge that presses down on tap', '{\"pressed\":\"Pressed (signature)\",\"flat\":\"Flat\",\"glow\":\"Glow\"}', 17, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(18, 'ui', 'radius', 'normal', 'select', 'Corner roundness', NULL, '{\"sharp\":\"Sharp\",\"normal\":\"Normal\",\"round\":\"Round\"}', 18, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(19, 'ui', 'motion', 'full', 'select', 'Animations', 'Calm = fewer, shorter animations. Off = no animation anywhere', '{\"full\":\"Full\",\"calm\":\"Calm\",\"off\":\"Off\"}', 19, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(20, 'ui', 'logo_motion', '1', 'bool', 'Animate the K logo', 'Logo builds itself on login/register and loading screens', NULL, 20, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(21, 'ui', 'page_loader', '1', 'bool', 'Show K loader on slow pages', 'Small animated K appears only if a page takes longer than 0.6 s', NULL, 21, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(22, 'ui', 'texture', '1', 'bool', 'Film-grain texture on dark hero areas', NULL, NULL, 22, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(23, 'ui', 'tab_labels', '1', 'bool', 'Show labels under app tab icons (phone)', NULL, NULL, 23, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(24, 'ui', 'auth_layout', 'connect', 'select', 'Login / register design', 'Connect = brand + creator “two halves of the K” design. Classic = simple form with photo wall', '{\"connect\":\"Connect (new)\",\"classic\":\"Classic\"}', 24, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(25, 'ui', 'auth_show_faces', '1', 'bool', 'Show creator faces on login / register', NULL, NULL, 25, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(26, 'ui', 'auth_show_stats', '1', 'bool', 'Show live numbers on login / register', 'Real counts: creators, businesses, live cities', NULL, 26, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(27, 'ui', 'auth_stats_min', '20', 'int', 'Hide a number until it reaches', 'e.g. 20 = “creators” count shows only after 20 creators join', NULL, 27, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(28, 'ui', 'auth_brand_title', 'Your city’s creators, one tap away', 'string', 'Login/register big line — business side', NULL, NULL, 28, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(29, 'ui', 'auth_creator_title', 'Local brands are looking for you', 'string', 'Login/register big line — creator side', NULL, NULL, 29, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(30, 'ui', 'auth_connect_line', 'Two sides. One K.', 'string', 'Line under the animated K', NULL, NULL, 30, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(31, 'announce', 'enabled', '0', 'bool', 'Show announcement bar in the app', 'Top bar inside the brand / creator app (after login)', NULL, 31, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(32, 'announce', 'audience', 'all', 'select', 'Who sees it', NULL, '{\"all\":\"Brands + creators\",\"brand\":\"Brands only\",\"creator\":\"Creators only\"}', 32, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(33, 'announce', 'text_en', '', 'string', 'Message (English)', NULL, NULL, 33, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(34, 'announce', 'text_hing', '', 'string', 'Message (Hinglish)', 'Empty = English shown', NULL, 34, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(35, 'announce', 'icon', 'bullhorn', 'string', 'Icon name (Font Awesome)', 'e.g. bullhorn, gift, bolt, calendar-day, circle-info', NULL, 35, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(36, 'announce', 'tone', 'brand', 'select', 'Colour', NULL, '{\"brand\":\"Green\",\"accent\":\"Yellow\",\"info\":\"Blue\",\"pop\":\"Coral\",\"danger\":\"Red\"}', 36, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(37, 'announce', 'link', '', 'string', 'Button link (optional)', 'e.g. /app/plan or https://…', NULL, 37, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(38, 'announce', 'link_label', '', 'string', 'Button text (optional)', NULL, NULL, 38, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(39, 'announce', 'dismissible', '1', 'bool', 'People can close it', NULL, NULL, 39, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(40, 'announce', 'starts_at', '', 'string', 'Start (optional)', 'YYYY-MM-DD HH:MM — empty = now', NULL, 40, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(41, 'announce', 'ends_at', '', 'string', 'End (optional)', 'YYYY-MM-DD HH:MM — empty = until you switch it off', NULL, 41, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(42, 'appearance', 'default_mode', 'dark', 'select', 'Default colour mode', 'Visitor ka system setting na mile to', '{\"dark\":\"Dark (Raat)\",\"light\":\"Light (Din)\",\"system\":\"Follow device\"}', 42, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(43, 'appearance', 'logo_dark', 'brand/kuyoto-logo-dark-bg.svg', 'image', 'Logo (dark background)', NULL, NULL, 43, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(44, 'appearance', 'logo_light', 'brand/kuyoto-logo-light-bg.svg', 'image', 'Logo (light background)', NULL, NULL, 44, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(45, 'appearance', 'user_accents', '[\"#5BE584\",\"#FF6B6B\",\"#7C5CFF\",\"#FFB020\",\"#22C3EE\",\"#FF5FA2\"]', 'list', 'Accent colours users can pick', 'Ek line me ek hex colour', NULL, 45, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(46, 'commerce', 'brand_markup_percent', '15', 'percent', 'Brand markup %', 'Creator ke rate ke upar brand se. Cards par hidden (D5)', NULL, 46, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(47, 'commerce', 'platform_fee_flat', '4000', 'money', 'Flat platform fee per booking (₹)', NULL, NULL, 47, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(48, 'commerce', 'influencer_commission_percent', '10', 'percent', 'Creator commission %', 'Creator ki kamai se kata jata hai', NULL, 48, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(49, 'commerce', 'gst_percent', '18', 'percent', 'GST % on platform fee', NULL, NULL, 49, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(50, 'commerce', 'tds_percent', '1', 'percent', 'TDS % (194-O)', NULL, NULL, 50, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(51, 'commerce', 'min_rate', '50000', 'money', 'Minimum package price (₹)', NULL, NULL, 51, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(52, 'commerce', 'min_payout', '50000', 'money', 'Minimum payout (₹)', NULL, NULL, 52, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(53, 'commerce', 'max_commission_due', '0', 'money', 'Max unpaid commission before lock (₹)', '0 = koi limit nahi. \"unpaid_dues_lock\" flag ke saath', NULL, 53, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(54, 'commerce', 'payment_driver', 'razorpay', 'select', 'Payment gateway (legacy)', 'payments.gateway use hota hai', '{\"razorpay\":\"Razorpay\",\"cashfree\":\"Cashfree\",\"fake\":\"Test\"}', 54, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(55, 'commerce', 'deliverable_types', '[\"reel\",\"story\",\"post\",\"carousel\",\"youtube_video\",\"youtube_short\",\"visit\",\"event\",\"ugc\"]', 'list', 'Deliverable types', NULL, NULL, 55, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(56, 'commerce', 'default_revisions', '1', 'int', 'Default revisions per package', NULL, NULL, 56, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(57, 'commerce', 'default_usage_days', '30', 'int', 'Default usage rights (days)', NULL, NULL, 57, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(58, 'commerce', 'chat_before_booking_free', '1', 'bool', 'Free plan brands can chat before booking', NULL, NULL, 58, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(59, 'commerce', 'booking_terms', '', 'html', 'Booking terms (shown at checkout)', NULL, NULL, 59, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(60, 'commerce', 'cancellation_policy', '', 'html', 'Cancellation policy (shown at checkout)', NULL, NULL, 60, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(61, 'commerce', 'request_expiry_hours', '48', 'int', 'Request expires after (hours)', 'Creator jawab na de to', NULL, 61, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(62, 'commerce', 'payment_window_hours', '72', 'int', 'Brand must pay within (hours)', NULL, NULL, 62, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(63, 'commerce', 'auto_approve_hours', '72', 'int', 'Auto-approve delivery after (hours)', NULL, NULL, 63, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(64, 'commerce', 'cancel_refund_percent_after_start', '50', 'percent', 'Refund % if brand cancels after work started', NULL, NULL, 64, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(65, 'checkout', 'show_fee_line', '1', 'bool', 'Checkout par fee line dikhao', 'Dhyan do: India e-commerce / dark-pattern rules — CA/lawyer se confirm karein. Cards par fee kabhi alag nahi dikhti. GST invoice hamesha itemised', NULL, 65, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(66, 'payout', 'show_commission_line', '1', 'bool', 'Creator payout statement me commission line dikhao', NULL, NULL, 66, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(67, 'payments', 'gateway', 'fake', 'select', 'Active payment gateway', 'Live keys sirf server .env me', '{\"fake\":\"Test (no real money)\",\"upigateway\":\"UPI Gateway (apna)\",\"razorpay\":\"Razorpay\",\"cashfree\":\"Cashfree\"}', 67, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(68, 'payments', 'upi_gateway_url', '', 'string', 'UPI Gateway address', 'Jahan gateway install hai, jaise https://pay.aapkadomain.com — keys sirf server .env me', NULL, 68, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(69, 'payments', 'upi_max_amount', '10000000', 'money', 'UPI: sabse bada ek payment', 'Gateway ek order me ₹1,00,000 tak leta hai', NULL, 69, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(70, 'payments', 'upi_send_redirect', '1', 'bool', 'UPI: payment ke baad Kuyoto par wapas bhejo', 'Gateway me Settings → allowed redirect domains me apna domain jodna zaroori hai', NULL, 70, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(71, 'payments', 'upi_refund_mode', 'wallet', 'select', 'UPI: refund kaise ho', 'UPI se paisa software wapas nahi bhej sakta', '{\"wallet\":\"Brand ke Kuyoto wallet me turant\",\"manual\":\"Main khud UPI se bhejunga (refund Pending rahega)\"}', 71, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(72, 'payments', 'upi_help', 'Pay with any UPI app. After paying, stay on the page until it says Paid.', 'string', 'UPI: pay button ke neeche note', NULL, NULL, 72, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(73, 'payments', 'min_payout', '50000', 'money', 'Minimum payout (₹)', NULL, NULL, 73, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(74, 'payments', 'payout_cycle', 'on_request', 'select', 'Payout cycle', NULL, '{\"on_request\":\"On request\",\"weekly\":\"Weekly\",\"monthly\":\"Monthly\"}', 74, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(75, 'payments', 'payout_hold_days', '0', 'int', 'Hold earnings for (days) after approval', NULL, NULL, 75, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(76, 'payments', 'topup_min', '50000', 'money', 'Minimum wallet top-up (₹)', NULL, NULL, 76, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(77, 'payments', 'topup_presets', '[100000,250000,500000]', 'json', 'Top-up presets (paise)', NULL, NULL, 77, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(78, 'invoice', 'prefix', 'KY', 'string', 'Invoice number prefix', NULL, NULL, 78, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(79, 'invoice', 'seller_name', 'Kuyoto', 'string', 'Seller name on invoice', NULL, NULL, 79, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(80, 'invoice', 'seller_address', '', 'textarea', 'Seller address', NULL, NULL, 80, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(81, 'invoice', 'seller_gstin', '', 'string', 'Seller GSTIN', NULL, NULL, 81, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(82, 'invoice', 'footer_note', 'This is a computer generated invoice.', 'textarea', 'Invoice footer note', NULL, NULL, 82, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(83, 'trust', 'chat_mode', 'mask', 'select', 'Contact details in chat', NULL, '{\"mask\":\"Mask automatically\",\"block\":\"Block message\",\"off\":\"Allow\"}', 83, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(84, 'trust', 'chat_attempts_before_strike', '3', 'int', 'Contact-sharing attempts before a strike', NULL, NULL, 84, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(85, 'trust', 'strike_warn_at', '1', 'int', 'Warn at strikes', NULL, NULL, 85, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(86, 'trust', 'strike_hide_at', '2', 'int', 'Hide from search at strikes', NULL, NULL, 86, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(87, 'trust', 'strike_suspend_at', '3', 'int', 'Suspend at strikes', NULL, NULL, 87, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(88, 'trust', 'strike_expiry_days', '90', 'int', 'Strikes expire after (days)', NULL, NULL, 88, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(89, 'trust', 'hide_days', '7', 'int', 'Hide duration (days)', NULL, NULL, 89, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(90, 'trust', 'block_disposable_email', '1', 'bool', 'Block disposable emails at signup', NULL, NULL, 90, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(91, 'trust', 'blocked_phrases', '[\"paytm me bhejo\",\"gpay karo\",\"direct payment\",\"whatsapp pe aao\"]', 'list', 'Blocked phrases in chat', NULL, NULL, 91, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(92, 'trust', 'verified_badge_requires', '[\"social\",\"kyc\"]', 'list', 'Verified badge needs', NULL, NULL, 92, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(93, 'trust', 'badge_rules', '{\"top_rated_min_rating\":4.7,\"top_rated_min_reviews\":5,\"fast_responder_minutes\":60,\"new_rising_days\":45}', 'json', 'Badge rules', NULL, NULL, 93, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(94, 'trust', 'score_weights', '{\"completion\":40,\"rating\":30,\"response\":15,\"repeat\":15}', 'json', 'Trust score weights', 'Total 100 rakho', NULL, 94, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(95, 'trust', 'appeal_email', 'trust@kuyoto.in', 'email', 'Appeals email', NULL, NULL, 95, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(96, 'trust', 'chat_notice_en', 'For your safety, keep chats and payments on Kuyoto. Phone numbers, emails and handles are hidden automatically.', 'textarea', 'Chat safety notice (English)', NULL, NULL, 96, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(97, 'trust', 'chat_notice_hi', 'आपकी सुरक्षा के लिए बातचीत और पेमेंट Kuyoto पर ही रखें।', 'textarea', 'Chat safety notice (Hindi)', NULL, NULL, 97, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(98, 'trust', 'policy_en', '<p>Be real, be on time, keep payments on Kuyoto. Fake followers, abuse or off-platform deals lead to strikes.</p>', 'html', 'Community rules (English)', NULL, NULL, 98, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(99, 'trust', 'policy_hi', '', 'html', 'Community rules (Hindi)', NULL, NULL, 99, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(100, 'trust', 'face_photo_rules_en', 'Clear face, good light. No phone numbers, usernames, links or poster text on the photo (text on clothes is fine).', 'textarea', 'Face photo rules (English)', NULL, NULL, 100, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(101, 'trust', 'photo_ocr_check', '1', 'bool', 'Check photos for numbers / usernames before upload', 'Browser me hi photo padhi jaati hai (OCR). Number, @username, link, insta/whatsapp likha ho to photo reject.', NULL, 101, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(102, 'trust', 'photo_max_words', '12', 'int', 'Face photo: max words of written text', 'Isse zyada text (poster/banner jaisa) = reject. Kapdon par chhota text chalega. 0 = sirf contact check', NULL, 102, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(103, 'trust', 'photo_reject_message', 'Photo not approved: it shows :what. Please upload a clean photo without phone numbers, usernames or links.', 'textarea', 'Message when a photo has contact details', ':what = kya mila (phone number, social handle…)', NULL, 103, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(104, 'trust', 'face_photo_rules_hi', 'साफ़ चेहरा, अच्छी रोशनी, कोई टेक्स्ट या नंबर नहीं।', 'textarea', 'Face photo rules (Hindi)', NULL, NULL, 104, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(105, 'discovery', 'per_page', '24', 'int', 'Creators per page', NULL, NULL, 105, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(106, 'discovery', 'max_categories', '3', 'int', 'Max categories per creator', NULL, NULL, 106, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(107, 'discovery', 'languages', '[\"Hindi\",\"English\",\"Bhojpuri\",\"Marathi\",\"Bengali\",\"Tamil\",\"Telugu\",\"Kannada\",\"Malayalam\",\"Gujarati\",\"Punjabi\",\"Odia\",\"Assamese\",\"Urdu\",\"Haryanvi\",\"Rajasthani\",\"Awadhi\",\"Maithili\"]', 'list', 'Languages', NULL, NULL, 107, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(108, 'discovery', 'follower_ranges', '[[1000,10000,\"Nano (1K–10K)\"],[10000,50000,\"Micro (10K–50K)\"],[50000,200000,\"Mid (50K–2L)\"],[200000,0,\"Macro (2L+)\"]]', 'json', 'Follower ranges', '[min, max, label] — max 0 = no limit', NULL, 108, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(109, 'calculator', 'rate_per_1k_followers', '15000', 'money', 'Estimated ₹ per 1K followers per collab', NULL, NULL, 109, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(110, 'calculator', 'min_rate', '50000', 'money', 'Calculator minimum per collab', NULL, NULL, 110, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(111, 'growth', 'referral_reward', '10000', 'money', 'Referral reward (legacy)', NULL, NULL, 111, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(112, 'growth', 'referral_reward_referrer', '10000', 'money', 'Referrer gets (₹ wallet credit)', NULL, NULL, 112, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(113, 'growth', 'referral_reward_friend', '10000', 'money', 'Friend gets (₹ wallet credit)', NULL, NULL, 113, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(114, 'growth', 'attribution_days', '30', 'int', 'Referral/affiliate cookie (days)', NULL, NULL, 114, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(115, 'growth', 'affiliate_default_percent', '10', 'percent', 'Affiliate default commission %', NULL, NULL, 115, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(116, 'growth', 'affiliate_signup_bounty', '0', 'money', 'Affiliate bounty per signup (₹)', NULL, NULL, 116, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(117, 'growth', 'referral_rules_en', 'Reward is credited after your friend completes their first paid booking.', 'textarea', 'Referral rules (English)', NULL, NULL, 117, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(118, 'growth', 'referral_rules_hi', 'दोस्त की पहली पेड बुकिंग पूरी होने पर इनाम मिलता है।', 'textarea', 'Referral rules (Hindi)', NULL, NULL, 118, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(119, 'creator', 'tips_en', '[\"Add a clear face photo — profiles with faces get 3× more requests.\",\"Reply within an hour to earn the Fast responder badge.\",\"Add at least 3 portfolio pieces from local brands.\"]', 'list', 'Creator dashboard tips (English)', NULL, NULL, 119, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(120, 'creator', 'tips_hi', '[]', 'list', 'Creator dashboard tips (Hindi)', NULL, NULL, 120, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(121, 'waitlist', 'page_slug', 'waitlist', 'string', 'Waitlist page slug', 'waitlist_mode ON ho to homepage ye page dikhata hai', NULL, 121, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(122, 'waitlist', 'places_per_referral', '5', 'int', 'Places jumped per referral', NULL, NULL, 122, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(123, 'waitlist', 'share_text', 'Main Kuyoto ki waitlist me hoon — local creators book karne ka naya tareeka. Tum bhi judo:', 'textarea', 'Share text', NULL, NULL, 123, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(124, 'ads', 'require_approval', '1', 'bool', 'Ads need admin approval', NULL, NULL, 124, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(125, 'ads', 'who_can_buy', '[\"brand\",\"creator\"]', 'list', 'Who can buy ads', NULL, NULL, 125, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(126, 'ads', 'guidelines_en', 'No misleading claims, no adult content, no contact numbers in creatives. Ads go live after review.', 'textarea', 'Ad guidelines (English)', NULL, NULL, 126, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(127, 'ads', 'guidelines_hi', '', 'textarea', 'Ad guidelines (Hindi)', NULL, NULL, 127, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(128, 'media', 'max_upload_kb', '8192', 'int', 'Max image upload (KB)', NULL, NULL, 128, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(129, 'media', 'chat_max_kb', '10240', 'int', 'Max chat attachment (KB)', NULL, NULL, 129, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(130, 'media', 'max_side_px', '2000', 'int', 'Resize images to max side (px)', NULL, NULL, 130, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(131, 'media', 'webp_quality', '82', 'int', 'WebP quality (1–100)', NULL, NULL, 131, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(132, 'seo', 'title_template', '{title} | {site}', 'string', 'Title template', NULL, NULL, 132, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(133, 'seo', 'default_description', 'Find and book verified local influencers in your city. Safe payments, GST invoices, Hindi & English.', 'textarea', 'Default meta description', NULL, NULL, 133, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(134, 'seo', 'default_og_image', 'brand/android-chrome-512.png', 'image', 'Default share image', NULL, NULL, 134, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(135, 'blog', 'enabled', '1', 'bool', 'Blog is on', 'Off = /blog pages give 404 and leave the sitemap', NULL, 135, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(136, 'blog', 'show_in_menus', '1', 'bool', 'Show “Blog” in website menus & footer', 'Off = blog stays live and indexed for Google, but visitors don’t see a menu link', NULL, 136, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(137, 'blog', 'indexable', '1', 'bool', 'Let Google index the blog', 'Off = noindex on every blog page', NULL, 137, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(138, 'blog', 'in_sitemap', '1', 'bool', 'Put blog posts in sitemap.xml', NULL, NULL, 138, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(139, 'blog', 'in_llms', '1', 'bool', 'Mention the blog in llms.txt (AI search)', NULL, NULL, 139, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(140, 'seo', 'blog_title', 'Kuyoto Blog — creator marketing for Bharat', 'string', 'Blog title', NULL, NULL, 140, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(141, 'seo', 'blog_description', '', 'textarea', 'Blog description', NULL, NULL, 141, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(142, 'seo', 'robots_txt', 'User-agent: *\nAllow: /\nDisallow: /app\nDisallow: /creator\nDisallow: /pay\nDisallow: /api', 'code', 'robots.txt', NULL, NULL, 142, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(143, 'seo', 'llms_txt', '', 'code', 'llms.txt', 'Khali = auto-generate', NULL, 143, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(144, 'seo', 'ga4_id', '', 'string', 'Google Analytics 4 ID', NULL, NULL, 144, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(145, 'seo', 'google_site_verification', '', 'string', 'Google site verification', NULL, NULL, 145, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(146, 'seo', 'head_scripts', '', 'code', 'Extra <head> scripts', NULL, NULL, 146, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(147, 'seo', 'body_scripts', '', 'code', 'Extra <body> scripts', NULL, NULL, 147, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(148, 'seo', 'thin_page_min_results', '3', 'int', 'Noindex city/category pages with fewer creators than', NULL, NULL, 148, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(149, 'seo', 'index_non_production', '0', 'bool', 'Allow indexing on non-production', NULL, NULL, 149, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(150, 'ai', 'best_times', '[\"12:30\",\"19:30\",\"21:00\"]', 'list', 'Suggested posting times', NULL, NULL, 150, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(151, 'analytics', 'retention_days', '400', 'int', 'Keep raw analytics events (days)', NULL, NULL, 151, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(152, 'security', 'login_per_minute', '5', 'int', 'Login attempts / minute', NULL, NULL, 152, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(153, 'security', 'register_per_hour', '10', 'int', 'Signups / hour / IP', NULL, NULL, 153, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(154, 'security', 'chat_per_minute', '30', 'int', 'Chat messages / minute', NULL, NULL, 154, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(155, 'security', 'otp_login', '1', 'bool', 'Allow OTP login', NULL, NULL, 155, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(156, 'security', 'otp_minutes', '10', 'int', 'OTP valid for (minutes)', NULL, NULL, 156, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(157, 'security', 'otp_per_hour', '5', 'int', 'OTPs / hour', NULL, NULL, 157, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(158, 'security', 'csp_extra', '', 'string', 'Extra CSP sources', NULL, NULL, 158, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(159, 'admin', 'ip_allowlist', '[]', 'list', 'Admin IP allow-list', 'Khali = koi bhi IP. Galat IP daala to lock ho jaoge!', NULL, 159, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(160, 'admin', 'login_per_minute', '5', 'int', 'Admin login attempts / minute', NULL, NULL, 160, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(161, 'admin', 'session_idle_minutes', '60', 'int', 'Admin idle logout (minutes)', NULL, NULL, 161, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(162, 'cms', 'revisions_keep', '50', 'int', 'Page revisions to keep', NULL, NULL, 162, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(163, 'cms', 'comments_auto_approve', '0', 'bool', 'Auto-approve blog comments', NULL, NULL, 163, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(164, 'support', 'macros', '{\"Payment pending\":\"Payments can take up to 30 minutes to update. If money was deducted and the booking still shows unpaid after that, share the UPI reference and we will fix it.\",\"Payout timeline\":\"Payouts reach your bank\\/UPI within 1–3 working days after approval.\"}', 'json', 'Reply macros', '{\"Title\": \"Reply text\"}', NULL, 164, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(165, 'tool', 'trial_plan', 'creator-pro', 'string', 'Plan used for the free trial', NULL, NULL, 165, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(166, 'tool', 'ledger_categories', '[\"Brand deal\",\"Kuyoto payout\",\"Affiliate\",\"Equipment\",\"Travel\",\"Software\",\"Other\"]', 'list', 'Ledger categories', NULL, NULL, 166, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(167, 'auth', 'brand_types', '{\"local_business\":\"Local business \\/ shop\",\"restaurant\":\"Restaurant \\/ café\",\"d2c\":\"D2C brand\",\"agency\":\"Agency\",\"event\":\"Event \\/ college\",\"other\":\"Other\"}', 'json', 'Brand types', NULL, NULL, 167, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(168, 'auth', 'google_enabled', '0', 'bool', 'Show “Continue with Google” on login & sign-up', 'Google Cloud Console → Credentials → OAuth client (Web). Redirect URL: https://YOUR-DOMAIN/auth/google/callback', NULL, 168, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(169, 'auth', 'google_client_id', '', 'string', 'Google OAuth client ID', 'Khali = .env ka GOOGLE_CLIENT_ID use hoga', NULL, 169, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(170, 'auth', 'google_client_secret', '', 'secret', 'Google OAuth client secret', 'Encrypted save hota hai. Khali chhodne par purana secret rehta hai', NULL, 170, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(171, 'auth', 'otp_login', '1', 'bool', 'Allow login with a one-time code (phone/email)', NULL, NULL, 171, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(172, 'auth', 'sms_driver', 'log', 'select', 'SMS for OTP', 'log = sirf log file (testing). msg91 = asli SMS', '{\"log\":\"Test mode (log file)\",\"msg91\":\"MSG91 (real SMS)\"}', 172, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(173, 'auth', 'msg91_key', '', 'secret', 'MSG91 auth key', 'msg91.com → API → Auth key', NULL, 173, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(174, 'auth', 'msg91_template', '', 'string', 'MSG91 OTP template ID', 'DLT approved OTP template', NULL, 174, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(175, 'auth', 'brand_signup_open', '1', 'bool', 'Brands can sign up', 'Off = sirf login, naya brand account nahi banega', NULL, 175, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(176, 'auth', 'creator_signup_open', '1', 'bool', 'Creators can sign up', 'Off = sirf login, naya creator account nahi banega', NULL, 176, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(177, 'pricing', 'first_booking_percent', '10', 'percent', 'First booking offer for new brands (% off)', 'Bina code apne aap. Kuyoto ki fee se kat-ta hai — creator ki kamai poori. 0 = band', NULL, 177, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(178, 'pricing', 'first_booking_cap', '50000', 'money', 'First booking offer — max discount (₹)', NULL, NULL, 178, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(179, 'pricing', 'value_badges', '1', 'bool', 'Show “Great value” badges', 'Jo creator fair price se kam rate rakhte hain unke card par badge — zyada clicks', NULL, 179, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(180, 'pricing', 'fair_k', '220', 'int', 'Fair price base (K, ₹)', 'Formula: ₹K × (followers/1000)^0.62 × engagement × city tier × category × deliverable. Badha do = sab suggested price upar', NULL, 180, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(181, 'pricing', 'baseline_engagement', '3', 'int', 'Normal engagement rate (%)', NULL, NULL, 181, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(182, 'pricing', 'tier1_x', '1.3', 'string', 'Tier-1 city multiplier', 'Metro cities ka rate x', NULL, 182, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(183, 'pricing', 'tier3_x', '0.8', 'string', 'Tier-3 town multiplier', NULL, NULL, 183, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(184, 'pricing', 'category_x', '{\"fashion\":1.15,\"tech\":1.2,\"finance\":1.3,\"beauty\":1.1}', 'json', 'Category multipliers', 'category slug => multiplier', NULL, 184, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(185, 'pricing', 'deliverable_x', '{\"reel\":1,\"story\":0.4,\"post\":0.7,\"carousel\":0.8,\"youtube_video\":2.5,\"youtube_short\":0.8,\"visit\":1.3,\"event\":2,\"ugc\":0.9}', 'json', 'Deliverable multipliers', NULL, NULL, 185, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(186, 'geo', 'only_live_cities', '1', 'bool', 'Only LIVE cities are bookable', 'Superadmin → Locations me jo city LIVE hai sirf wahi creators search/booking me. Baaki cities me “Vote for your city”', NULL, 186, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(187, 'geo', 'nearby_km', '150', 'int', '“Live cities near you” suggestion radius (km)', 'Sirf suggestion ke liye (jab user ki city live nahi hai)', NULL, 187, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(188, 'geo', 'area_km', '40', 'int', 'Feed area (km)', 'Home, feed aur search me sirf user ki city + itne km ke andar wale creators. Doosri city dekhni ho to user filter lagata hai', NULL, 188, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(189, 'geo', 'ask_location', '1', 'bool', 'Offer “Use my location” on the website', 'Browser permission sirf button tap karne par maangi jaati hai', NULL, 189, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(190, 'geo', 'capture_venue', '1', 'bool', 'Ask brands for the shoot location when booking', 'Brand apni live location (GPS) ya address de sakta hai; creator ko payment ke baad dikhti hai', NULL, 190, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(191, 'geo', 'venue_required', '0', 'bool', 'Shoot location is required for on-site bookings', NULL, NULL, 191, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(192, 'push', 'enabled', '1', 'bool', 'Browser push notifications', 'Booking, message, payment alerts browser me — site band ho tab bhi. Keys apne aap banti hain', NULL, 192, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(193, 'push', 'ttl_seconds', '86400', 'int', 'Keep undelivered push for (seconds)', 'Phone offline ho to itni der tak try hota hai', NULL, 193, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(194, 'push', 'muted_events', '[]', 'list', 'Events that never send a push', 'Ek line me ek event key, jaise chat.message', NULL, 194, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(195, 'growth', 'interest_tracking', '1', 'bool', 'Learn each person\'s interests', 'Kaunsi category/city dekhte hain, shortlist, book karte hain — usse \"Picked for you\" aur suggestions', NULL, 195, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(196, 'growth', 'interest_alerts', '1', 'bool', 'Interest-based notifications', 'Naya creator (brand ki pasand ki category + city) / naya campaign (creator ki niche) par alert', NULL, 196, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(197, 'growth', 'interest_alert_hours', '20', 'int', 'Max one suggestion alert per person every (hours)', NULL, NULL, 197, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(198, 'growth', 'interest_alert_batch', '300', 'int', 'Max people alerted per event', NULL, NULL, 198, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(199, 'performance', 'buffer_analytics', '1', 'bool', 'Batch page-view analytics (less database load)', 'Profile views / searches cache me jama hokar har minute ek saath save hote hain. Cron (schedule:run) chalna chahiye', NULL, 199, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(200, 'system', 'update_manifest_url', '', 'string', 'Update server (latest.json URL)', 'https link to a small JSON: {\"version\":\"1.8.0\",\"url\":\"https://…zip\",\"notes\":\"…\"}. Site Doctor checks it and can install with one click', NULL, 200, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(201, 'maintenance', 'auto_fix', '1', 'bool', 'Nightly auto-fix', 'Every night Site Doctor runs the safe fixes (clear cache, sitemap, clean-up, log archive) for anything that is red/yellow', NULL, 201, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(202, 'maintenance', 'auto_update', '0', 'bool', 'Auto-install new versions', 'When the update server has a newer version, install it at night (a backup is made first; rollback from System). Off = you click Install yourself', NULL, 202, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(203, 'maintenance', 'email_alerts', '1', 'bool', 'Email me when something breaks', 'Daily health check emails the owner if anything is red', NULL, 203, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(204, 'maintenance', 'alert_email', '', 'string', 'Alert email (optional)', 'Empty = every superadmin email', NULL, 204, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(205, 'system', 'update_url', '', 'string', 'Update download URL (optional)', 'Jahan aap naye Kuyoto ZIP rakhte ho (https). System page par “Download latest” button aayega', NULL, 205, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(206, 'performance', 'buffer_counters', '1', 'bool', 'Batch view counters (faster under heavy traffic)', 'Profile views / search appearances DB me har minute ek saath likhe jaate hain', NULL, 206, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(207, 'performance', 'search_cache_seconds', '60', 'int', 'Cache public search results (seconds)', 'Logged-out visitors ke liye same search dobara DB nahi chalayega. 0 = off', NULL, 207, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(208, 'trust', 'face_detect', '1', 'bool', 'Face photo must show a real face', 'Runs on the phone (self-hosted, free). Stops logos, menus, posters and food photos as the face photo.', NULL, 208, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(209, 'trust', 'no_face_message', '', 'text', 'Message when no face is found', 'Blank = default message', NULL, 209, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(210, 'security', 'shield', '1', 'bool', 'Firewall (block hacking attempts)', 'SQL injection, XSS, .env/.git/wp-admin probes, hacking tools — 403 + IP ban', NULL, 210, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(211, 'security', 'ban_after_hits', '5', 'int', 'Ban an IP after this many attacks (10 min)', NULL, NULL, 211, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(212, 'security', 'ban_minutes', '60', 'int', 'IP ban length (minutes)', NULL, NULL, 212, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(213, 'security', 'max_requests_per_minute', '240', 'int', 'Max page requests per IP per minute', 'Flood/DDoS guard. 0 = off', NULL, 213, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(214, 'security', 'ip_blocklist', '[]', 'list', 'Blocked IPs / ranges', 'Ek line me ek: 1.2.3.4 ya 1.2.3.0/24', NULL, 214, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(215, 'security', 'ip_allowlist', '[]', 'list', 'Never-ban IPs (your office)', 'Ek line me ek IP', NULL, 215, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(216, 'security', 'captcha', '0', 'bool', 'Bot check (Cloudflare Turnstile) on sign-up / login / booking', 'Keys: Superadmin → Integrations', NULL, 216, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(217, 'security', 'block_disposable_email', '1', 'bool', 'Block temporary email addresses at sign-up', NULL, NULL, 217, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(218, 'security', 'blocked_email_domains', '[\"mailinator.com\",\"guerrillamail.com\",\"guerrillamail.info\",\"sharklasers.com\",\"10minutemail.com\",\"tempmail.com\",\"temp-mail.org\",\"yopmail.com\",\"trashmail.com\",\"getnada.com\",\"dispostable.com\",\"maildrop.cc\",\"mintemail.com\",\"throwawaymail.com\",\"fakeinbox.com\",\"mohmal.com\",\"emailondeck.com\",\"tempail.com\",\"moakt.com\",\"mail.tm\",\"tmail.ws\",\"burnermail.io\",\"mailnesia.com\",\"spamgourmet.com\",\"tempr.email\",\"discard.email\",\"inboxkitten.com\",\"emailfake.com\",\"byom.de\",\"cs.email\"]', 'list', 'Blocked email domains', NULL, NULL, 218, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(219, 'security', 'max_signups_per_device', '3', 'int', 'Max new accounts per device per day', '0 = off', NULL, 219, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(220, 'security', 'booking_risk', '1', 'bool', 'Fake-booking risk check', 'Har booking request ka risk score: naya account, unverified phone, temp email, burst, same device as creator…', NULL, 220, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(221, 'security', 'risk_hold', '55', 'int', 'Risk score to hold a request for review', 'Held request creator ko tab tak nahi dikhti jab tak aap Security page se approve na karo', NULL, 221, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(222, 'security', 'risk_block', '85', 'int', 'Risk score to refuse a request', NULL, NULL, 222, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(223, 'security', 'max_open_requests', '6', 'int', 'Max unpaid open requests per brand', NULL, NULL, 223, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(224, 'security', 'max_requests_per_hour', '8', 'int', 'Max booking requests per brand per hour', NULL, NULL, 224, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(225, 'protect', 'disable_right_click', '0', 'bool', 'Block right-click menu', 'Visitors ko right-click menu nahi milega (input boxes me chalega)', NULL, 225, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(226, 'protect', 'disable_devtools_keys', '0', 'bool', 'Block inspect shortcuts', 'F12, Ctrl+Shift+I / J / C, Ctrl+U, Cmd+Option+I band. Note: ye sirf aam logon ko rokta hai — asli security server par hai', NULL, 226, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(227, 'protect', 'disable_copy', '0', 'bool', 'Block copy / cut of page text', 'Input boxes (forms) me copy chalega', NULL, 227, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(228, 'protect', 'disable_paste', '0', 'bool', 'Block paste in forms', 'Password aur OTP boxes me paste hamesha chalega', NULL, 228, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(229, 'protect', 'disable_select', '0', 'bool', 'Block text selection', NULL, NULL, 229, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(230, 'protect', 'disable_image_drag', '1', 'bool', 'Block dragging / saving images by drag', NULL, NULL, 230, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(231, 'protect', 'scope', 'public', 'select', 'Where protection applies', 'Admin panel par kabhi nahi lagta', '{\"public\":\"Public website only\",\"all\":\"Website + brand & creator dashboards\"}', 231, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(232, 'protect', 'message', 'This action is disabled on Kuyoto.', 'string', 'Message shown when something is blocked', 'Khali = koi message nahi', NULL, 232, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(233, 'features', 'wallet', 'true', 'json', 'Wallet & top-ups', NULL, NULL, 233, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(234, 'features', 'open_campaigns', 'true', 'json', 'Open campaigns', NULL, NULL, 234, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(235, 'features', 'ads_enabled', 'true', 'json', 'Self-serve ads (D3)', NULL, NULL, 235, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(236, 'features', 'management_tool', 'true', 'json', 'Creator management tool (Pro)', NULL, NULL, 236, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(237, 'features', 'google_login', 'false', 'json', 'Google login', '.env me GOOGLE_CLIENT_ID chahiye', NULL, 237, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(238, 'features', 'turnstile', 'false', 'json', 'Cloudflare Turnstile captcha', '.env me TURNSTILE keys chahiye', NULL, 238, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(239, 'features', 'video_upload', 'false', 'json', 'Video uploads (D8)', NULL, NULL, 239, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(240, 'features', 'waitlist_mode', 'false', 'json', 'Waitlist mode (homepage = waitlist)', NULL, NULL, 240, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(241, 'features', 'auto_contact_detection', 'true', 'json', 'Auto-detect contact details', NULL, NULL, 241, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(242, 'features', 'brand_advanced_tools', 'false', 'json', 'Brand panel: agency tools', 'Budget planner, sales links, clients, team, ads, gift cards, events — sirf agency/badi brands ke liye. Band = brand panel simple rehta hai', NULL, 242, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(243, 'features', 'chat', 'false', 'json', 'Brand–creator messages', 'Band (default): brand aur creator aapas me message nahi kar sakte — sab kuch booking page par (brief, delivery, revision note). On karoge to Messages wapas aa jayega', NULL, 243, '2026-11-25 07:30:55', '2026-11-25 07:30:55'),
(244, 'features', 'chat_allow_contact_after_paid', 'false', 'json', 'Allow contact sharing after booking is paid', NULL, NULL, 244, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(245, 'features', 'unpaid_dues_lock', 'false', 'json', 'Lock creators with unpaid commission', NULL, NULL, 245, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(246, 'features', 'ai_match', 'false', 'json', 'AI creator match (brands)', 'AI key .env me chahiye', NULL, 246, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(247, 'features', 'ai_captions', 'false', 'json', 'AI captions & ideas (creators)', NULL, NULL, 247, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(248, 'features', 'api_access', 'false', 'json', 'Public API (v1)', NULL, NULL, 248, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(249, 'features', 'link_in_bio', 'true', 'json', 'Link-in-bio page (kuyoto.in/l/username)', NULL, NULL, 249, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(250, 'features', 'calendar', 'true', 'json', 'Creator booking calendar + Google Calendar feed', NULL, NULL, 250, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(251, 'features', 'auto_reply', 'true', 'json', 'Creator auto-reply & saved replies', NULL, NULL, 251, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(252, 'features', 'creator_levels', 'true', 'json', 'Creator levels (lower commission at higher levels)', NULL, NULL, 252, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(253, 'features', 'squads', 'true', 'json', 'Collab squads (creators sell together)', NULL, NULL, 253, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(254, 'features', 'income_certificate', 'true', 'json', 'Income certificate PDF for creators', NULL, NULL, 254, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(255, 'features', 'learning', 'true', 'json', 'Learning lessons', NULL, NULL, 255, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(256, 'features', 'leaderboard', 'true', 'json', 'Public creator leaderboard', NULL, NULL, 256, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(257, 'features', 'reports', 'true', 'json', 'Campaign results report (views, likes, reach)', NULL, NULL, 257, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(258, 'features', 'repeat_booking', 'true', 'json', 'One-tap repeat booking', NULL, NULL, 258, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(259, 'features', 'team_members', 'true', 'json', 'Brand team members', NULL, NULL, 259, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(260, 'features', 'bulk_booking', 'true', 'json', 'Bulk booking (one brief, many creators)', NULL, NULL, 260, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(261, 'features', 'budget_planner', 'true', 'json', 'Budget planner', NULL, NULL, 261, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(262, 'features', 'barter', 'true', 'json', 'Barter / product-only collabs', NULL, NULL, 262, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(263, 'features', 'visit_checkin', 'true', 'json', 'Store-visit location check-in', NULL, NULL, 263, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(264, 'features', 'retainers', 'true', 'json', 'Monthly packages (retainers)', NULL, NULL, 264, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(265, 'features', 'agency_mode', 'true', 'json', 'Agency clients', NULL, NULL, 265, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(266, 'features', 'draft_approval', 'true', 'json', 'Draft approval before posting', NULL, NULL, 266, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(267, 'features', 'agreements', 'true', 'json', 'Booking agreement PDF', NULL, NULL, 267, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(268, 'features', 'milestone_release', 'false', 'json', 'Advance release to creator when work starts', 'Kitna % — Add-on features settings me', NULL, 268, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(269, 'features', 'instant_payout', 'false', 'json', 'Instant payout (with fee)', 'Payout gateway chalu hone ke baad ON karein', NULL, 269, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(270, 'features', 'gift_cards', 'true', 'json', 'Gift cards', NULL, NULL, 270, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(271, 'features', 'cashback', 'false', 'json', 'Wallet cashback for brands', NULL, NULL, 271, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(272, 'features', 'referral_contest', 'true', 'json', 'Referral contests', NULL, NULL, 272, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(273, 'features', 'ambassadors', 'true', 'json', 'City ambassadors', NULL, NULL, 273, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(274, 'features', 'events', 'true', 'json', 'Events & meetups', NULL, NULL, 274, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(275, 'features', 'tracked_links', 'true', 'json', 'Tracked links & per-sale commission', NULL, NULL, 275, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(276, 'features', 'brief_helper', 'true', 'json', 'Brief writing helper', NULL, NULL, 276, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(277, 'features', 'voice_brief', 'true', 'json', 'Speak-to-type brief (Hindi/English)', NULL, NULL, 277, '2026-11-25 07:30:56', '2026-11-25 07:30:56');
INSERT INTO `settings` (`id`, `group`, `key`, `value`, `type`, `label`, `help`, `options`, `sort`, `created_at`, `updated_at`) VALUES
(278, 'features', 'support_bot', 'true', 'json', 'Help answers before opening a ticket', NULL, NULL, 278, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(279, 'features', 'pwa', 'true', 'json', 'Install as app (PWA)', NULL, NULL, 279, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(280, 'features', 'whatsapp_bot', 'false', 'json', 'WhatsApp replies (ACCEPT / REJECT)', 'WHATSAPP_* keys .env me chahiye', NULL, 280, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(281, 'features', 'social_stats', 'false', 'json', 'Auto-fetch follower counts', 'YOUTUBE_API_KEY .env me chahiye', NULL, 281, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(282, 'features', 'personal_home', 'true', 'json', 'Personal home after login', 'Login ke baad brand/creator ko marketing page ki jagah apna home dikhta hai', NULL, 282, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(283, 'features', 'mobile_push', 'true', 'json', 'Phone notifications for the mobile app', 'FCM keys ke bina sirf log me likhta hai', NULL, 283, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(284, 'features', 'kyc_auto', 'false', 'json', 'Instant PAN check (KYC provider)', 'Provider Add-on features settings me chunein', NULL, 284, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(285, 'features', 'authenticity_score', 'true', 'json', 'Audience quality score on creator profiles (admin + brands)', NULL, NULL, 285, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(286, 'addons', 'level_tiers', '[{\"key\":\"rising\",\"name\":\"Rising\",\"min_bookings\":0,\"min_rating\":0,\"commission_discount\":0},{\"key\":\"pro\",\"name\":\"Pro\",\"min_bookings\":5,\"min_rating\":4.2,\"commission_discount\":1},{\"key\":\"star\",\"name\":\"Star\",\"min_bookings\":20,\"min_rating\":4.5,\"commission_discount\":2},{\"key\":\"legend\",\"name\":\"Legend\",\"min_bookings\":50,\"min_rating\":4.7,\"commission_discount\":3}]', 'json', 'Creator levels', 'commission_discount = commission me kitne % point kam', NULL, 286, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(287, 'addons', 'bio_max_links', '12', 'int', 'Max links on a link-in-bio page', NULL, NULL, 287, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(288, 'addons', 'squad_max_members', '5', 'int', 'Max creators in a squad', NULL, NULL, 288, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(289, 'addons', 'leaderboard_size', '20', 'int', 'Creators shown on the leaderboard', NULL, NULL, 289, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(290, 'addons', 'barter_fee', '0', 'money', 'Platform fee for a barter collab (₹, paid by brand from wallet)', '0 = free', NULL, 290, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(291, 'addons', 'checkin_max_distance_m', '300', 'int', 'Store check-in counts within (metres)', NULL, NULL, 291, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(292, 'addons', 'advance_release_percent', '30', 'percent', 'Advance released to creator when work starts (%)', NULL, NULL, 292, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(293, 'addons', 'advance_min_amount', '500000', 'money', 'Advance only for bookings above (₹)', NULL, NULL, 293, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(294, 'addons', 'instant_fee_percent', '2', 'percent', 'Instant payout fee %', NULL, NULL, 294, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(295, 'addons', 'instant_min_fee', '1000', 'money', 'Instant payout minimum fee (₹)', NULL, NULL, 295, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(296, 'addons', 'cashback_percent', '2', 'percent', 'Brand cashback % of booking total', NULL, NULL, 296, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(297, 'addons', 'cashback_max', '50000', 'money', 'Max cashback per booking (₹)', NULL, NULL, 297, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(298, 'addons', 'ambassador_bounty', '10000', 'money', 'Ambassador reward per recruited creator\'s first completed booking (₹)', NULL, NULL, 298, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(299, 'addons', 'tracked_commission_percent', '5', 'percent', 'Default per-sale commission for tracked links', NULL, NULL, 299, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(300, 'addons', 'bulk_max', '20', 'int', 'Max creators in one bulk booking', NULL, NULL, 300, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(301, 'addons', 'report_reminder_days', '3', 'int', 'Ask creators for results after (days)', NULL, NULL, 301, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(302, 'home', 'brand_rails', '[\"for_you\",\"categories\",\"nearby\",\"trending\",\"top_rated\",\"budget\",\"new\",\"events\",\"learn\"]', 'json', 'Brand home: rows and their order', 'Row hatane ke liye naam hata do. Options: for_you (interest se), categories, nearby, trending, top_rated, budget, new, events, learn', NULL, 302, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(303, 'home', 'creator_rails', '[\"standing\",\"campaigns\",\"category_top\",\"trending\",\"city_rising\",\"events\",\"learn\"]', 'json', 'Creator home: rows and their order', 'Options: standing, campaigns, category_top, trending, city_rising, events, learn', NULL, 303, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(304, 'home', 'rail_size', '10', 'int', 'Creators per row (4–16)', NULL, NULL, 304, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(305, 'home', 'hide_other_audience', '1', 'bool', 'Hide the other side\'s pages and \"join\" buttons after login', 'Brand ko creator-join wali cheezein nahi dikhengi, aur creator ko brand wali', NULL, 305, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(306, 'addons', 'kyc_provider', 'manual', 'string', 'KYC provider', 'manual = team checks · api = KYC_API_URL/KEY in .env · fake = testing only', NULL, 306, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(307, 'addons', 'social_sync_days', '7', 'int', 'Refresh follower counts every (days)', NULL, NULL, 307, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(308, 'addons', 'pwa_prompt_after', '2', 'int', 'Show “Install app” after this many visits', NULL, NULL, 308, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(309, 'api', 'token_days', '90', 'int', 'App login stays valid for (days)', '0 = hamesha', NULL, 309, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(310, 'api', 'min_app_version', '1.0.0', 'string', 'Minimum app version (older apps are asked to update)', NULL, NULL, 310, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(311, 'api', 'app_per_minute', '300', 'int', 'API calls per minute per logged-in app', NULL, NULL, 311, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(312, 'api', 'guest_per_minute', '120', 'int', 'API calls per minute per guest IP', NULL, NULL, 312, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(313, 'i18n', 'enabled_locales', '[\"en\",\"hing\",\"hi\"]', 'list', 'Languages shown on the site', 'en (English), hing (Hinglish), hi, bho, mr, bn, ta, te, gu — ek line me ek. Naye bhasha ke shabd Translations page par bharein.', NULL, 313, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(314, 'i18n', 'default_locale', 'en', 'string', 'Default language', NULL, NULL, 314, '2026-11-25 07:30:56', '2026-11-25 07:30:56'),
(315, 'verification', 'matrix', '{\"creator\":{\"directory.listed\":[],\"booking.receive\":[],\"payout.request\":[\"phone\",\"kyc\",\"bank\"],\"badge.verified\":[\"social\",\"kyc\"],\"ads.create\":[\"phone\"],\"campaign.apply\":[],\"media.video_upload\":[]},\"brand\":{\"booking.create\":[\"phone\"],\"campaign.publish\":[\"phone\"],\"ads.create\":[\"phone\"],\"chat.start\":[]}}', 'matrix', 'Verification rules', NULL, NULL, 315, '2026-11-25 07:30:56', '2026-11-25 07:30:56');

-- --------------------------------------------------------

--
-- Table structure for table `setting_history`
--

DROP TABLE IF EXISTS `setting_history`;
CREATE TABLE IF NOT EXISTS `setting_history` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_id` bigint UNSIGNED NOT NULL,
  `old_value` text COLLATE utf8mb4_unicode_ci,
  `new_value` text COLLATE utf8mb4_unicode_ci,
  `admin_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `setting_history_setting_id_foreign` (`setting_id`),
  KEY `setting_history_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shortlists`
--

DROP TABLE IF EXISTS `shortlists`;
CREATE TABLE IF NOT EXISTS `shortlists` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `shortlists_user_id_foreign` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shortlist_items`
--

DROP TABLE IF EXISTS `shortlist_items`;
CREATE TABLE IF NOT EXISTS `shortlist_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `shortlist_id` bigint UNSIGNED NOT NULL,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `shortlist_items_shortlist_id_influencer_id_unique` (`shortlist_id`,`influencer_id`),
  KEY `shortlist_items_influencer_id_foreign` (`influencer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `showcase_items`
--

DROP TABLE IF EXISTS `showcase_items`;
CREATE TABLE IF NOT EXISTS `showcase_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` varchar(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand_logo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `creator_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `influencer_id` bigint UNSIGNED DEFAULT NULL,
  `city` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cover` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gallery` json DEFAULT NULL,
  `reel_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quote` text COLLATE utf8mb4_unicode_ci,
  `person_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `person_role` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `person_photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rating` tinyint UNSIGNED DEFAULT NULL,
  `metrics` json DEFAULT NULL,
  `body` longtext COLLATE utf8mb4_unicode_ci,
  `places` json DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'published',
  `sort` int UNSIGNED NOT NULL DEFAULT '0',
  `views` int UNSIGNED NOT NULL DEFAULT '0',
  `done_on` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `showcase_items_public_id_unique` (`public_id`),
  UNIQUE KEY `showcase_items_slug_unique` (`slug`),
  KEY `showcase_items_influencer_id_foreign` (`influencer_id`),
  KEY `showcase_items_status_type_sort_index` (`status`,`type`,`sort`),
  KEY `showcase_items_type_index` (`type`),
  KEY `showcase_items_status_index` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `showcase_items`
--

INSERT INTO `showcase_items` (`id`, `public_id`, `type`, `title`, `slug`, `brand_name`, `brand_logo`, `brand_url`, `creator_name`, `influencer_id`, `city`, `category`, `cover`, `gallery`, `reel_url`, `quote`, `person_name`, `person_role`, `person_photo`, `rating`, `metrics`, `body`, `places`, `is_featured`, `status`, `sort`, `views`, `done_on`, `created_at`, `updated_at`) VALUES
(1, '01M89CQ4YN7Q2KJ4AAZ7X1DJE6', 'brand', NULL, NULL, 'Sharma Sweets', 'images/demo/brands/sharma-sweets.svg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 0, 'published', 0, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(2, '01M89CQ4YPNG98EJM6VT9QSA0P', 'brand', NULL, NULL, 'Chai Adda', 'images/demo/brands/chai-adda.svg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 0, 'published', 10, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(3, '01M89CQ4YRDCZN8CJMK40R0YFP', 'brand', NULL, NULL, 'GLOW salon', 'images/demo/brands/glow-salon.svg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 0, 'published', 20, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(4, '01M89CQ4YT19A7WQ8SKVJZ56FE', 'brand', NULL, NULL, 'FITZONE', 'images/demo/brands/fitzone.svg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 0, 'published', 30, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(5, '01M89CQ4YWM4FD8TMBQV5S60X5', 'brand', NULL, NULL, 'Kashi Kulfi', 'images/demo/brands/kashi-kulfi.svg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 0, 'published', 40, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(6, '01M89CQ4YYZ2EJ06G6KEKZXRP9', 'brand', NULL, NULL, 'urban threads', 'images/demo/brands/urban-threads.svg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 0, 'published', 50, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(7, '01M89CQ4Z051TVZWSX71E9CJZE', 'brand', NULL, NULL, 'Bake House', 'images/demo/brands/bake-house.svg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 0, 'published', 60, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(8, '01M89CQ4Z28642ZPARRGWRJ3D8', 'brand', NULL, NULL, 'Pathshala Classes', 'images/demo/brands/pathshala.svg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 0, 'published', 70, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(9, '01M89CQ4Z643E5QTST2GP65ZKM', 'reel', 'Diwali mithai box reel', NULL, 'Sharma Sweets', 'images/demo/brands/sharma-sweets.svg', NULL, NULL, 2, 'Varanasi', 'Food', 'images/placeholders/face-1.svg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[{\"label\": \"views\", \"value\": \"48K\"}]', NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 1, 'published', 0, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(10, '01M89CQ4Z8D4R068ASG00JZH3T', 'reel', 'Opening-day reel for a 6-table café', NULL, 'Chai Adda', 'images/demo/brands/chai-adda.svg', NULL, NULL, 1, 'Varanasi', 'Food', 'images/placeholders/face-2.svg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[{\"label\": \"walk-ins\", \"value\": \"3.1×\"}]', NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 1, 'published', 10, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(11, '01M89CQ4ZAA80TNK2RX8AVZ38A', 'reel', 'Bridal makeover before / after', NULL, 'GLOW salon', 'images/demo/brands/glow-salon.svg', NULL, NULL, 3, 'Varanasi', 'Beauty', 'images/placeholders/face-3.svg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[{\"label\": \"views\", \"value\": \"22K\"}]', NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 0, 'published', 20, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(12, '01M89CQ4ZC4KQXQTTFJR6XBKNM', 'reel', '30-day transformation story', NULL, 'FITZONE', 'images/demo/brands/fitzone.svg', NULL, NULL, 4, 'Varanasi', 'Fitness', 'images/placeholders/face-4.svg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[{\"label\": \"new members\", \"value\": \"61\"}]', NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 0, 'published', 30, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(13, '01M89CQ4ZE6RYBQBK6554YR7ZD', 'reel', 'Ghat-side kulfi taste test', NULL, 'Kashi Kulfi', 'images/demo/brands/kashi-kulfi.svg', NULL, NULL, 9, 'Varanasi', 'Food', 'images/placeholders/face-5.svg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[{\"label\": \"views\", \"value\": \"95K\"}]', NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 0, 'published', 40, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(14, '01M89CQ4ZGFWYYR6A4CA3G4NHY', 'case_study', 'How a 6-table café filled up on opening week', 'how-a-6-table-cafe-filled-up-on-opening-week', 'Chai Adda', 'images/demo/brands/chai-adda.svg', NULL, NULL, 1, 'Varanasi', 'Food', 'images/placeholders/face-7.svg', NULL, NULL, 'We booked one local creator and the whole lane knew about us by Sunday.', 'Rohit Gupta', 'Owner, Chai Adda', NULL, NULL, '[{\"label\": \"walk-ins\", \"value\": \"3.1×\"}, {\"label\": \"total spend\", \"value\": \"₹1,224\"}, {\"label\": \"reel views\", \"value\": \"41K\"}]', '<h2>The business</h2><p>A new 6-table café near the ghats with no Instagram following.</p><h2>What we planned</h2><p>One food creator from the same neighbourhood, one reel on opening day, an offer for the first 50 customers.</p><h2>What happened</h2><p>The reel crossed 41K views in three days and the café saw three times its expected walk-ins in the first week.</p>', '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 1, 'published', 0, 0, '2026-10-25 07:31:01', '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(15, '01M89CQ4ZKEWK5DCHR1BB181JV', 'case_study', 'Bridal season bookings from one before / after reel', 'bridal-season-bookings-from-one-before-after-reel', 'GLOW salon', 'images/demo/brands/glow-salon.svg', NULL, NULL, NULL, 'Varanasi', 'Beauty', 'images/placeholders/face-8.svg', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '[{\"label\": \"bridal enquiries\", \"value\": \"27\"}, {\"label\": \"views\", \"value\": \"22K\"}]', NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 0, 'published', 0, 0, '2026-09-25 07:31:01', '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(16, '01M89CQ4ZNKPFQ1JDVWN50S0FD', 'review', NULL, NULL, 'Sharma Sweets', 'images/demo/brands/sharma-sweets.svg', NULL, NULL, NULL, 'Varanasi', NULL, NULL, NULL, NULL, 'Booking took two minutes and I paid only after the reel was approved. Exactly what a small shop needs.', 'Neha Sharma', 'Owner, Sharma Sweets', NULL, 5, NULL, NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 1, 'published', 0, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(17, '01M89CQ4ZP96W1XGYH3HXRSJJA', 'review', NULL, NULL, 'FITZONE', 'images/demo/brands/fitzone.svg', NULL, NULL, NULL, 'Varanasi', NULL, NULL, NULL, NULL, 'The creator came to our gym, shot in one hour and the reel brought 61 new members in a month.', 'Arjun Singh', 'Founder, FITZONE', NULL, 5, NULL, NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 0, 'published', 10, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(18, '01M89CQ4ZRZDZZHP43X3GA25DK', 'review', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Varanasi', NULL, NULL, NULL, NULL, 'I get bookings from shops in my own city now — and the payout reaches my UPI on time.', 'Priya Verma', 'Food creator', NULL, 5, NULL, NULL, '[\"home\", \"work\", \"login\", \"for_brands\", \"for_creators\"]', 0, 'published', 20, 0, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01');

-- --------------------------------------------------------

--
-- Table structure for table `social_accounts`
--

DROP TABLE IF EXISTS `social_accounts`;
CREATE TABLE IF NOT EXISTS `social_accounts` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `platform` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `handle` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `followers_count` bigint UNSIGNED NOT NULL DEFAULT '0',
  `engagement_rate` decimal(5,2) DEFAULT NULL,
  `proof_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `last_synced_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `social_accounts_influencer_id_platform_unique` (`influencer_id`,`platform`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `social_accounts`
--

INSERT INTO `social_accounts` (`id`, `influencer_id`, `platform`, `handle`, `url`, `followers_count`, `engagement_rate`, `proof_path`, `verified_at`, `last_synced_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'instagram', 'aarav.eats', 'https://instagram.com/aarav.eats', 48000, 2.00, NULL, NULL, NULL, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(2, 2, 'instagram', 'ananya.styles', 'https://instagram.com/ananya.styles', 92000, 2.80, NULL, NULL, NULL, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(3, 3, 'instagram', 'kabir.fit', 'https://instagram.com/kabir.fit', 31000, 3.60, NULL, NULL, NULL, '2026-11-25 07:30:58', '2026-11-25 07:30:58'),
(4, 4, 'instagram', 'ishita.glow', 'https://instagram.com/ishita.glow', 67000, 4.40, NULL, NULL, NULL, '2026-11-25 07:30:59', '2026-11-25 07:30:59'),
(5, 5, 'instagram', 'rohan.techbhai', 'https://instagram.com/rohan.techbhai', 154000, 5.20, NULL, NULL, NULL, '2026-11-25 07:30:59', '2026-11-25 07:30:59'),
(6, 6, 'instagram', 'meera.travels', 'https://instagram.com/meera.travels', 76000, 2.00, NULL, NULL, NULL, '2026-11-25 07:30:59', '2026-11-25 07:30:59'),
(7, 7, 'instagram', 'arjun.lolz', 'https://instagram.com/arjun.lolz', 210000, 2.80, NULL, NULL, NULL, '2026-11-25 07:30:59', '2026-11-25 07:30:59'),
(8, 8, 'instagram', 'sana.bakes', 'https://instagram.com/sana.bakes', 22000, 3.60, NULL, NULL, NULL, '2026-11-25 07:30:59', '2026-11-25 07:30:59'),
(9, 9, 'instagram', 'vivek.padhai', 'https://instagram.com/vivek.padhai', 58000, 4.40, NULL, NULL, NULL, '2026-11-25 07:31:00', '2026-11-25 07:31:00'),
(10, 10, 'instagram', 'priya.home', 'https://instagram.com/priya.home', 39000, 5.20, NULL, NULL, NULL, '2026-11-25 07:31:00', '2026-11-25 07:31:00'),
(11, 11, 'instagram', 'dev.rides', 'https://instagram.com/dev.rides', 45000, 2.00, NULL, NULL, NULL, '2026-11-25 07:31:00', '2026-11-25 07:31:00'),
(12, 12, 'instagram', 'neha.mom', 'https://instagram.com/neha.mom', 18000, 2.80, NULL, NULL, NULL, '2026-11-25 07:31:00', '2026-11-25 07:31:00');

-- --------------------------------------------------------

--
-- Table structure for table `sponsored_post_orders`
--

DROP TABLE IF EXISTS `sponsored_post_orders`;
CREATE TABLE IF NOT EXISTS `sponsored_post_orders` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sponsored_post_package_id` bigint UNSIGNED NOT NULL,
  `buyer_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `buyer_id` bigint UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` longtext COLLATE utf8mb4_unicode_ci,
  `target_url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_payment',
  `payment_id` bigint UNSIGNED DEFAULT NULL,
  `blog_post_id` bigint UNSIGNED DEFAULT NULL,
  `admin_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sponsored_post_orders_public_id_unique` (`public_id`),
  KEY `sponsored_post_orders_sponsored_post_package_id_foreign` (`sponsored_post_package_id`),
  KEY `sponsored_post_orders_buyer_type_buyer_id_index` (`buyer_type`,`buyer_id`),
  KEY `sponsored_post_orders_payment_id_foreign` (`payment_id`),
  KEY `sponsored_post_orders_blog_post_id_foreign` (`blog_post_id`),
  KEY `sponsored_post_orders_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sponsored_post_packages`
--

DROP TABLE IF EXISTS `sponsored_post_packages`;
CREATE TABLE IF NOT EXISTS `sponsored_post_packages` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` json NOT NULL,
  `description` json DEFAULT NULL,
  `price` int UNSIGNED NOT NULL,
  `links` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `word_limit` smallint UNSIGNED NOT NULL DEFAULT '800',
  `turnaround_days` tinyint UNSIGNED NOT NULL DEFAULT '7',
  `link_rel` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sponsored',
  `requires_approval` tinyint(1) NOT NULL DEFAULT '1',
  `audience` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sponsored_post_packages_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sponsored_post_packages`
--

INSERT INTO `sponsored_post_packages` (`id`, `slug`, `name`, `description`, `price`, `links`, `word_limit`, `turnaround_days`, `link_rel`, `requires_approval`, `audience`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'blog-basic', '{\"en\": \"Sponsored article\"}', '{\"en\": \"One article on the Kuyoto blog with 1 do-follow-free sponsored link.\"}', 299900, 1, 800, 7, 'sponsored', 1, 'all', 1, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(2, 'blog-plus', '{\"en\": \"Sponsored article + social\"}', '{\"en\": \"Article with 2 links, shared on Kuyoto social.\"}', 599900, 2, 1200, 7, 'sponsored', 1, 'all', 1, '2026-11-25 07:30:57', '2026-11-25 07:30:57');

-- --------------------------------------------------------

--
-- Table structure for table `squads`
--

DROP TABLE IF EXISTS `squads`;
CREATE TABLE IF NOT EXISTS `squads` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `price` bigint UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `squads_slug_unique` (`slug`),
  KEY `squads_influencer_id_foreign` (`influencer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `squads`
--

INSERT INTO `squads` (`id`, `slug`, `influencer_id`, `name`, `description`, `price`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'foodie-duo', 1, 'Foodie Duo', 'Two food creators, one launch. A reel from each plus a joint story.', 250000, 1, '2026-11-25 07:31:01', '2026-11-25 07:31:01');

-- --------------------------------------------------------

--
-- Table structure for table `squad_members`
--

DROP TABLE IF EXISTS `squad_members`;
CREATE TABLE IF NOT EXISTS `squad_members` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `squad_id` bigint UNSIGNED NOT NULL,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `share_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'invited',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `squad_members_squad_id_influencer_id_unique` (`squad_id`,`influencer_id`),
  KEY `squad_members_influencer_id_foreign` (`influencer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `squad_members`
--

INSERT INTO `squad_members` (`id`, `squad_id`, `influencer_id`, `share_percent`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 60.00, 'accepted', '2026-11-25 07:31:01', '2026-11-25 07:31:01'),
(2, 1, 8, 40.00, 'accepted', '2026-11-25 07:31:01', '2026-11-25 07:31:01');

-- --------------------------------------------------------

--
-- Table structure for table `strikes`
--

DROP TABLE IF EXISTS `strikes`;
CREATE TABLE IF NOT EXISTS `strikes` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `findings` json DEFAULT NULL,
  `action` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `strikes_influencer_id_is_active_index` (`influencer_id`,`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

DROP TABLE IF EXISTS `subscriptions`;
CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscriber_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subscriber_id` bigint UNSIGNED NOT NULL,
  `plan_id` bigint UNSIGNED NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `starts_at` timestamp NOT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `trial_ends_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `payment_id` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscriptions_subscriber_type_subscriber_id_index` (`subscriber_type`,`subscriber_id`),
  KEY `subscriptions_plan_id_foreign` (`plan_id`),
  KEY `subscriptions_payment_id_foreign` (`payment_id`),
  KEY `subscriptions_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_tickets`
--

DROP TABLE IF EXISTS `support_tickets`;
CREATE TABLE IF NOT EXISTS `support_tickets` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `requester_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `requester_id` bigint UNSIGNED NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `priority` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `assigned_to` bigint UNSIGNED DEFAULT NULL,
  `last_reply_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `support_tickets_public_id_unique` (`public_id`),
  KEY `support_tickets_requester_type_requester_id_index` (`requester_type`,`requester_id`),
  KEY `support_tickets_assigned_to_foreign` (`assigned_to`),
  KEY `support_tickets_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tds_records`
--

DROP TABLE IF EXISTS `tds_records`;
CREATE TABLE IF NOT EXISTS `tds_records` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `payout_id` bigint UNSIGNED DEFAULT NULL,
  `financial_year` varchar(9) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gross` int UNSIGNED NOT NULL,
  `tds` int UNSIGNED NOT NULL,
  `pan_last4` varchar(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tds_records_influencer_id_foreign` (`influencer_id`),
  KEY `tds_records_payout_id_foreign` (`payout_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tenants`
--

DROP TABLE IF EXISTS `tenants`;
CREATE TABLE IF NOT EXISTS `tenants` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `domain` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `settings` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenants_domain_unique` (`domain`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `themes`
--

DROP TABLE IF EXISTS `themes`;
CREATE TABLE IF NOT EXISTS `themes` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scope` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'website',
  `tokens_light` json NOT NULL,
  `tokens_dark` json NOT NULL,
  `tokens_shared` json DEFAULT NULL,
  `default_mode` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'dark',
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `themes_slug_unique` (`slug`),
  KEY `themes_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `themes`
--

INSERT INTO `themes` (`id`, `name`, `slug`, `scope`, `tokens_light`, `tokens_dark`, `tokens_shared`, `default_mode`, `is_active`, `starts_at`, `ends_at`, `created_at`, `updated_at`) VALUES
(1, 'Raat Bazaar', 'raat-bazaar', 'website', '{\"bg\": \"#F5F7F1\", \"pop\": \"#F0533E\", \"info\": \"#0284C7\", \"text\": \"#0E1510\", \"brand\": \"#1FA35A\", \"accent\": \"#E8A200\", \"border\": \"#DCE3D7\", \"danger\": \"#DC2626\", \"success\": \"#16A34A\", \"surface\": \"#FFFFFF\", \"warning\": \"#D97706\", \"on-brand\": \"#FFFFFF\", \"surface-2\": \"#EEF2EA\", \"brand-text\": \"#14803F\", \"text-muted\": \"#5B6B60\", \"bg-elevated\": \"#FFFFFF\", \"brand-hover\": \"#188A4B\", \"text-inverse\": \"#F5F7F1\", \"border-strong\": \"#C3CDBD\"}', '{\"bg\": \"#0C110E\", \"pop\": \"#FF6B57\", \"info\": \"#4CC9F0\", \"text\": \"#EEF4EE\", \"brand\": \"#5BE584\", \"accent\": \"#FFC233\", \"border\": \"#253129\", \"danger\": \"#FF5A5F\", \"success\": \"#3DDC84\", \"surface\": \"#151D18\", \"warning\": \"#FFB020\", \"on-brand\": \"#06200F\", \"surface-2\": \"#1C2620\", \"brand-text\": \"#5BE584\", \"text-muted\": \"#93A398\", \"bg-elevated\": \"#111814\", \"brand-hover\": \"#7BF09D\", \"text-inverse\": \"#0C110E\", \"border-strong\": \"#34443A\"}', '{\"radius-lg\": \"22px\", \"radius-md\": \"14px\"}', 'dark', 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(2, 'Din', 'din', 'website', '{\"bg\": \"#F5F7F1\", \"pop\": \"#F0533E\", \"info\": \"#0284C7\", \"text\": \"#0E1510\", \"brand\": \"#1FA35A\", \"accent\": \"#E8A200\", \"border\": \"#DCE3D7\", \"danger\": \"#DC2626\", \"success\": \"#16A34A\", \"surface\": \"#FFFFFF\", \"warning\": \"#D97706\", \"on-brand\": \"#FFFFFF\", \"surface-2\": \"#EEF2EA\", \"brand-text\": \"#14803F\", \"text-muted\": \"#5B6B60\", \"bg-elevated\": \"#FFFFFF\", \"brand-hover\": \"#188A4B\", \"text-inverse\": \"#F5F7F1\", \"border-strong\": \"#C3CDBD\"}', '{\"bg\": \"#0C110E\", \"pop\": \"#FF6B57\", \"info\": \"#4CC9F0\", \"text\": \"#EEF4EE\", \"brand\": \"#5BE584\", \"accent\": \"#FFC233\", \"border\": \"#253129\", \"danger\": \"#FF5A5F\", \"success\": \"#3DDC84\", \"surface\": \"#151D18\", \"warning\": \"#FFB020\", \"on-brand\": \"#06200F\", \"surface-2\": \"#1C2620\", \"brand-text\": \"#5BE584\", \"text-muted\": \"#93A398\", \"bg-elevated\": \"#111814\", \"brand-hover\": \"#7BF09D\", \"text-inverse\": \"#0C110E\", \"border-strong\": \"#34443A\"}', '{\"radius-lg\": \"22px\", \"radius-md\": \"14px\"}', 'light', 0, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(3, 'Mehendi', 'mehendi', 'website', '{\"bg\": \"#F5F7F1\", \"pop\": \"#F0533E\", \"info\": \"#0284C7\", \"text\": \"#0E1510\", \"brand\": \"#4E8A1E\", \"accent\": \"#E8A200\", \"border\": \"#DCE3D7\", \"danger\": \"#DC2626\", \"success\": \"#16A34A\", \"surface\": \"#FFFFFF\", \"warning\": \"#D97706\", \"on-brand\": \"#FFFFFF\", \"surface-2\": \"#EEF2EA\", \"brand-text\": \"#3F7217\", \"text-muted\": \"#5B6B60\", \"bg-elevated\": \"#FFFFFF\", \"brand-hover\": \"#3F7217\", \"text-inverse\": \"#F5F7F1\", \"border-strong\": \"#C3CDBD\"}', '{\"bg\": \"#0F120B\", \"pop\": \"#FF6B57\", \"info\": \"#4CC9F0\", \"text\": \"#EEF4EE\", \"brand\": \"#9BE15D\", \"accent\": \"#E8B04A\", \"border\": \"#253129\", \"danger\": \"#FF5A5F\", \"success\": \"#3DDC84\", \"surface\": \"#181D12\", \"warning\": \"#FFB020\", \"on-brand\": \"#06200F\", \"surface-2\": \"#20271A\", \"brand-text\": \"#9BE15D\", \"text-muted\": \"#93A398\", \"bg-elevated\": \"#111814\", \"brand-hover\": \"#B5EC83\", \"text-inverse\": \"#0C110E\", \"border-strong\": \"#34443A\"}', '{\"radius-lg\": \"22px\", \"radius-md\": \"14px\"}', 'dark', 0, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(4, 'Neon Chai', 'neon-chai', 'website', '{\"bg\": \"#F5F7F1\", \"pop\": \"#F0533E\", \"info\": \"#0284C7\", \"text\": \"#0E1510\", \"brand\": \"#E0661A\", \"accent\": \"#E8A200\", \"border\": \"#DCE3D7\", \"danger\": \"#DC2626\", \"success\": \"#16A34A\", \"surface\": \"#FFFFFF\", \"warning\": \"#D97706\", \"on-brand\": \"#FFFFFF\", \"surface-2\": \"#EEF2EA\", \"brand-text\": \"#B4500E\", \"text-muted\": \"#5B6B60\", \"bg-elevated\": \"#FFFFFF\", \"brand-hover\": \"#C2560F\", \"text-inverse\": \"#F5F7F1\", \"border-strong\": \"#C3CDBD\"}', '{\"bg\": \"#120E0B\", \"pop\": \"#22C3EE\", \"info\": \"#4CC9F0\", \"text\": \"#EEF4EE\", \"brand\": \"#FF8A3D\", \"accent\": \"#7C5CFF\", \"border\": \"#253129\", \"danger\": \"#FF5A5F\", \"success\": \"#3DDC84\", \"surface\": \"#1C1612\", \"warning\": \"#FFB020\", \"on-brand\": \"#2A1000\", \"surface-2\": \"#261E18\", \"brand-text\": \"#FF8A3D\", \"text-muted\": \"#93A398\", \"bg-elevated\": \"#111814\", \"brand-hover\": \"#FFA466\", \"text-inverse\": \"#0C110E\", \"border-strong\": \"#34443A\"}', '{\"radius-lg\": \"22px\", \"radius-md\": \"14px\"}', 'dark', 0, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(5, 'Monsoon', 'monsoon', 'website', '{\"bg\": \"#F5F7F1\", \"pop\": \"#F0533E\", \"info\": \"#0284C7\", \"text\": \"#0E1510\", \"brand\": \"#0284C7\", \"accent\": \"#E8A200\", \"border\": \"#DCE3D7\", \"danger\": \"#DC2626\", \"success\": \"#16A34A\", \"surface\": \"#FFFFFF\", \"warning\": \"#D97706\", \"on-brand\": \"#FFFFFF\", \"surface-2\": \"#EEF2EA\", \"brand-text\": \"#0369A1\", \"text-muted\": \"#5B6B60\", \"bg-elevated\": \"#FFFFFF\", \"brand-hover\": \"#0369A1\", \"text-inverse\": \"#F5F7F1\", \"border-strong\": \"#C3CDBD\"}', '{\"bg\": \"#0A1015\", \"pop\": \"#FF6B57\", \"info\": \"#4CC9F0\", \"text\": \"#EEF4EE\", \"brand\": \"#4CC9F0\", \"accent\": \"#5BE584\", \"border\": \"#253129\", \"danger\": \"#FF5A5F\", \"success\": \"#3DDC84\", \"surface\": \"#111A22\", \"warning\": \"#FFB020\", \"on-brand\": \"#002230\", \"surface-2\": \"#18232D\", \"brand-text\": \"#4CC9F0\", \"text-muted\": \"#93A398\", \"bg-elevated\": \"#111814\", \"brand-hover\": \"#7DD9F5\", \"text-inverse\": \"#0C110E\", \"border-strong\": \"#34443A\"}', '{\"radius-lg\": \"22px\", \"radius-md\": \"14px\"}', 'dark', 0, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(6, 'Diwali', 'diwali', 'website', '{\"bg\": \"#F5F7F1\", \"pop\": \"#F0533E\", \"info\": \"#0284C7\", \"text\": \"#0E1510\", \"brand\": \"#D48A00\", \"accent\": \"#E8A200\", \"border\": \"#DCE3D7\", \"danger\": \"#DC2626\", \"success\": \"#16A34A\", \"surface\": \"#FFFFFF\", \"warning\": \"#D97706\", \"on-brand\": \"#FFFFFF\", \"surface-2\": \"#EEF2EA\", \"brand-text\": \"#A66B00\", \"text-muted\": \"#5B6B60\", \"bg-elevated\": \"#FFFFFF\", \"brand-hover\": \"#B37400\", \"text-inverse\": \"#F5F7F1\", \"border-strong\": \"#C3CDBD\"}', '{\"bg\": \"#140D08\", \"pop\": \"#FF5FA2\", \"info\": \"#4CC9F0\", \"text\": \"#EEF4EE\", \"brand\": \"#FFC233\", \"accent\": \"#FF6B57\", \"border\": \"#253129\", \"danger\": \"#FF5A5F\", \"success\": \"#3DDC84\", \"surface\": \"#1E150E\", \"warning\": \"#FFB020\", \"on-brand\": \"#2A1C00\", \"surface-2\": \"#291C12\", \"brand-text\": \"#FFC233\", \"text-muted\": \"#93A398\", \"bg-elevated\": \"#111814\", \"brand-hover\": \"#FFD166\", \"text-inverse\": \"#0C110E\", \"border-strong\": \"#34443A\"}', '{\"radius-lg\": \"22px\", \"radius-md\": \"14px\"}', 'dark', 0, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(7, 'Holi', 'holi', 'website', '{\"bg\": \"#F5F7F1\", \"pop\": \"#E8A200\", \"info\": \"#0284C7\", \"text\": \"#0E1510\", \"brand\": \"#E0337E\", \"accent\": \"#0EA5C6\", \"border\": \"#DCE3D7\", \"danger\": \"#DC2626\", \"success\": \"#16A34A\", \"surface\": \"#FFFFFF\", \"warning\": \"#D97706\", \"on-brand\": \"#FFFFFF\", \"surface-2\": \"#EEF2EA\", \"brand-text\": \"#B81F60\", \"text-muted\": \"#5B6B60\", \"bg-elevated\": \"#FFFFFF\", \"brand-hover\": \"#C2256A\", \"text-inverse\": \"#F5F7F1\", \"border-strong\": \"#C3CDBD\"}', '{\"bg\": \"#0C110E\", \"pop\": \"#FFC233\", \"info\": \"#4CC9F0\", \"text\": \"#EEF4EE\", \"brand\": \"#FF5FA2\", \"accent\": \"#22C3EE\", \"border\": \"#253129\", \"danger\": \"#FF5A5F\", \"success\": \"#3DDC84\", \"surface\": \"#151D18\", \"warning\": \"#FFB020\", \"on-brand\": \"#06200F\", \"surface-2\": \"#1C2620\", \"brand-text\": \"#FF5FA2\", \"text-muted\": \"#93A398\", \"bg-elevated\": \"#111814\", \"brand-hover\": \"#FF85BA\", \"text-inverse\": \"#0C110E\", \"border-strong\": \"#34443A\"}', '{\"radius-lg\": \"22px\", \"radius-md\": \"14px\"}', 'light', 0, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(8, 'Cricket Night', 'cricket-night', 'website', '{\"bg\": \"#F5F7F1\", \"pop\": \"#F0533E\", \"info\": \"#0284C7\", \"text\": \"#0E1510\", \"brand\": \"#2563EB\", \"accent\": \"#E8A200\", \"border\": \"#DCE3D7\", \"danger\": \"#DC2626\", \"success\": \"#16A34A\", \"surface\": \"#FFFFFF\", \"warning\": \"#D97706\", \"on-brand\": \"#FFFFFF\", \"surface-2\": \"#EEF2EA\", \"brand-text\": \"#1D4ED8\", \"text-muted\": \"#5B6B60\", \"bg-elevated\": \"#FFFFFF\", \"brand-hover\": \"#1D4ED8\", \"text-inverse\": \"#F5F7F1\", \"border-strong\": \"#C3CDBD\"}', '{\"bg\": \"#0A0E17\", \"pop\": \"#FF6B57\", \"info\": \"#4CC9F0\", \"text\": \"#EEF4EE\", \"brand\": \"#3B82F6\", \"accent\": \"#FFC233\", \"border\": \"#253129\", \"danger\": \"#FF5A5F\", \"success\": \"#3DDC84\", \"surface\": \"#111827\", \"warning\": \"#FFB020\", \"on-brand\": \"#FFFFFF\", \"surface-2\": \"#1A2233\", \"brand-text\": \"#60A5FA\", \"text-muted\": \"#93A398\", \"bg-elevated\": \"#111814\", \"brand-hover\": \"#60A5FA\", \"text-inverse\": \"#0C110E\", \"border-strong\": \"#34443A\"}', '{\"radius-lg\": \"22px\", \"radius-md\": \"14px\"}', 'dark', 0, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(9, 'Panel — Raat', 'panel-raat', 'panel', '{\"bg\": \"#F5F7F1\", \"pop\": \"#F0533E\", \"info\": \"#0284C7\", \"text\": \"#0E1510\", \"brand\": \"#1FA35A\", \"accent\": \"#E8A200\", \"border\": \"#DCE3D7\", \"danger\": \"#DC2626\", \"success\": \"#16A34A\", \"surface\": \"#FFFFFF\", \"warning\": \"#D97706\", \"on-brand\": \"#FFFFFF\", \"surface-2\": \"#EEF2EA\", \"brand-text\": \"#14803F\", \"text-muted\": \"#5B6B60\", \"bg-elevated\": \"#FFFFFF\", \"brand-hover\": \"#188A4B\", \"text-inverse\": \"#F5F7F1\", \"border-strong\": \"#C3CDBD\"}', '{\"bg\": \"#0C110E\", \"pop\": \"#FF6B57\", \"info\": \"#4CC9F0\", \"text\": \"#EEF4EE\", \"brand\": \"#5BE584\", \"accent\": \"#FFC233\", \"border\": \"#253129\", \"danger\": \"#FF5A5F\", \"success\": \"#3DDC84\", \"surface\": \"#151D18\", \"warning\": \"#FFB020\", \"on-brand\": \"#06200F\", \"surface-2\": \"#1C2620\", \"brand-text\": \"#5BE584\", \"text-muted\": \"#93A398\", \"bg-elevated\": \"#111814\", \"brand-hover\": \"#7BF09D\", \"text-inverse\": \"#0C110E\", \"border-strong\": \"#34443A\"}', '{\"radius-lg\": \"22px\", \"radius-md\": \"14px\"}', 'dark', 1, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57'),
(10, 'Panel — Din', 'panel-din', 'panel', '{\"bg\": \"#F5F7F1\", \"pop\": \"#F0533E\", \"info\": \"#0284C7\", \"text\": \"#0E1510\", \"brand\": \"#1FA35A\", \"accent\": \"#E8A200\", \"border\": \"#DCE3D7\", \"danger\": \"#DC2626\", \"success\": \"#16A34A\", \"surface\": \"#FFFFFF\", \"warning\": \"#D97706\", \"on-brand\": \"#FFFFFF\", \"surface-2\": \"#EEF2EA\", \"brand-text\": \"#14803F\", \"text-muted\": \"#5B6B60\", \"bg-elevated\": \"#FFFFFF\", \"brand-hover\": \"#188A4B\", \"text-inverse\": \"#F5F7F1\", \"border-strong\": \"#C3CDBD\"}', '{\"bg\": \"#0C110E\", \"pop\": \"#FF6B57\", \"info\": \"#4CC9F0\", \"text\": \"#EEF4EE\", \"brand\": \"#5BE584\", \"accent\": \"#FFC233\", \"border\": \"#253129\", \"danger\": \"#FF5A5F\", \"success\": \"#3DDC84\", \"surface\": \"#151D18\", \"warning\": \"#FFB020\", \"on-brand\": \"#06200F\", \"surface-2\": \"#1C2620\", \"brand-text\": \"#5BE584\", \"text-muted\": \"#93A398\", \"bg-elevated\": \"#111814\", \"brand-hover\": \"#7BF09D\", \"text-inverse\": \"#0C110E\", \"border-strong\": \"#34443A\"}', '{\"radius-lg\": \"22px\", \"radius-md\": \"14px\"}', 'light', 0, NULL, NULL, '2026-11-25 07:30:57', '2026-11-25 07:30:57');

-- --------------------------------------------------------

--
-- Table structure for table `ticket_replies`
--

DROP TABLE IF EXISTS `ticket_replies`;
CREATE TABLE IF NOT EXISTS `ticket_replies` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `support_ticket_id` bigint UNSIGNED NOT NULL,
  `author_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `author_id` bigint UNSIGNED NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `attachment_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_internal` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ticket_replies_support_ticket_id_foreign` (`support_ticket_id`),
  KEY `ticket_replies_author_type_author_id_index` (`author_type`,`author_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tracked_links`
--

DROP TABLE IF EXISTS `tracked_links`;
CREATE TABLE IF NOT EXISTS `tracked_links` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `booking_id` bigint UNSIGNED DEFAULT NULL,
  `influencer_id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `target_url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `commission_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `secret` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `clicks` int UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tracked_links_code_unique` (`code`),
  KEY `tracked_links_booking_id_foreign` (`booking_id`),
  KEY `tracked_links_influencer_id_foreign` (`influencer_id`),
  KEY `tracked_links_user_id_foreign` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `translations`
--

DROP TABLE IF EXISTS `translations`;
CREATE TABLE IF NOT EXISTS `translations` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `locale` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `group` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `key` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `translations_locale_group_key_unique` (`locale`,`group`,`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `phone_verified_at` timestamp NULL DEFAULT NULL,
  `brand_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'local_business',
  `business_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category_id` bigint UNSIGNED DEFAULT NULL,
  `city_id` bigint UNSIGNED DEFAULT NULL,
  `gstin` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `status_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `locale` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en',
  `theme` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system',
  `accent` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referral_code` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referred_by_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referred_by_id` bigint UNSIGNED DEFAULT NULL,
  `google_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `marketing_consent` tinyint(1) NOT NULL DEFAULT '0',
  `last_active_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `owner_id` bigint UNSIGNED DEFAULT NULL,
  `team_role` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `shop_lat` decimal(10,7) DEFAULT NULL,
  `shop_lng` decimal(10,7) DEFAULT NULL,
  `interests` json DEFAULT NULL,
  `interest_alert_at` timestamp NULL DEFAULT NULL,
  `dashboard_prefs` json DEFAULT NULL,
  `geo_lat` decimal(8,4) DEFAULT NULL,
  `geo_lng` decimal(8,4) DEFAULT NULL,
  `geo_at` timestamp NULL DEFAULT NULL,
  `risk_score` smallint UNSIGNED NOT NULL DEFAULT '0',
  `is_trusted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_public_id_unique` (`public_id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  UNIQUE KEY `users_referral_code_unique` (`referral_code`),
  UNIQUE KEY `users_google_id_unique` (`google_id`),
  KEY `users_category_id_foreign` (`category_id`),
  KEY `users_city_id_foreign` (`city_id`),
  KEY `users_status_index` (`status`),
  KEY `users_last_active_at_index` (`last_active_at`),
  KEY `users_owner_id_index` (`owner_id`),
  KEY `usr_active_idx` (`status`,`last_active_at`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `public_id`, `name`, `email`, `phone`, `password`, `email_verified_at`, `phone_verified_at`, `brand_type`, `business_name`, `category_id`, `city_id`, `gstin`, `website`, `logo_path`, `status`, `status_reason`, `locale`, `theme`, `accent`, `referral_code`, `referred_by_type`, `referred_by_id`, `google_id`, `marketing_consent`, `last_active_at`, `remember_token`, `created_at`, `updated_at`, `deleted_at`, `owner_id`, `team_role`, `shop_lat`, `shop_lng`, `interests`, `interest_alert_at`, `dashboard_prefs`, `geo_lat`, `geo_lng`, `geo_at`, `risk_score`, `is_trusted`) VALUES
(1, '01M89CQ4M5H4VB9E8C72CJWHEE', 'Chai Adda Owner', 'chai@demo.kuyoto.test', NULL, '$2y$12$NMN0t3INRH4cYsBDKvBUP.Y5JvbLCD173/d3IljUMtBGURh9F.61O', '2026-11-25 07:31:00', NULL, 'restaurant', 'Chai Adda', NULL, 3, NULL, NULL, NULL, 'active', NULL, 'en', 'system', NULL, 'DVMHQ65D', NULL, NULL, NULL, 0, NULL, NULL, '2026-11-25 07:31:00', '2026-11-25 07:31:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(2, '01M89CQ4TPR50XXV3VF43BMPYR', 'Glow Salon Owner', 'glow@demo.kuyoto.test', NULL, '$2y$12$cwlG4c1g50Qxaopp8yuAcel5QcO4OeQmhpn.L0IpeksgJj5VqgoAa', '2026-11-25 07:31:00', NULL, 'local_business', 'Glow Salon', NULL, 2, NULL, NULL, NULL, 'active', NULL, 'en', 'system', NULL, '4QQVTLPX', NULL, NULL, NULL, 0, NULL, NULL, '2026-11-25 07:31:01', '2026-11-25 07:31:01', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0),
(3, '01M8HR4CB66F2X61VJSVZDQ6EN', 'Divyanshu Tiwari', 'oyetricky@gmail.com', '8278734368', '$2y$12$3sl1zm2DlN1EP2WUUnPw9OChymEoUEAFcZpFY8mEW4M0tkv5PnOie', NULL, '2026-11-28 13:29:30', 'restaurant', 'Raju Chai wala', 1, 2, NULL, NULL, 'logos/2026/11/eJnM8ab4ZES83r9zGSDn2GeKGQpQCYbRg4QPMo44.webp', 'active', NULL, 'en', 'system', NULL, 'KQXXTOXG', NULL, NULL, NULL, 1, '2026-11-28 14:09:05', 'PHSR44fNfFTTXYMUFT57NvEVYgr4UAu4Y1fyM7QiuBo7FrUISk8o2CDEnWaT', '2026-11-28 13:24:24', '2026-11-28 14:11:35', NULL, NULL, NULL, NULL, NULL, '{\"at\": 1795892372, \"cat\": {\"1\": 6, \"2\": 7}, \"city\": {\"2\": 21}}', NULL, '{\"notify\": {\"push\": true, \"email\": true, \"interest\": true, \"whatsapp\": true, \"marketing\": true}}', NULL, NULL, NULL, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `verifications`
--

DROP TABLE IF EXISTS `verifications`;
CREATE TABLE IF NOT EXISTS `verifications` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `verifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `verifiable_id` bigint UNSIGNED NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `data` text COLLATE utf8mb4_unicode_ci,
  `document_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_by` bigint UNSIGNED DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `verifications_verifiable_type_verifiable_id_index` (`verifiable_type`,`verifiable_id`),
  KEY `verifications_reviewed_by_foreign` (`reviewed_by`),
  KEY `verifications_type_status_index` (`type`,`status`),
  KEY `verifications_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `waitlist`
--

DROP TABLE IF EXISTS `waitlist`;
CREATE TABLE IF NOT EXISTS `waitlist` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `public_id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `instagram` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referral_code` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `referred_by` bigint UNSIGNED DEFAULT NULL,
  `referrals_count` int UNSIGNED NOT NULL DEFAULT '0',
  `score` int NOT NULL DEFAULT '0',
  `batch` int UNSIGNED DEFAULT NULL,
  `invited_at` timestamp NULL DEFAULT NULL,
  `consent` tinyint(1) NOT NULL DEFAULT '0',
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `waitlist_public_id_unique` (`public_id`),
  UNIQUE KEY `waitlist_email_unique` (`email`),
  UNIQUE KEY `waitlist_referral_code_unique` (`referral_code`),
  KEY `waitlist_referred_by_foreign` (`referred_by`),
  KEY `waitlist_score_index` (`score`),
  KEY `waitlist_batch_index` (`batch`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `wallets`
--

DROP TABLE IF EXISTS `wallets`;
CREATE TABLE IF NOT EXISTS `wallets` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner_id` bigint UNSIGNED NOT NULL,
  `balance` int NOT NULL DEFAULT '0',
  `pending` int NOT NULL DEFAULT '0',
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INR',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wallets_owner_type_owner_id_unique` (`owner_type`,`owner_id`),
  KEY `wallets_owner_type_owner_id_index` (`owner_type`,`owner_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `wallets`
--

INSERT INTO `wallets` (`id`, `owner_type`, `owner_id`, `balance`, `pending`, `currency`, `created_at`, `updated_at`) VALUES
(1, 'user', 3, 0, 0, 'INR', '2026-11-28 13:24:55', '2026-11-28 13:24:55');

-- --------------------------------------------------------

--
-- Table structure for table `wallet_transactions`
--

DROP TABLE IF EXISTS `wallet_transactions`;
CREATE TABLE IF NOT EXISTS `wallet_transactions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `wallet_id` bigint UNSIGNED NOT NULL,
  `type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` int UNSIGNED NOT NULL,
  `balance_after` int NOT NULL,
  `reason` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_type` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint UNSIGNED DEFAULT NULL,
  `meta` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `wallet_transactions_wallet_id_foreign` (`wallet_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `webhooks`
--

DROP TABLE IF EXISTS `webhooks`;
CREATE TABLE IF NOT EXISTS `webhooks` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `events` json NOT NULL,
  `secret` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `webhook_deliveries`
--

DROP TABLE IF EXISTS `webhook_deliveries`;
CREATE TABLE IF NOT EXISTS `webhook_deliveries` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `webhook_id` bigint UNSIGNED NOT NULL,
  `event` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` json NOT NULL,
  `status_code` smallint UNSIGNED DEFAULT NULL,
  `attempts` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `delivered_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `webhook_deliveries_webhook_id_foreign` (`webhook_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `webhook_events`
--

DROP TABLE IF EXISTS `webhook_events`;
CREATE TABLE IF NOT EXISTS `webhook_events` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `gateway` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` json NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'received',
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `webhook_events_event_id_unique` (`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_logins`
--
ALTER TABLE `admin_logins`
  ADD CONSTRAINT `admin_logins_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ads`
--
ALTER TABLE `ads`
  ADD CONSTRAINT `ads_ad_slot_id_foreign` FOREIGN KEY (`ad_slot_id`) REFERENCES `ad_slots` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ads_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ads_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ad_stats_daily`
--
ALTER TABLE `ad_stats_daily`
  ADD CONSTRAINT `ad_stats_daily_ad_id_foreign` FOREIGN KEY (`ad_id`) REFERENCES `ads` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `affiliate_clicks`
--
ALTER TABLE `affiliate_clicks`
  ADD CONSTRAINT `affiliate_clicks_affiliate_id_foreign` FOREIGN KEY (`affiliate_id`) REFERENCES `affiliates` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `affiliate_conversions`
--
ALTER TABLE `affiliate_conversions`
  ADD CONSTRAINT `affiliate_conversions_affiliate_id_foreign` FOREIGN KEY (`affiliate_id`) REFERENCES `affiliates` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `agency_clients`
--
ALTER TABLE `agency_clients`
  ADD CONSTRAINT `agency_clients_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `appeals`
--
ALTER TABLE `appeals`
  ADD CONSTRAINT `appeals_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `appeals_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appeals_strike_id_foreign` FOREIGN KEY (`strike_id`) REFERENCES `strikes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audience_insights`
--
ALTER TABLE `audience_insights`
  ADD CONSTRAINT `audience_insights_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `availability_blocks`
--
ALTER TABLE `availability_blocks`
  ADD CONSTRAINT `availability_blocks_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `blacklist`
--
ALTER TABLE `blacklist`
  ADD CONSTRAINT `blacklist_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `blog_posts`
--
ALTER TABLE `blog_posts`
  ADD CONSTRAINT `blog_posts_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `authors` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `blog_posts_blog_category_id_foreign` FOREIGN KEY (`blog_category_id`) REFERENCES `blog_categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `blog_post_tag`
--
ALTER TABLE `blog_post_tag`
  ADD CONSTRAINT `blog_post_tag_blog_post_id_foreign` FOREIGN KEY (`blog_post_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `blog_post_tag_blog_tag_id_foreign` FOREIGN KEY (`blog_tag_id`) REFERENCES `blog_tags` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bookings_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `bookings_rate_card_id_foreign` FOREIGN KEY (`rate_card_id`) REFERENCES `rate_cards` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bookings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT;

--
-- Constraints for table `booking_drafts`
--
ALTER TABLE `booking_drafts`
  ADD CONSTRAINT `booking_drafts_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `booking_events`
--
ALTER TABLE `booking_events`
  ADD CONSTRAINT `booking_events_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `booking_financials`
--
ALTER TABLE `booking_financials`
  ADD CONSTRAINT `booking_financials_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `booking_metrics`
--
ALTER TABLE `booking_metrics`
  ADD CONSTRAINT `booking_metrics_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `booking_unlocks`
--
ALTER TABLE `booking_unlocks`
  ADD CONSTRAINT `booking_unlocks_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `booking_unlocks_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `booking_unlocks_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `campaigns`
--
ALTER TABLE `campaigns`
  ADD CONSTRAINT `campaigns_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `campaigns_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `locations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `campaigns_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `campaign_applications`
--
ALTER TABLE `campaign_applications`
  ADD CONSTRAINT `campaign_applications_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `campaign_applications_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `category_influencer`
--
ALTER TABLE `category_influencer`
  ADD CONSTRAINT `category_influencer_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `category_influencer_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `city_votes`
--
ALTER TABLE `city_votes`
  ADD CONSTRAINT `city_votes_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `comments_blog_post_id_foreign` FOREIGN KEY (`blog_post_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `commission_rules`
--
ALTER TABLE `commission_rules`
  ADD CONSTRAINT `commission_rules_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `commission_rules_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `locations` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `commission_rules_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `conversations_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `conversations_campaign_id_foreign` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `conversations_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `conversations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `coupon_redemptions`
--
ALTER TABLE `coupon_redemptions`
  ADD CONSTRAINT `coupon_redemptions_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `creator_links`
--
ALTER TABLE `creator_links`
  ADD CONSTRAINT `creator_links_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `deliverables`
--
ALTER TABLE `deliverables`
  ADD CONSTRAINT `deliverables_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `disputes`
--
ALTER TABLE `disputes`
  ADD CONSTRAINT `disputes_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `disputes_decided_by_foreign` FOREIGN KEY (`decided_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `dispute_evidence`
--
ALTER TABLE `dispute_evidence`
  ADD CONSTRAINT `dispute_evidence_dispute_id_foreign` FOREIGN KEY (`dispute_id`) REFERENCES `disputes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `events_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `locations` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `event_tickets`
--
ALTER TABLE `event_tickets`
  ADD CONSTRAINT `event_tickets_event_id_foreign` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `form_submissions`
--
ALTER TABLE `form_submissions`
  ADD CONSTRAINT `form_submissions_form_id_foreign` FOREIGN KEY (`form_id`) REFERENCES `forms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `gift_cards`
--
ALTER TABLE `gift_cards`
  ADD CONSTRAINT `gift_cards_purchaser_id_foreign` FOREIGN KEY (`purchaser_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `influencers`
--
ALTER TABLE `influencers`
  ADD CONSTRAINT `influencers_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `locations` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `influencer_cities`
--
ALTER TABLE `influencer_cities`
  ADD CONSTRAINT `influencer_cities_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `influencer_cities_location_id_foreign` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lesson_progress`
--
ALTER TABLE `lesson_progress`
  ADD CONSTRAINT `lesson_progress_lesson_id_foreign` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `link_conversions`
--
ALTER TABLE `link_conversions`
  ADD CONSTRAINT `link_conversions_tracked_link_id_foreign` FOREIGN KEY (`tracked_link_id`) REFERENCES `tracked_links` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `locations`
--
ALTER TABLE `locations`
  ADD CONSTRAINT `locations_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `locations` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `media_kits`
--
ALTER TABLE `media_kits`
  ADD CONSTRAINT `media_kits_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD CONSTRAINT `menu_items_menu_id_foreign` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_conversation_id_foreign` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `mgmt_content_items`
--
ALTER TABLE `mgmt_content_items`
  ADD CONSTRAINT `mgmt_content_items_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `mgmt_deals`
--
ALTER TABLE `mgmt_deals`
  ADD CONSTRAINT `mgmt_deals_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `mgmt_deals_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `mgmt_invoices`
--
ALTER TABLE `mgmt_invoices`
  ADD CONSTRAINT `mgmt_invoices_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `mgmt_ledger_items`
--
ALTER TABLE `mgmt_ledger_items`
  ADD CONSTRAINT `mgmt_ledger_items_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `mgmt_tasks`
--
ALTER TABLE `mgmt_tasks`
  ADD CONSTRAINT `mgmt_tasks_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `model_has_permissions`
--
ALTER TABLE `model_has_permissions`
  ADD CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `model_has_roles`
--
ALTER TABLE `model_has_roles`
  ADD CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `page_revisions`
--
ALTER TABLE `page_revisions`
  ADD CONSTRAINT `page_revisions_page_id_foreign` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `page_sections`
--
ALTER TABLE `page_sections`
  ADD CONSTRAINT `page_sections_page_id_foreign` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payouts`
--
ALTER TABLE `payouts`
  ADD CONSTRAINT `payouts_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `payouts_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payouts_payout_account_id_foreign` FOREIGN KEY (`payout_account_id`) REFERENCES `payout_accounts` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payout_accounts`
--
ALTER TABLE `payout_accounts`
  ADD CONSTRAINT `payout_accounts_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `plan_entitlements`
--
ALTER TABLE `plan_entitlements`
  ADD CONSTRAINT `plan_entitlements_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `portfolios`
--
ALTER TABLE `portfolios`
  ADD CONSTRAINT `portfolios_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `rate_cards`
--
ALTER TABLE `rate_cards`
  ADD CONSTRAINT `rate_cards_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `rate_card_extras`
--
ALTER TABLE `rate_card_extras`
  ADD CONSTRAINT `rate_card_extras_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `refunds`
--
ALTER TABLE `refunds`
  ADD CONSTRAINT `refunds_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `refunds_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `refunds_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_handled_by_foreign` FOREIGN KEY (`handled_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `retainers`
--
ALTER TABLE `retainers`
  ADD CONSTRAINT `retainers_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `retainers_rate_card_id_foreign` FOREIGN KEY (`rate_card_id`) REFERENCES `rate_cards` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `retainers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `role_has_permissions`
--
ALTER TABLE `role_has_permissions`
  ADD CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `saved_searches`
--
ALTER TABLE `saved_searches`
  ADD CONSTRAINT `saved_searches_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `setting_history`
--
ALTER TABLE `setting_history`
  ADD CONSTRAINT `setting_history_setting_id_foreign` FOREIGN KEY (`setting_id`) REFERENCES `settings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `shortlists`
--
ALTER TABLE `shortlists`
  ADD CONSTRAINT `shortlists_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `shortlist_items`
--
ALTER TABLE `shortlist_items`
  ADD CONSTRAINT `shortlist_items_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `shortlist_items_shortlist_id_foreign` FOREIGN KEY (`shortlist_id`) REFERENCES `shortlists` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `showcase_items`
--
ALTER TABLE `showcase_items`
  ADD CONSTRAINT `showcase_items_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `social_accounts`
--
ALTER TABLE `social_accounts`
  ADD CONSTRAINT `social_accounts_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sponsored_post_orders`
--
ALTER TABLE `sponsored_post_orders`
  ADD CONSTRAINT `sponsored_post_orders_blog_post_id_foreign` FOREIGN KEY (`blog_post_id`) REFERENCES `blog_posts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sponsored_post_orders_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `sponsored_post_orders_sponsored_post_package_id_foreign` FOREIGN KEY (`sponsored_post_package_id`) REFERENCES `sponsored_post_packages` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `squads`
--
ALTER TABLE `squads`
  ADD CONSTRAINT `squads_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `squad_members`
--
ALTER TABLE `squad_members`
  ADD CONSTRAINT `squad_members_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `squad_members_squad_id_foreign` FOREIGN KEY (`squad_id`) REFERENCES `squads` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `strikes`
--
ALTER TABLE `strikes`
  ADD CONSTRAINT `strikes_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `subscriptions_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subscriptions_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD CONSTRAINT `support_tickets_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `tds_records`
--
ALTER TABLE `tds_records`
  ADD CONSTRAINT `tds_records_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tds_records_payout_id_foreign` FOREIGN KEY (`payout_id`) REFERENCES `payouts` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ticket_replies`
--
ALTER TABLE `ticket_replies`
  ADD CONSTRAINT `ticket_replies_support_ticket_id_foreign` FOREIGN KEY (`support_ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tracked_links`
--
ALTER TABLE `tracked_links`
  ADD CONSTRAINT `tracked_links_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `tracked_links_influencer_id_foreign` FOREIGN KEY (`influencer_id`) REFERENCES `influencers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tracked_links_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `users_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `locations` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `verifications`
--
ALTER TABLE `verifications`
  ADD CONSTRAINT `verifications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `waitlist`
--
ALTER TABLE `waitlist`
  ADD CONSTRAINT `waitlist_referred_by_foreign` FOREIGN KEY (`referred_by`) REFERENCES `waitlist` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD CONSTRAINT `wallet_transactions_wallet_id_foreign` FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `webhook_deliveries`
--
ALTER TABLE `webhook_deliveries`
  ADD CONSTRAINT `webhook_deliveries_webhook_id_foreign` FOREIGN KEY (`webhook_id`) REFERENCES `webhooks` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
