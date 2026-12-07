/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19-11.4.8-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: nahya_luxury_motors
-- ------------------------------------------------------
-- Server version	11.4.8-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `user_name` varchar(120) DEFAULT NULL,
  `action` varchar(40) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `table_name` varchar(60) NOT NULL,
  `record_id` bigint(20) unsigned NOT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `audit_logs_table_name_record_id_index` (`table_name`,`record_id`),
  KEY `audit_logs_created_at_index` (`created_at`),
  KEY `audit_logs_user_id_index` (`user_id`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=79 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES
(1,NULL,NULL,'UPDATE',NULL,'cars',2,'{\"price\": 495000.00, \"status\": \"available\"}','{\"price\": 495000.00, \"status\": \"sold\"}',NULL,NULL,'2026-11-30 13:33:05'),
(2,NULL,NULL,'SALE',NULL,'sales',1,NULL,'{\"invoice_no\": \"INV-20261130-00001\", \"car_id\": 2, \"total_amount\": 480000.00}',NULL,NULL,'2026-11-30 13:33:05'),
(3,NULL,NULL,'UPDATE',NULL,'cars',7,'{\"price\": 1150000.00, \"status\": \"available\"}','{\"price\": 1150000.00, \"status\": \"sold\"}',NULL,NULL,'2026-11-30 13:33:06'),
(4,NULL,NULL,'SALE',NULL,'sales',2,NULL,'{\"invoice_no\": \"INV-20261130-00002\", \"car_id\": 7, \"total_amount\": 1115000.00}',NULL,NULL,'2026-11-30 13:33:06'),
(5,NULL,NULL,'UPDATE',NULL,'cars',10,'{\"price\": 1250000.00, \"status\": \"available\"}','{\"price\": 1250000.00, \"status\": \"sold\"}',NULL,NULL,'2026-11-30 13:33:06'),
(6,NULL,NULL,'SALE',NULL,'sales',3,NULL,'{\"invoice_no\": \"INV-20261130-00003\", \"car_id\": 10, \"total_amount\": 1220000.00}',NULL,NULL,'2026-11-30 13:33:06'),
(7,NULL,NULL,'UPDATE',NULL,'cars',12,'{\"price\": 415000.00, \"status\": \"available\"}','{\"price\": 415000.00, \"status\": \"sold\"}',NULL,NULL,'2026-11-30 13:33:06'),
(8,NULL,NULL,'SALE',NULL,'sales',4,NULL,'{\"invoice_no\": \"INV-20261130-00004\", \"car_id\": 12, \"total_amount\": 405000.00}',NULL,NULL,'2026-11-30 13:33:06'),
(9,NULL,NULL,'INQUIRY',NULL,'inquiries',1,NULL,'{\"name\": \"Khalid Al-Mutairi\", \"phone\": \"+966507778899\", \"car_id\": 1}',NULL,NULL,'2026-11-30 13:33:06'),
(10,NULL,NULL,'INQUIRY',NULL,'inquiries',2,NULL,'{\"name\": \"Lama Al-Rashid\", \"phone\": \"+966508889900\", \"car_id\": 3}',NULL,NULL,'2026-11-30 13:33:06'),
(11,NULL,NULL,'INQUIRY',NULL,'inquiries',3,NULL,'{\"name\": \"Test Buyer\", \"phone\": \"0501112233\", \"car_id\": 1}',NULL,NULL,'2026-11-30 13:39:27'),
(14,NULL,NULL,'UPDATE',NULL,'cars',1,'{\"price\": 685000.00, \"status\": \"available\"}','{\"price\": 950000.00, \"status\": \"available\"}',NULL,NULL,'2026-11-30 14:52:46'),
(15,NULL,NULL,'UPDATE',NULL,'cars',2,'{\"price\": 495000.00, \"status\": \"sold\"}','{\"price\": 780000.00, \"status\": \"sold\"}',NULL,NULL,'2026-11-30 14:52:46'),
(16,NULL,NULL,'UPDATE',NULL,'cars',3,'{\"price\": 389000.00, \"status\": \"available\"}','{\"price\": 690000.00, \"status\": \"available\"}',NULL,NULL,'2026-11-30 14:52:46'),
(17,NULL,NULL,'UPDATE',NULL,'cars',4,'{\"price\": 635000.00, \"status\": \"available\"}','{\"price\": 1150000.00, \"status\": \"available\"}',NULL,NULL,'2026-11-30 14:52:46'),
(18,NULL,NULL,'UPDATE',NULL,'cars',5,'{\"price\": 720000.00, \"status\": \"available\"}','{\"price\": 1250000.00, \"status\": \"available\"}',NULL,NULL,'2026-11-30 14:52:46'),
(19,NULL,NULL,'UPDATE',NULL,'cars',6,'{\"price\": 610000.00, \"status\": \"available\"}','{\"price\": 980000.00, \"status\": \"available\"}',NULL,NULL,'2026-11-30 14:52:46'),
(20,NULL,NULL,'UPDATE',NULL,'cars',7,'{\"price\": 1150000.00, \"status\": \"sold\"}','{\"price\": 1900000.00, \"status\": \"sold\"}',NULL,NULL,'2026-11-30 14:52:46'),
(21,NULL,NULL,'UPDATE',NULL,'cars',8,'{\"price\": 1950000.00, \"status\": \"available\"}','{\"price\": 3200000.00, \"status\": \"available\"}',NULL,NULL,'2026-11-30 14:52:46'),
(22,NULL,NULL,'UPDATE',NULL,'cars',9,'{\"price\": 1450000.00, \"status\": \"available\"}','{\"price\": 2300000.00, \"status\": \"available\"}',NULL,NULL,'2026-11-30 14:52:46'),
(23,NULL,NULL,'UPDATE',NULL,'cars',10,'{\"price\": 1250000.00, \"status\": \"sold\"}','{\"price\": 2050000.00, \"status\": \"sold\"}',NULL,NULL,'2026-11-30 14:52:46'),
(24,NULL,NULL,'UPDATE',NULL,'cars',11,'{\"price\": 445000.00, \"status\": \"available\"}','{\"price\": 620000.00, \"status\": \"available\"}',NULL,NULL,'2026-11-30 14:52:46'),
(25,NULL,NULL,'UPDATE',NULL,'cars',12,'{\"price\": 415000.00, \"status\": \"sold\"}','{\"price\": 750000.00, \"status\": \"sold\"}',NULL,NULL,'2026-11-30 14:52:46'),
(26,NULL,NULL,'UPDATE',NULL,'cars',2,'{\"price\": 780000.00, \"status\": \"sold\"}','{\"price\": 780000.00, \"status\": \"available\"}',NULL,NULL,'2026-11-30 14:53:25'),
(27,NULL,NULL,'UPDATE',NULL,'cars',7,'{\"price\": 1900000.00, \"status\": \"sold\"}','{\"price\": 1900000.00, \"status\": \"available\"}',NULL,NULL,'2026-11-30 14:53:25'),
(28,NULL,NULL,'UPDATE',NULL,'cars',10,'{\"price\": 2050000.00, \"status\": \"sold\"}','{\"price\": 2050000.00, \"status\": \"available\"}',NULL,NULL,'2026-11-30 14:53:25'),
(29,NULL,NULL,'UPDATE',NULL,'cars',12,'{\"price\": 750000.00, \"status\": \"sold\"}','{\"price\": 750000.00, \"status\": \"available\"}',NULL,NULL,'2026-11-30 14:53:25'),
(30,NULL,NULL,'UPDATE',NULL,'cars',2,'{\"price\": 780000.00, \"status\": \"available\"}','{\"price\": 780000.00, \"status\": \"sold\"}',NULL,NULL,'2026-11-30 14:53:25'),
(31,NULL,NULL,'SALE',NULL,'sales',6,NULL,'{\"invoice_no\": \"INV-20261130-00001\", \"car_id\": 2, \"total_amount\": 760000.00}',NULL,NULL,'2026-11-30 14:53:25'),
(32,NULL,NULL,'UPDATE',NULL,'cars',7,'{\"price\": 1900000.00, \"status\": \"available\"}','{\"price\": 1900000.00, \"status\": \"sold\"}',NULL,NULL,'2026-11-30 14:53:25'),
(33,NULL,NULL,'SALE',NULL,'sales',7,NULL,'{\"invoice_no\": \"INV-20261130-00007\", \"car_id\": 7, \"total_amount\": 1850000.00}',NULL,NULL,'2026-11-30 14:53:25'),
(34,NULL,NULL,'UPDATE',NULL,'cars',10,'{\"price\": 2050000.00, \"status\": \"available\"}','{\"price\": 2050000.00, \"status\": \"sold\"}',NULL,NULL,'2026-11-30 14:53:25'),
(35,NULL,NULL,'SALE',NULL,'sales',8,NULL,'{\"invoice_no\": \"INV-20261130-00008\", \"car_id\": 10, \"total_amount\": 2010000.00}',NULL,NULL,'2026-11-30 14:53:25'),
(36,NULL,NULL,'UPDATE',NULL,'cars',12,'{\"price\": 750000.00, \"status\": \"available\"}','{\"price\": 750000.00, \"status\": \"sold\"}',NULL,NULL,'2026-11-30 14:53:25'),
(37,NULL,NULL,'SALE',NULL,'sales',9,NULL,'{\"invoice_no\": \"INV-20261130-00009\", \"car_id\": 12, \"total_amount\": 735000.00}',NULL,NULL,'2026-11-30 14:53:25'),
(38,NULL,NULL,'INQUIRY',NULL,'inquiries',4,NULL,'{\"name\": \"Eitan Peretz\", \"phone\": \"+972527778899\", \"car_id\": 1}',NULL,NULL,'2026-11-30 14:53:25'),
(39,NULL,NULL,'INQUIRY',NULL,'inquiries',5,NULL,'{\"name\": \"Lior Shalev\", \"phone\": \"+972538889900\", \"car_id\": 3}',NULL,NULL,'2026-11-30 14:53:25'),
(40,NULL,NULL,'INQUIRY',NULL,'inquiries',6,NULL,'{\"name\": \"Mhmd Nahya\", \"phone\": \"050-916-7477\", \"car_id\": 14}',NULL,NULL,'2026-11-30 17:01:28'),
(41,NULL,NULL,'UPDATE',NULL,'cars',10,'{\"price\": 2050000.00, \"status\": \"sold\"}','{\"price\": 2050000.00, \"status\": \"available\"}',NULL,NULL,'2026-11-30 18:35:23'),
(42,NULL,NULL,'UPDATE',NULL,'cars',10,'{\"price\": 2050000.00, \"status\": \"available\"}','{\"price\": 2050000.00, \"status\": \"reserved\"}',NULL,NULL,'2026-11-30 18:35:38'),
(43,NULL,NULL,'UPDATE',NULL,'cars',2,'{\"price\": 780000.00, \"status\": \"sold\"}','{\"price\": 780000.00, \"status\": \"available\"}',NULL,NULL,'2026-12-02 15:04:04'),
(44,NULL,NULL,'UPDATE',NULL,'cars',1,'{\"price\": 950000.00, \"status\": \"available\"}','{\"price\": 950000.00, \"status\": \"sold\"}',NULL,NULL,'2026-12-04 15:07:17'),
(45,NULL,NULL,'UPDATE',NULL,'cars',7,'{\"price\": 1900000.00, \"status\": \"sold\"}','{\"price\": 1900000.00, \"status\": \"available\"}',NULL,NULL,'2026-12-04 15:09:18'),
(46,NULL,NULL,'UPDATE',NULL,'cars',1,'{\"price\": 950000.00, \"status\": \"sold\"}','{\"price\": 950000.00, \"status\": \"available\"}',NULL,NULL,'2026-12-04 15:09:29'),
(47,NULL,NULL,'UPDATE',NULL,'cars',12,'{\"price\": 750000.00, \"status\": \"sold\"}','{\"price\": 750000.00, \"status\": \"available\"}',NULL,NULL,'2026-12-04 15:09:39'),
(48,NULL,NULL,'UPDATE',NULL,'cars',7,'{\"price\": 1900000.00, \"status\": \"available\"}','{\"price\": 1900000.00, \"status\": \"sold\"}',NULL,NULL,'2026-12-04 15:10:18'),
(49,NULL,NULL,'SALE',NULL,'sales',10,NULL,'{\"invoice_no\": \"INV-20261204-00010\", \"car_id\": 7, \"total_amount\": 1900000.00}',NULL,NULL,'2026-12-04 15:10:18'),
(50,1,'Nahya Admin','LOGIN','{\"key\": \"ui.activity.descriptions.login\", \"params\": {\"name\": \"Nahya Admin\"}}','users',1,NULL,'{\"email\":\"admin@nahya.com\"}','127.0.0.1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9818','2026-12-05 11:29:30'),
(51,1,'Nahya Admin','LOGIN','{\"key\": \"ui.activity.descriptions.login\", \"params\": {\"name\": \"Nahya Admin\"}}','users',1,NULL,'{\"email\":\"admin@nahya.com\"}','127.0.0.1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9818','2026-12-05 11:29:41'),
(52,1,'Nahya Admin','UPDATE','Car updated: NLM-0003','cars',3,'{\"price\": 690000.00, \"status\": \"available\"}','{\"price\": 690000.00, \"status\": \"sold\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-05 12:19:57'),
(53,1,'Nahya Admin','SALE','Sale INV-20261205-00011','sales',11,NULL,'{\"invoice_no\": \"INV-20261205-00011\", \"car_id\": 3, \"total_amount\": 690000.00, \"payment_method\": \"mixed\", \"payment_status\": \"paid\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-05 12:19:57'),
(54,1,'Nahya Admin','LOGIN','{\"key\":\"ui.activity.descriptions.login\",\"params\":{\"name\":\"Nahya Admin\"}}','users',1,NULL,'{\"email\":\"admin@nahya.com\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36','2026-12-06 14:20:48'),
(55,1,'Nahya Admin','LOGOUT','{\"key\":\"ui.activity.descriptions.logout\",\"params\":{\"name\":\"Nahya Admin\"}}','users',1,'{\"email\":\"admin@nahya.com\"}',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36','2026-12-06 14:21:22'),
(56,4,'Nahya Staff','LOGIN','{\"key\":\"ui.activity.descriptions.login\",\"params\":{\"name\":\"Nahya Staff\"}}','users',4,NULL,'{\"email\":\"staff@nahya.com\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36','2026-12-06 14:21:28'),
(57,1,'Nahya Admin','LOGIN','{\"key\":\"ui.activity.descriptions.login\",\"params\":{\"name\":\"Nahya Admin\"}}','users',1,NULL,'{\"email\":\"admin@nahya.com\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 14:22:59'),
(58,4,'Nahya Staff','LOGOUT','{\"key\":\"ui.activity.descriptions.logout\",\"params\":{\"name\":\"Nahya Staff\"}}','users',4,'{\"email\":\"staff@nahya.com\"}',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36','2026-12-06 14:25:03'),
(59,1,'Nahya Admin','LOGIN','{\"key\":\"ui.activity.descriptions.login\",\"params\":{\"name\":\"Nahya Admin\"}}','users',1,NULL,'{\"email\":\"admin@nahya.com\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36','2026-12-06 14:25:08'),
(60,1,'Nahya Admin','CREATE','{\"key\":\"ui.activity.descriptions.customer_created\",\"params\":{\"name\":\"سيبثسيب\"}}','customers',16,NULL,'{\"full_name\":\"\\u0633\\u064a\\u0628\\u062b\\u0633\\u064a\\u0628\",\"phone\":\"05-489-6321\",\"national_id\":\"333156198\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 14:36:07'),
(61,1,'Nahya Admin','DELETE','{\"key\":\"ui.activity.descriptions.customer_deleted\",\"params\":{\"name\":\"سيبثسيب\"}}','customers',16,'{\"full_name\":\"\\u0633\\u064a\\u0628\\u062b\\u0633\\u064a\\u0628\",\"phone\":\"05-489-6321\",\"national_id\":\"333156198\"}',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 14:36:18'),
(62,1,'Nahya Admin','UPDATE','{\"key\":\"ui.activity.descriptions.car_updated\",\"params\":{\"car\":\"Toyota Corolla\"}}','cars',15,'{\"stock_no\":\"NLM-0015\",\"title\":\"Toyota Corolla\",\"price\":\"80000.00\",\"cost_price\":\"67000.00\",\"mileage\":110000,\"status\":\"available\"}','{\"stock_no\":\"NLM-0015\",\"title\":\"Toyota Corolla\",\"price\":\"80000.00\",\"cost_price\":\"67000.00\",\"mileage\":110000,\"status\":\"available\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 14:36:57'),
(63,1,'Nahya Admin','UPDATE','{\"key\":\"ui.activity.descriptions.car_updated\",\"params\":{\"car\":\"Mercedes-Benz S 580 4MATIC\"}}','cars',1,'{\"stock_no\":\"NLM-0001\",\"title\":\"Mercedes-Benz S 580 4MATIC\",\"price\":\"950000.00\",\"cost_price\":\"870000.00\",\"mileage\":12500,\"status\":\"available\"}','{\"stock_no\":\"NLM-0001\",\"title\":\"Mercedes-Benz S 580 4MATIC\",\"price\":\"950000.00\",\"cost_price\":\"870000.00\",\"mileage\":12500,\"status\":\"available\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 14:49:50'),
(64,1,'Nahya Admin','UPDATE','{\"key\":\"ui.activity.descriptions.car_updated\",\"params\":{\"car\":\"Mercedes-Benz S 580 4MATIC\"}}','cars',1,'{\"stock_no\":\"NLM-0001\",\"title\":\"Mercedes-Benz S 580 4MATIC\",\"price\":\"950000.00\",\"cost_price\":\"870000.00\",\"mileage\":12500,\"status\":\"available\"}','{\"stock_no\":\"NLM-0001\",\"title\":\"Mercedes-Benz S 580 4MATIC\",\"price\":\"950000.00\",\"cost_price\":\"870000.00\",\"mileage\":12500,\"status\":\"available\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 14:49:58'),
(65,NULL,NULL,'INQUIRY','Inquiry from محمد محاميد','inquiries',7,NULL,'{\"name\": \"محمد محاميد\", \"phone\": \"0509874123\", \"car_id\": 5}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 15:12:17'),
(68,1,'Nahya Admin','UPDATE','{\"key\":\"ui.activity.descriptions.logos_updated\",\"params\":[]}','settings',0,'{\"logo_dark\":null}','{\"logo_dark\":\"brand\\/RumBVlBjbJiUZdvIa0EFgXt2a0bhEslFjAFYlVxH.png\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36','2026-12-06 15:53:54'),
(69,1,'Nahya Admin','UPDATE','{\"key\":\"ui.activity.descriptions.logos_updated\",\"params\":[]}','settings',0,'{\"logo_dark\":\"brand\\/RumBVlBjbJiUZdvIa0EFgXt2a0bhEslFjAFYlVxH.png\"}','{\"logo_dark\":null}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36','2026-12-06 15:54:11'),
(70,1,'Nahya Admin','UPDATE','{\"key\":\"ui.activity.descriptions.logos_updated\",\"params\":[]}','settings',0,'{\"logo_dark\":null}','{\"logo_dark\":\"brand\\/QOhpnxXFDhoKkap40iqgfmzlH7Cclzdyf1eCcZEz.png\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 16:01:16'),
(71,1,'Nahya Admin','UPDATE','{\"key\":\"ui.activity.descriptions.logos_updated\",\"params\":[]}','settings',0,'{\"logo_dark\":\"brand\\/QOhpnxXFDhoKkap40iqgfmzlH7Cclzdyf1eCcZEz.png\"}','{\"logo_dark\":null}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 16:01:44'),
(72,1,'Nahya Admin','UPDATE','{\"key\":\"ui.activity.descriptions.logos_updated\",\"params\":[]}','settings',0,'{\"logo_dark\":null}','{\"logo_dark\":\"brand\\/l0hssXLRC10ns7gYJ6RagjMoZbQLY7cJBdBOUJ0d.png\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 16:06:06'),
(73,1,'Nahya Admin','UPDATE','{\"key\":\"ui.activity.descriptions.logos_updated\",\"params\":[]}','settings',0,'{\"logo_light\":null}','{\"logo_light\":\"brand\\/Ybu8TAmJB1mow2qTkxp9yHpJPHVovKTigZnRTukd.png\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 16:06:46'),
(74,1,'Nahya Admin','UPDATE','{\"key\":\"ui.activity.descriptions.logos_updated\",\"params\":[]}','settings',0,'{\"favicon\":null}','{\"favicon\":\"brand\\/M8EtjNh9imI5RVfi5V6bafqJwELyDkco6Iu8C3e0.png\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 16:07:22'),
(75,1,'Nahya Admin','UPDATE','{\"key\":\"ui.activity.descriptions.logos_updated\",\"params\":[]}','settings',0,'{\"favicon\":\"brand\\/M8EtjNh9imI5RVfi5V6bafqJwELyDkco6Iu8C3e0.png\"}','{\"favicon\":null}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 16:07:32'),
(76,1,'Nahya Admin','CREATE','{\"key\":\"ui.activity.descriptions.customer_created\",\"params\":{\"name\":\"سيبث\"}}','customers',17,NULL,'{\"full_name\":\"\\u0633\\u064a\\u0628\\u062b\",\"phone\":\"052-000-0002\",\"national_id\":\"826644742\",\"email\":\"f862d04bbf@emailinbo.live\",\"city\":\"\\u062d\\u064a\\u0641\\u0627\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-12-06 16:57:31'),
(77,1,'Nahya Admin','LOGIN','{\"key\":\"ui.activity.descriptions.login\",\"params\":{\"name\":\"Nahya Admin\"}}','users',1,NULL,'{\"email\":\"admin@nahya.com\",\"username\":\"admin\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36','2026-12-07 17:00:52'),
(78,1,'Nahya Admin','LOGIN','{\"key\":\"ui.activity.descriptions.login\",\"params\":{\"name\":\"Nahya Admin\"}}','users',1,NULL,'{\"email\":\"admin@nahya.com\",\"username\":\"admin\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36','2026-12-07 17:01:17');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;

--
-- Table structure for table `brands`
--

DROP TABLE IF EXISTS `brands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `brands` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `name_he` varchar(80) DEFAULT NULL,
  `slug` varchar(80) NOT NULL,
  `country` varchar(80) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `brands_name_unique` (`name`),
  UNIQUE KEY `brands_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=128 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `brands`
--

/*!40000 ALTER TABLE `brands` DISABLE KEYS */;
INSERT INTO `brands` VALUES
(1,'Mercedes-Benz','מרצדס-בנץ','mercedes-benz','Germany',NULL,'2026-11-30 11:33:05','2026-12-01 09:30:53'),
(2,'BMW','ב מ וו','bmw','Germany',NULL,'2026-11-30 11:33:05','2026-12-01 09:30:52'),
(3,'Audi','אאודי','audi','Germany',NULL,'2026-11-30 11:33:05','2026-12-01 09:30:52'),
(4,'Porsche','פורשה','porsche','Germany',NULL,'2026-11-30 11:33:05','2026-12-01 09:30:53'),
(5,'Land Rover','לנד רובר','land-rover','United Kingdom',NULL,'2026-11-30 11:33:05','2026-12-01 09:30:53'),
(6,'Lexus','לקסוס','lexus','Japan',NULL,'2026-11-30 11:33:05','2026-12-01 09:30:53'),
(7,'Bentley','בנטלי','bentley','United Kingdom',NULL,'2026-11-30 11:33:05','2026-12-01 09:30:52'),
(8,'Rolls-Royce','רולס רויס','rolls-royce','United Kingdom',NULL,'2026-11-30 11:33:05','2026-12-01 09:30:53'),
(9,'Ferrari','פרארי','ferrari','Italy',NULL,'2026-11-30 11:33:05','2026-12-01 09:30:53'),
(10,'Lamborghini','למבורגיני','lamborghini','Italy',NULL,'2026-11-30 11:33:05','2026-12-01 09:30:53'),
(11,'Tesla','טסלה','tesla','United States',NULL,'2026-11-30 11:33:05','2026-12-01 09:30:53'),
(12,'GMC','ג\'י.אם.סי','gmc','United States',NULL,'2026-11-30 11:33:05','2026-12-01 09:30:52'),
(13,'Abarth','אבארט','abarth','Italy',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(14,'Avatr','אווטאר','avatr','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(15,'Autobianchi','אוטוביאנקי','autobianchi','Italy',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(16,'Omoda','אומודה','omoda','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(17,'Opel','אופל','opel','Germany',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(18,'ORA','אורה','ora','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(19,'EVeasy','אי.וי איזי','eveasy','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(20,'Aiways','איוויס','aiways','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(21,'Iveco','איווקו','iveco','Italy',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(22,'Aion','איון','aion','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(23,'IM','איי אם','im','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(24,'INEOS','אינאוס','ineos','United Kingdom',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(25,'Infiniti','אינפיניטי','infiniti','Japan',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(26,'Isuzu','איסוזו','isuzu','Japan',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(27,'LEVC','אל.אי.וי.סי','levc','United Kingdom',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(28,'LTI','אל.טי.איי','lti','United Kingdom',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(29,'Alfa Romeo','אלפא רומיאו','alfa-romeo','Italy',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(30,'Alpine','אלפין','alpine','France',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(31,'MG','אם ג\'י','mg','United Kingdom',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(32,'SWM','אס דאבל יו אמ','swm','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(33,'Aston Martin','אסטון מרטין','aston-martin','United Kingdom',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(34,'Acura','אקורה','acura','Japan',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(35,'XEV','אקס אי וי','xev','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(36,'Exeed','אקסיד','exeed','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(37,'XPENG','אקספנג','xpeng','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(38,'Arcfox','ארקפוקס','arcfox','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(39,'BAIC Motor','באייק','baic-motor','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(40,'BAW','בי.איי.דאבליו','baw','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(41,'BYD','בי.ווי.די','byd','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(42,'Buick','ביואיק','buick','United States',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(43,'Jaecoo','ג\'אקו','jaecoo','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(44,'GAC','ג\'י.איי.סי','gac','China',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(45,'Jeep','ג\'יפ','jeep','United States',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(46,'Genesis','ג\'נסיס','genesis','South Korea',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(47,'Goupil','גופיל','goupil','France',NULL,'2026-12-01 09:30:52','2026-12-01 09:30:52'),
(48,'Jiayuan','גיאיוואן','jiayuan','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(49,'Great Wall','גרייט וול','great-wall','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(50,'JAC','ג׳יי.איי.סי','jac','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(51,'Geely','ג׳ילי','geely','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(52,'WM Motors','דאבל יו אם מוטורס','wm-motors','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(53,'Dayun','דאיון','dayun','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(54,'Dacia','דאצ\'יה','dacia','Romania',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(55,'Dodge','דודג\'','dodge','United States',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(56,'DongFeng','דונגפנג','dongfeng','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(57,'DS','די.אס','ds','France',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(58,'Daewoo','דייהו','daewoo','South Korea',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(59,'Daihatsu','דייהטסו','daihatsu','Japan',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(60,'Deepal','דיפאל','deepal','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(61,'Hummer','האמר','hummer','United States',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(62,'HONGQI','הונגצ\'י','hongqi','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(63,'Honda','הונדה','honda','Japan',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(64,'Voyah','וויה','voyah','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(65,'Volvo','וולוו','volvo','Sweden',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(66,'WEY','ויי','wey','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(67,'Zeekr','זיקר','zeekr','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(68,'Tata','טאטא','tata','India',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(69,'Toyota','טויוטה','toyota','Japan',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(70,'Jaguar','יגואר','jaguar','United Kingdom',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(71,'Yudo','יודו','yudo','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(72,'Hyundai','יונדאי','hyundai','South Korea',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(73,'Lada','לאדה','lada','Russia',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(74,'Lotus','לוטוס','lotus','United Kingdom',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(75,'Lynk & Co','לינק אנד קו','lynk-co','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(76,'Lincoln','לינקולן','lincoln','United States',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(77,'Linxys','לינקסיס','linxys','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(78,'Leapmotor','ליפמוטור','leapmotor','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(79,'Lancia','לנצ\'יה','lancia','Italy',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(80,'Mazda','מאזדה','mazda','Japan',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(81,'MAN','מאן','man','Germany',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(82,'Morgan','מורגן','morgan','United Kingdom',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(83,'Maserati','מזראטי','maserati','Italy',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(84,'Mini','מיני','mini','United Kingdom',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(85,'Mitsubishi','מיצובישי','mitsubishi','Japan',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(86,'McLaren','מקלארן','mclaren','United Kingdom',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(87,'Maxus','מקסוס','maxus','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(88,'Neta','נטע','neta','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(89,'NIO','ניאו','nio','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(90,'Nissan','ניסאן','nissan','Japan',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(91,'Nanjing','ננג\'ינג','nanjing','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(92,'Saab','סאאב','saab','Sweden',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(93,'SsangYong','סאנגיונג','ssangyong','South Korea',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(94,'Today Sunshine','סאנשיין','today-sunshine','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(95,'Subaru','סובארו','subaru','Japan',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(96,'Suzuki','סוזוקי','suzuki','Japan',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(97,'Seat','סיאט','seat','Spain',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(98,'Citroen','סיטרואן','citroen','France',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(99,'Smart','סמארט','smart','Germany',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(100,'Cenntro','סנטרו','cenntro','United States',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(101,'Skoda','סקודה','skoda','Czech Republic',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(102,'Skywell','סקייוול','skywell','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(103,'Seres','סרס','seres','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(104,'Farizon','פאריזון','farizon','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(105,'Foton','פוטון','foton','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(106,'Polestar','פולסטאר','polestar','Sweden',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(107,'Volkswagen','פולקסווגן','volkswagen','Germany',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(108,'Pontiac','פונטיאק','pontiac','United States',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(109,'Ford','פורד','ford','United States',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(110,'Forthing','פורתינג','forthing','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(111,'Piaggio','פיאג\'ו','piaggio','Italy',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(112,'Fiat','פיאט','fiat','Italy',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(113,'Peugeot','פיג\'ו','peugeot','France',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(114,'Chery','צ׳רי','chery','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(115,'Cadillac','קאדילק','cadillac','United States',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(116,'Karma','קארמה','karma','United States',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(117,'Cupra','קופרה','cupra','Spain',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(118,'Kia','קיה','kia','South Korea',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(119,'KGM','קיי גי אם','kgm','South Korea',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(120,'Chrysler','קרייזלר','chrysler','United States',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(121,'RAM','ראם','ram','United States',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(122,'Rover','רובר','rover','United Kingdom',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(123,'Rox','רוקס','rox','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(124,'ReHigh','ריהיי','rehigh','China',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(125,'Renault','רנו','renault','France',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(126,'Chevrolet','שברולט','chevrolet','United States',NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53'),
(127,'Automotive Industries','תעשיות רכב','automotive-industries',NULL,NULL,'2026-12-01 09:30:53','2026-12-01 09:30:53');
/*!40000 ALTER TABLE `brands` ENABLE KEYS */;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;

--
-- Table structure for table `car_images`
--

DROP TABLE IF EXISTS `car_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `car_images` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `car_id` bigint(20) unsigned NOT NULL,
  `path` varchar(255) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `car_images_car_id_foreign` (`car_id`),
  CONSTRAINT `car_images_car_id_foreign` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `car_images`
--

/*!40000 ALTER TABLE `car_images` DISABLE KEYS */;
INSERT INTO `car_images` VALUES
(13,1,'cars/nlm-01-1.jpg',1,0,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(14,1,'cars/nlm-01-2.jpg',0,1,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(15,2,'cars/nlm-02-1.jpg',1,0,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(16,2,'cars/nlm-02-2.jpg',0,1,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(17,3,'cars/nlm-03-1.jpg',1,0,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(18,3,'cars/nlm-03-2.jpg',0,1,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(19,4,'cars/nlm-04-1.jpg',1,0,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(20,4,'cars/nlm-04-2.jpg',0,1,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(21,5,'cars/nlm-05-1.jpg',1,0,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(22,5,'cars/nlm-05-2.jpg',0,1,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(23,6,'cars/nlm-06-1.jpg',1,0,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(24,6,'cars/nlm-06-2.jpg',0,1,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(25,7,'cars/nlm-07-1.jpg',1,0,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(26,7,'cars/nlm-07-2.jpg',0,1,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(27,8,'cars/nlm-08-1.jpg',1,0,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(28,8,'cars/nlm-08-2.jpg',0,1,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(29,9,'cars/nlm-09-1.jpg',1,0,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(30,9,'cars/nlm-09-2.jpg',0,1,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(31,10,'cars/nlm-10-1.jpg',1,0,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(32,10,'cars/nlm-10-2.jpg',0,1,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(33,11,'cars/nlm-11-1.jpg',1,0,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(34,11,'cars/nlm-11-2.jpg',0,1,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(35,12,'cars/nlm-12-1.jpg',1,0,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(36,12,'cars/nlm-12-2.jpg',0,1,'2026-11-30 12:13:49','2026-11-30 12:13:49'),
(37,14,'cars/ceH1c5Wcu1O16RF9UZvkdnG7tUh2uLpg3eozaJQ7.webp',1,1,'2026-11-30 16:37:08','2026-11-30 16:37:08'),
(38,14,'cars/EYU89mSYwEF1RrBVTh0zTQtcGWGJj5LRJLxI6o8K.webp',0,2,'2026-11-30 16:38:08','2026-11-30 16:38:08'),
(39,15,'cars/KQG1lNVc7Y6EZZ6ji3rW2g68f8nh8h2c4C6TdTLM.jpg',0,1,'2026-12-03 10:11:52','2026-12-06 14:36:53'),
(40,15,'cars/QGRXaEyk9k0VCHK3wMqtCMtNtJBI8gfNs9aa5xhb.jpg',0,2,'2026-12-03 10:12:20','2026-12-06 14:36:53'),
(41,15,'cars/hhQHnrEJNYw16UjgHZEvHrt50LJXdFrZPQE6IS5Q.jpg',1,3,'2026-12-03 10:12:34','2026-12-06 14:36:53'),
(42,15,'cars/DM8GfDb3vtMbbqtFzmTvKvVixd0rn2bgzXXXiwAV.jpg',0,4,'2026-12-03 10:12:42','2026-12-06 14:36:53');
/*!40000 ALTER TABLE `car_images` ENABLE KEYS */;

--
-- Table structure for table `car_models`
--

DROP TABLE IF EXISTS `car_models`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `car_models` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `name_he` varchar(100) DEFAULT NULL,
  `body_type` enum('sedan','suv','coupe','convertible','hatchback','pickup') DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `car_models_brand_id_name_unique` (`brand_id`,`name`),
  CONSTRAINT `car_models_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2225 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `car_models`
--

/*!40000 ALTER TABLE `car_models` DISABLE KEYS */;
INSERT INTO `car_models` VALUES
(1,1,'S-class','S-class','sedan','2026-11-30 11:33:05','2026-12-01 09:33:13'),
(2,2,'7 Series','סדרה 7','sedan','2026-11-30 11:33:05','2026-12-01 09:30:52'),
(3,3,'A8','A8','sedan','2026-11-30 11:33:05','2026-12-01 09:30:52'),
(4,4,'911','911','coupe','2026-11-30 11:33:05','2026-12-01 09:30:53'),
(5,5,'Range Rover','ריינג\' רובר','suv','2026-11-30 11:33:05','2026-12-01 09:30:53'),
(6,6,'LX','LX','suv','2026-11-30 11:33:05','2026-12-01 09:30:53'),
(7,7,'Continental GT','קונטיננטל GT','coupe','2026-11-30 11:33:05','2026-12-01 09:30:52'),
(8,8,'Ghost','גוסט','sedan','2026-11-30 11:33:05','2026-12-01 09:30:53'),
(9,9,'Roma','רומא','coupe','2026-11-30 11:33:05','2026-12-01 09:30:53'),
(10,10,'Urus','אורוס','suv','2026-11-30 11:33:05','2026-12-01 09:30:53'),
(11,11,'Model S','מודל S','sedan','2026-11-30 11:33:05','2026-12-01 09:30:53'),
(12,12,'Yukon','יוקון','suv','2026-11-30 11:33:05','2026-12-01 09:30:52'),
(1119,3,'100','100',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1120,3,'80','80',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1121,3,'A1','A1',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1122,3,'A3','A3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1123,3,'A4','A4',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1124,3,'A5','A5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1125,3,'A6','A6',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1126,3,'A6 e-tron','A6 e-tron',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1127,3,'A7','A7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1128,3,'E-tron','E-tron',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1129,3,'E-tron GT','E-tron GT',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1130,3,'Q2','Q2',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1131,3,'Q3','Q3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1132,3,'Q4 e-tron','Q4 e-tron',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1133,3,'Q5','Q5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1134,3,'Q6 e-tron','Q6 e-tron',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1135,3,'Q7','Q7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1136,3,'Q8','Q8',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1137,3,'Q8 e-tron','Q8 e-tron',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1138,3,'R8','R8',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1139,3,'RS 3','RS 3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1140,3,'RS 4','RS 4',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1141,3,'RS 5','RS 5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1142,3,'RS 6','RS 6',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1143,3,'RS 7','RS 7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1144,3,'RS E-tron GT','RS E-tron GT',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1145,3,'RS Q3','RS Q3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1146,3,'RS Q8','RS Q8',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1147,3,'S1','S1',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1148,3,'S3','S3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1149,3,'S4','S4',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1150,3,'S5','S5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1151,3,'S6','S6',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1152,3,'S7','S7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1153,3,'S8','S8',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1154,3,'SQ2','SQ2',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1155,3,'SQ5','SQ5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1156,3,'SQ7','SQ7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1157,3,'SQ8','SQ8',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1158,3,'SQ8 e-tron','SQ8 e-tron',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1159,3,'TT','TT',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1160,13,'124 Spider','124 ספיידר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1161,13,'500','500',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1162,13,'500E','500E',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1163,13,'595','595',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1164,13,'695','695',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1165,13,'Ponte Ivo','פונטו איבו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1166,14,'11','11',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1167,15,'Y10','Y10',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1168,16,'7','7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1169,16,'9','9',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1170,17,'Adam','אדם',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1171,17,'Omega','אומגה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1172,17,'Insignia','אינסיגניה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1173,17,'Astra','אסטרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1174,17,'Greenland','גרנדלנד',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1175,17,'Vivaro','ויוארו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1176,17,'Vectra','וקטרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1177,17,'Zafira','זאפירה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1178,17,'Zafira Life','זאפירה לייף',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1179,17,'Tigra','טיגרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1180,17,'Movano','מובאנו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1181,17,'Mokka','מוקה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1182,17,'Meriva','מריבה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1183,17,'Frontera','פרונטרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1184,17,'Combo','קומבו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1185,17,'Corsa','קורסה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1186,17,'Cascade','קסקדה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1187,17,'Crossland','קרוסלנד',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1188,17,'Crosland X','קרוסלנד X',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1189,18,'03','03',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1190,18,'07','07',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1191,18,'5','5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1192,19,'Limo','Limo',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1193,20,'U5','U5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1194,20,'U6','U6',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1195,21,'Daily','דיילי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1196,21,'Massif','מאסיף',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1197,22,'V','V',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1198,22,'Y','Y',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1199,23,'IM5','IM5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1200,23,'IM6','IM6',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1201,24,'Grenadier','גרנדיר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1202,25,'EX37','EX37',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1203,25,'FX35','FX35',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1204,25,'FX37','FX37',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1205,25,'FX50','FX50',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1206,25,'G37','G37',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1207,25,'Q30','Q30',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1208,25,'Q50','Q50',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1209,25,'Q60','Q60',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1210,25,'Q70','Q70',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1211,25,'QX30','QX30',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1212,25,'QX50','QX50',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1213,25,'QX55','QX55',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1214,25,'QX60','QX60',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1215,25,'QX70','QX70',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1216,26,'Ippon','איפון',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1217,26,'Axiom','אקסיום',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1218,26,'D-Max','די-מקס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1219,26,'Trooper','טרופר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1220,26,'Rodeo','רודאו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1221,27,'TX','TX',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1222,27,'VN5','VN5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1223,29,'145','145',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1224,29,'146','146',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1225,29,'147','147',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1226,29,'156','156',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1227,29,'159','159',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1228,29,'166','166',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1229,29,'4C','4C',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1230,29,'75','75',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1231,29,'GT','GT',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1232,29,'GTV','GTV',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1233,29,'Brara','בררה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1234,29,'Giulia','ג\'וליה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1235,29,'Giulietta','ג\'ולייטה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1236,29,'Jr','ג\'וניור',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1237,29,'Tonella','טונלה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1238,29,'MiTo','מיטו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1239,29,'Stelvio','סטלביו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1240,29,'Spider','ספיידר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1241,30,'A110','A110',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1242,30,'A290','A290',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1243,31,'350','350',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1244,31,'550','550',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1245,31,'EHS PHEV','EHS PHEV',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1246,31,'HS','HS',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1247,31,'MG3','MG3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1248,31,'MG4','MG4',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1249,31,'MG5','MG5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1250,31,'RX5','RX5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1251,31,'S5','S5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1252,31,'S6','S6',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1253,31,'S9','S9',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1254,31,'ZR','ZR',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1255,31,'ZS','ZS',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1256,31,'ZT','ZT',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1257,31,'Marvel R','מארוול R',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1258,31,'Cyberster','סייברסטר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1259,32,'G01','G01',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1260,32,'X30LEV','X30LEV',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1261,33,'DB11','DB11',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1262,33,'DB12','DB12',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1263,33,'DB9','DB9',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1264,33,'DBS','DBS',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1265,33,'DBX','DBX',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1266,33,'Rapide','Rapide',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1267,33,'Vantage','ואנטאג\'',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1268,33,'Vanquish','ואנקוויש',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1269,34,'MDX','MDX',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1270,34,'Integra','אינטגרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1271,37,'G3','G3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1272,37,'G6','G6',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1273,37,'G9','G9',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1274,37,'P7','P7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1275,37,'P7+','P7+',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1276,2,'I5','I5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1277,2,'IX1','IX1',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1278,2,'M2','M2',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1279,2,'M3','M3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1280,2,'M4','M4',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1281,2,'M5','M5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1282,2,'M6','M6',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1283,2,'M8','M8',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1284,2,'X1','X1',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1285,2,'X2','X2',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1286,2,'X3','X3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1287,2,'X3 M','X3 M',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1288,2,'X4','X4',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1289,2,'X4 M','X4 M',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1290,2,'X5','X5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1291,2,'X5 M','X5 M',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1292,2,'X6','X6',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1293,2,'X6 M','X6 M',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1294,2,'X7','X7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1295,2,'XM','XM',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1296,2,'Z3','Z3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1297,2,'Z4','Z4',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1298,2,'i3','i3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1299,2,'i4','i4',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1300,2,'i7','i7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1301,2,'i8','i8',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1302,2,'iX','iX',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1303,2,'iX2','iX2',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1304,2,'iX3','iX3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1305,2,'1 Series','סדרה 1',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1306,2,'2 Series','סדרה 2',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1307,2,'3 Series','סדרה 3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1308,2,'4 Series','סדרה 4',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1309,2,'5 Series','סדרה 5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1310,2,'6 Series','סדרה 6',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1311,2,'8 Series','סדרה 8',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1312,39,'EU5','EU5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1313,40,'Pony','פוני',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1314,41,'ETP3','ETP3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1315,41,'Atto 2','אטו 2',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1316,41,'Atto 3','אטו 3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1317,41,'Dolphin','דולפין',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1318,41,'Dolphin Surf','דולפין סרף',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1319,41,'Han','האן',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1320,41,'Tang','טאנג',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1321,41,'C. Leon 07','סי ליאון 07',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1322,41,'C. Lyon 05','סי ליון 05',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1323,41,'Sil','סיל',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1324,41,'Seal 5','סיל 5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1325,41,'Seal U','סיל U',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1326,42,'Enclave','אנקלייב',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1327,42,'La Cyber','לה-סייבר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1328,42,'La Crosse','לה-קרוס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1329,42,'Lucerne','לוצרן',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1330,42,'Avenue Park','פארק אבניו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1331,42,'Rendezvous','רנדוו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1332,7,'Bentayga','בנטאיגה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1333,7,'Mulsanne','מולסאן',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1334,7,'Flying Spur','פליינג ספור',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1335,7,'Continental','קונטיננטל',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1336,43,'J5','J5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1337,43,'J7','J7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1338,43,'J8','J8',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1339,44,'GE3','GE3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1340,44,'Isle of HT','איון HT',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1341,12,'Acadia','אכאדיה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1342,12,'Jimmy','ג\'ימי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1343,12,'Hummer EV','האמר EV',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1344,12,'Hummer EV pickup','האמר EV פיקאפ',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1345,12,'Andora','ונדורה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1346,12,'Suburban','סאברבן',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1347,12,'Savannah','סוואנה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1348,12,'Sonoma','סונומה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1349,12,'Sierra','סיירה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1350,12,'Sierra EV','סיירה EV',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1351,12,'Safari','ספארי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1352,45,'Avenger','אוונגר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1353,45,'Gladiator','גלדיאטור',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1354,45,'Grand Wagoneer','גראנד וואגוניר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1355,45,'Grand Cherokee','גרנד צ\'ירוקי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1356,45,'Wagoneer','וגוניר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1357,45,'Patriot','פטריוט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1358,45,'Cherokee','צ\'ירוקי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1359,45,'Commander','קומנדר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1360,45,'Compass','קומפאס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1361,45,'Renegade','רנגייד',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1362,45,'Wrangler','רנגלר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1363,46,'G70','G70',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1364,46,'G80','G80',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1365,46,'G90','G90',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1366,46,'GV60','GV60',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1367,46,'GV70','GV70',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1368,46,'GV80','GV80',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1369,48,'Komi','קומי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1370,49,'C10','C10',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1371,49,'Hover H6','הובר H6',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1372,49,'Steed','סטיד',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1373,49,'Florida','פלוריד',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1374,49,'Colbert','קולבר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1375,50,'30','30',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1376,50,'E-JS4','E-JS4',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1377,50,'E-S2','E-S2',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1378,50,'E-S4','E-S4',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1379,50,'IC5','IC5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1380,51,'Galaxy E5','גלקסי E5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1381,51,'Geometry C','Geometry C',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1382,51,'EM-I stars','סטאריי EM-I',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1383,52,'Double U 5','דאבל יו 5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1384,54,'Bigster','ביגסטר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1385,54,'Jogger','ג׳וגר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1386,54,'Duster','דאסטר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1387,54,'Dokker','דוקר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1388,54,'Logan','לוגאן',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1389,54,'Lodgy','לודג\'י',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1390,54,'Sandero','סנדרו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1391,54,'Sandro Stepway','סנדרו Stepway',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1392,54,'Spring','ספרינג',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1393,55,'Avenger','אוונג\'ר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1394,55,'Journey','ג\'רני',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1395,55,'Durango','דורנגו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1396,55,'Nitro','ניטרו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1397,55,'Charger','צ\'ארג\'ר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1398,55,'Challenger','צ\'לנג\'ר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1399,55,'Caliber','קאליבר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1400,55,'Caravan','קראוון',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1401,56,'C31','C31',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1402,56,'C32','C32',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1403,56,'C35','C35',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1404,56,'KO1','KO1',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1405,56,'KO2','KO2',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1406,56,'KO5','KO5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1407,56,'MHERO 1','MHERO 1',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1408,56,'Box','בוקס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:55'),
(1409,56,'Glory 580','גלורי 580',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1410,56,'Mage','מייג׳',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1411,57,'3','3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1412,57,'4','4',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1413,57,'5','5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1414,57,'7','7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1415,58,'Espero','אספרו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1416,58,'Tacoma','טאקומה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1417,58,'Tico','טיקו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1418,58,'Lanos','לאנוס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1419,58,'Leganza','לגנזה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1420,58,'Mattis','מאטיס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1421,58,'Musso','מוסו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1422,58,'Nubira','נובירה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1423,58,'Nexia','נקסייה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1424,58,'Super salon','סופר סלון',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1425,58,'Prince','פרינס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1426,58,'Chairman','צ\'רמן',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1427,58,'Coronado','קורנדו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1428,58,'Racer','רייסר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1429,59,'YRV','YRV',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1430,59,'Applause','אפלאוז',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1431,59,'Grand Mob','גרנד מוב',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1432,59,'Terios','טריוס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1433,59,'Materia','מאטריה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1434,59,'Sirion','סיריון',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1435,59,'Feroza','פרוזה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1436,59,'Cuore','קורה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1437,59,'Shard','שרייד',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1438,60,'S05','S05',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1439,60,'S07','S07',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1440,61,'H1','H1',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1441,61,'H2','H2',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1442,61,'H3','H3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1443,62,'E-HS9','E-HS9',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1444,62,'EH7','EH7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1445,62,'EHS5','EHS5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1446,62,'EHS7','EHS7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1447,62,'H5','הוסדו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:55'),
(1448,63,'CR-V','CR-V',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1449,63,'CR-Z','CR-Z',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1450,63,'FR-V','FR-V',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1451,63,'HR-V','HR-V',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1452,63,'S2000','S2000',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1453,63,'Odyssey','אודיסיי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1454,63,'Insight','אינסייט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1455,63,'Accord','אקורד',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1456,63,'Jazz','ג\'אז',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1457,63,'Legend','לג\'נד',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1458,63,'Stream','סטרים',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1459,63,'Civic','סיוויק',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1460,63,'Civic Type R','סיוויק Type R',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1461,63,'City','סיטי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1462,63,'Pilot','פיילוט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1463,63,'Prelude','פרלוד',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1464,63,'Clarity','קלריטי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1465,64,'Dream','דרים',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1466,64,'Free','פרי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1467,64,'Courage','קוראז',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1468,65,'850','850',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1469,65,'940','940',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1470,65,'960','960',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1471,65,'C30','C30',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1472,65,'C40','C40',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1473,65,'C70','C70',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1474,65,'ES90','ES90',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1475,65,'EX30','EX30',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1476,65,'EX90','EX90',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1477,65,'S40','S40',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1478,65,'S60','S60',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1479,65,'S70','S70',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1480,65,'S80','S80',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1481,65,'S90','S90',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1482,65,'V40','V40',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1483,65,'V50','V50',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1484,65,'V60','V60',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1485,65,'V70','V70',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1486,65,'V90','V90',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1487,65,'XC40','XC40',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1488,65,'XC60','XC60',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1489,65,'XC70','XC70',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1490,65,'XC90','XC90',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1491,66,'Kofi 01','קופי 01',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1492,66,'Kofi 02','קופי 02',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1493,67,'001','001',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1494,67,'7X','7X',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1495,67,'X','X',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1496,68,'Telephone line','טלקוליין',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1497,68,'Sumo','סומו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1498,68,'Sierra','סיירה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1499,68,'Safari','ספארי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1500,69,'C-HR','C-HR',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1501,69,'C-HR+','C-HR+',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1502,69,'FJ Cruiser','FJ קרוזר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1503,69,'GT86','GT86',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1504,69,'MR 2','MR 2',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1505,69,'RAV4','RAV4',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1506,69,'bZ4X','bZ4X',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1507,69,'iQ','iQ',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1508,69,'Avalon','אוולון',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1509,69,'Avensis','אוונסיס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1510,69,'Auris','אוריס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1511,69,'Aygo','אייגו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1512,69,'Aygo X','אייגו X',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1513,69,'Grand Highlander','גראנד היילנדר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1514,69,'HiAce','הייאס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1515,69,'Highlander','היילנדר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1516,69,'Hilux','היילקס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1517,69,'Hilux Vigo','היילקס ויגו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1518,69,'Venza','ונזה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1519,69,'Verso','ורסו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1520,69,'Verso-S','ורסו-S',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1521,69,'Tacoma','טאקומה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1522,69,'Tundra','טונדרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1523,69,'Yaris','יאריס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1524,69,'Yaris GR','יאריס GR',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1525,69,'Yaris Cross','יאריס קרוס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1526,69,'Land Cruiser','לנד קרוזר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1527,69,'Supra','סופרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1528,69,'Starlet','סטארלט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1529,69,'Sienna','סיינה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1530,69,'Celica','סליקה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1531,69,'Sequoia','סקויה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1532,69,'4Runner','פור-ראנר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1533,69,'Proace','פרואייס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1534,69,'Proace Max','פרואייס מקס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1535,69,'Proace City','פרואייס סיטי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1536,69,'Previa','פריוויה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1537,69,'Prius','פריוס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1538,69,'Prius Plus','פריוס פלוס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1539,69,'Camry','קאמרי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1540,69,'Corolla','קורולה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1541,69,'Corolla Verso','קורולה ורסו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1542,69,'Corolla Cross','קורולה קרוס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1543,69,'Crown','קראון',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1544,69,'Crown Signia','קראון סיגנה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1545,11,'Model 3','מודל 3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1546,11,'Model X','מודל X',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1547,11,'Model Y','מודל Y',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1548,11,'Cybertruck','סייבטראק',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1549,70,'E-Pace','E-Pace',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1550,70,'F-Pace','F-Pace',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1551,70,'F-type','F-type',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1552,70,'I-Pace','I-Pace',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1553,70,'S-type','S-type',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1554,70,'X-type','X-type',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1555,70,'XE','XE',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1556,70,'XF','XF',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1557,70,'XJ','XJ',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1558,70,'XK','XK',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1559,71,'He will admit 3','יודו 3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1560,72,'Accent','אקסנט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1561,72,'H-1 / i800','H-1 / i800',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1562,72,'H100','H100',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1563,72,'H350','H350',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1564,72,'i20 Cross','I20 קרוס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1565,72,'I20N','I20N',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1566,72,'I30N','I30N',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1567,72,'I35','I35',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1568,72,'i10','i10',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1569,72,'i20','i20',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1570,72,'i30','i30',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1571,72,'i40','i40',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1572,72,'ix20','ix20',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1573,72,'ix35','ix35',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1574,72,'ix55','ix55',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1575,72,'Atos','אטוס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1576,72,'Ioniq','איוניק',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1577,72,'Ioniq 5','איוניק 5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1578,72,'Ioniq 5 N','איוניק 5 N',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1579,72,'Ioniq 6','איוניק 6',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1580,72,'Ioniq 9','איוניק 9',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1581,72,'Elantra','אלנטרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1582,72,'Elantra N','אלנטרה N',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1583,72,'Accent i25','אקסנט i25',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1584,72,'Bayon','באיון',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1585,72,'Genesis','ג\'נסיס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1586,72,'Galloper','גאלופר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1587,72,'Getz','גטס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1588,72,'Grandeur','גרנדיור',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1589,72,'Veloster','ולוסטר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1590,72,'Venue','וניו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1591,72,'Trajet','טרג\'ט',NULL,'2026-12-01 09:33:13','2026-12-05 11:26:47'),
(1592,72,'Tucson','טוסון',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1593,72,'Lantra','לנטרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1594,72,'Matrix','מטריקס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1595,72,'Sonata','סונטה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1596,72,'Staria','סטאריה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1597,72,'Santa Fe','סנטה פה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1598,72,'Palisade','פליסייד',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1599,72,'Kona','קונה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1600,72,'Coupe','קופה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1601,73,'2108','2108',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1602,73,'2109','2109',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1603,73,'Niva','ניבה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1604,73,'Samara','סמרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1605,74,'Emira','אמירה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1606,75,'01','01',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1607,75,'02','02',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1608,75,'08','08',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1609,76,'LS','LS',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1610,76,'MKC','MKC',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1611,76,'MKS','MKS',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1612,76,'MKT','MKT',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1613,76,'MKZ','MKZ',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1614,76,'Aviator','אביאטור',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1615,76,'Zephyr','זפיר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1616,76,'Town Car','טאון קאר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1617,76,'Navigator','נביגטור',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1618,78,'B10','B10',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1619,78,'C10','C10',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1620,78,'T03','T03',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1621,10,'Huracan','הורקאן',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1622,10,'Revuelto','רוולטו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1623,5,'Discovery','דיסקברי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1624,5,'Discovery Sport','דיסקברי ספורט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1625,5,'Defender','דיפנדר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1626,5,'Freelander','פרילנדר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1627,5,'Range Rover Evoque','ריינג\' רובר איווק',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1628,5,'Range Rover Velar','ריינג\' רובר ולאר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1629,5,'Range Rover Sport','ריינג\' רובר ספורט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1630,79,'Epsilon','אפסילון',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1631,79,'Dedra','דדרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1632,79,'Delta','דלתא',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1633,79,'Kappa','קאפה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1634,6,'LBX','LBX',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1635,6,'CT','CT',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1636,6,'ES','ES',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1637,6,'GS','GS',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1638,6,'GX','GX',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1639,6,'IS','IS',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1640,6,'LC','LC',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1641,6,'LM350H','LM350H',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1642,6,'LS','LS',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1643,6,'NX','NX',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1644,6,'RC','RC',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1645,6,'RX','RX',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1646,6,'RZ','RZ',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1647,6,'SC','SC',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1648,6,'TX','TX',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1649,6,'UX','UX',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1650,80,'121','121',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1651,80,'2','2',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1652,80,'3','3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1653,80,'323','323',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1654,80,'5','5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1655,80,'6','6',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1656,80,'626','626',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1657,80,'B-series','B-series',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1658,80,'BT-50','BT-50',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1659,80,'CX-3','CX-3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1660,80,'CX-30','CX-30',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1661,80,'CX-5','CX-5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1662,80,'CX-50','CX-50',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1663,80,'CX-60','CX-60',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1664,80,'CX-9','CX-9',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1665,80,'CX-90','CX-90',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1666,80,'MPV','MPV',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1667,80,'MX-3','MX-3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1668,80,'MX-30','MX-30',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1669,80,'MX-5','MX-5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1670,80,'Demio','דמיו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1671,80,'Tribute','טריביוט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1672,80,'Pharmsy','פרמסי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1673,80,'Cassados 9','קסדוס 9',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1674,81,'TGE','TGE',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1675,83,'MC20','MC20',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1676,83,'Ghibli','גיבלי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1677,83,'Gran Turismo','גראן-טוריסמו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1678,83,'Gran-Cabrio','גראן-קבריו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1679,83,'Gracala','גרקאלה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1680,83,'Levante','לבנטה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1681,83,'Quattroporte','קוואטרופורטה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1682,84,'Iceman','אייסמן',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1683,84,'Paceman','פייסמן',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1684,84,'Countryman','קאנטרימן',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1685,84,'Cooper','קופר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1686,84,'Cooper SE (streetcar)','קופר SE (חשמלית)',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1687,84,'Cooper Cabriolet','קופר קבריולט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1688,84,'Clubman','קלאבמן',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1689,84,'Roadster','רודסטר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1690,85,'3000 GT','3000 GT',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1691,85,'ASX','ASX',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1692,85,'L300','L300',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1693,85,'L400','L400',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1694,85,'i-MiEV','i-MiEV',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1695,85,'Outlander','אאוטלנדר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1696,85,'Attrage','אטראז\'',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1697,85,'Eclipse','אקליפס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1698,85,'Eclipse Cross','אקליפס קרוס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1699,85,'Gallant','גאלאנט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1700,85,'Grandis','גרנדיס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1701,85,'Triton / L200','טרייטון / L200',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1702,85,'Charisma','כריזמה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1703,85,'Lancer','לנסר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1704,85,'Lancer Evolution','לנסר איוולושן',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1705,85,'Montero Sport','מונטרו ספורט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1706,85,'Super Lancer','סופר לנסר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1707,85,'Spice chalk','ספייס גיר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1708,85,'Spice Wagon','ספייס וואגן',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1709,85,'Spice Star','ספייס סטאר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1710,85,'Pajero','פג\'רו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1711,85,'Canter','קאנטר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1712,85,'Colt','קולט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1713,86,'720S','720S',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1714,87,'V80','V80',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1715,87,'Delivery island 7','אי דליברי 7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1716,87,'Delivery island 9','אי דליברי 9',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1717,87,'Non-delivery 3','אי-דליוור 3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1718,87,'Non-delivery 5','אי-דליוור 5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1719,87,'E-tron 9','אי-טרון 9',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1720,87,'Ioniq 5','איוניק 5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1721,87,'Ioniq 6','איוניק 6',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1722,87,'Mipa 7','מיפה 7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1723,87,'map 9','מיפה 9',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1724,1,'A-class','A-class',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1725,1,'AMG GT','AMG GT',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1726,1,'AMG GT 4-Door Coupe','AMG GT 4 דל\' קופה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1727,1,'B-class','B-class',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1728,1,'C-class','C-class',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1729,1,'CL','CL',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1730,1,'CLA','CLA',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1731,1,'CLA Coupe','CLA Coupe',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1732,1,'CLC','CLC',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1733,1,'CLE','CLE',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1734,1,'CLK','CLK',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1735,1,'CLS','CLS',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1736,1,'E-class','E-class',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1737,1,'EQA','EQA',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1738,1,'EQB','EQB',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1739,1,'EQC','EQC',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1740,1,'EQE','EQE',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1741,1,'EQE SUV','EQE SUV',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1742,1,'EQS','EQS',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1743,1,'EQS SUV','EQS SUV',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1744,1,'EQV','EQV',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1745,1,'G-class','G-class',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1746,1,'GL','GL',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1747,1,'GLA','GLA',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1748,1,'GLB','GLB',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1749,1,'GLC','GLC',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1750,1,'GLC Coupe','GLC קופה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1751,1,'GLE','GLE',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1752,1,'GLE Coupe','GLE Coupe',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1753,1,'GLK','GLK',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1754,1,'GLS','GLS',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1755,1,'ML','ML',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1756,1,'R-class','R-class',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1757,1,'SL','SL',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1758,1,'SLC','SLC',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1759,1,'SLK','SLK',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1760,1,'SLS AMG','SLS AMG',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1761,1,'V-class','V-class',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1762,1,'X-class','X-class',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1763,1,'Vario','ואריו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1764,1,'Viano','ויאנו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1765,1,'Vito','ויטו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1766,1,'Metris','מטריס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1767,1,'Sitan','סיטאן',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1768,1,'Sprinter','ספרינטר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1769,89,'EL6','EL6',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1770,89,'EL7','EL7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1771,89,'EL8','EL8',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1772,89,'ES8','ES8',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1773,89,'ET5','ET5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1774,89,'ET7','ET7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1775,90,'370Z','370Z',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1776,90,'GT-R','GT-R',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1777,90,'NV200','NV200',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1778,90,'Altima','אלטימה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1779,90,'Almera','אלמרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1780,90,'X-Trail','אקס טרייל',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1781,90,'Extra','אקסטרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1782,90,'Ariya','אריה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1783,90,'Armada','ארמדה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1784,90,'Juke','ג\'וק',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1785,90,'Winner','ווינר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1786,90,'ZD400','זד400',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1787,90,'Tida','טידה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1788,90,'Terrano','טראנו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1789,90,'Largo','לארגו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1790,90,'Leaf','ליף',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1791,90,'Murano','מוראנו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1792,90,'Micra','מיקרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1793,90,'Maxima','מקסימה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1794,90,'Navara','נבארה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1795,90,'Nott','נוט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1796,90,'Chin','סנטרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1797,90,'Serena','סרנה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1798,90,'Pathfinder','פאת\'פיינדר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1799,90,'Pulsar','פולסר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1800,90,'Patrol','פטרול',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1801,90,'Primera','פרימרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1802,90,'Cabstar','קבסטאר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1803,90,'Qashqai','קשקאי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1804,91,'City Spirit','סיטי ספיריט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1805,92,'9-3','9-3',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1806,92,'9-5','9-5',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1807,92,'900','900',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1808,93,'Action','אקטיון',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1809,93,'Tivoli','טיבולי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1810,93,'Musso','מוסו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1811,93,'Chairman','צ\'רמן',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1812,93,'Coronado','קורנדו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1813,93,'Chiron','קיירון',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1814,93,'Rodeos','רודיוס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1815,93,'Rexton','רקסטון',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1816,94,'M2','M2',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1817,95,'B4 / Legacy','B4/לגאסי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1818,95,'BRZ','BRZ',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1819,95,'WRX','WRX',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1820,95,'XV','XV',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1821,95,'Outback','אאוטבק',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1822,95,'Avoltis/Assent','אבולטיס/אסנט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1823,95,'Impreza','אימפרזה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1824,95,'van (brat)','טנדר (בראט)',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1825,95,'Tribeca','טריבקה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1826,95,'Leona','לאונה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1827,95,'Levorg','לבורג',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1828,95,'Legacy','לגאסי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1829,95,'Soltra','סולטרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1830,95,'Forester','פורסטר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1831,95,'Crosstrack','קרוסטרק',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1832,96,'S-Cross','S-Cross',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1833,96,'SX4','SX4',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1834,96,'XL7','XL7',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1835,96,'Ignis','איגניס',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1836,96,'Alto','אלטו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1837,96,'Baleno','בלנו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1838,96,'Jimny','ג\'ימני',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1839,96,'Grand Vitra','גרנד ויטרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1840,96,'Wagon R+','וואגון R+',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1841,96,'Vitara','ויטרה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1842,96,'Liana','ליאנה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1843,96,'Swift','סוויפט',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1844,96,'Celery','סלריו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1845,96,'Samurai','סמוראי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1846,96,'Splash','ספלאש',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1847,96,'Curry','קארי',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1848,96,'Crossover','קרוסאובר',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1849,97,'Mii','Mii',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1850,97,'Ateca','אטקה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1851,97,'Ibiza','איביזה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1852,97,'Inca','אינקה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1853,97,'Alhambra','אלהמברה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1854,97,'Althea','אלתיאה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1855,97,'Arona','ארונה',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1856,97,'Toledo','טולדו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1857,97,'Traco','טראקו',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1858,97,'Leon','לאון',NULL,'2026-12-01 09:33:13','2026-12-01 09:33:13'),
(1859,97,'Córdoba','קורדובה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1860,98,'C-Elysee','C אליזה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1861,98,'C-Crosser','C קרוסר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1862,98,'C-Zero','C-זירו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1863,98,'C1','C1',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1864,98,'C15','C15',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1865,98,'C2','C2',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1866,98,'C3','C3',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1867,98,'C3 Aircross','C3 איירקרוס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1868,98,'C3 Picasso','C3 פיקאסו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1869,98,'C4','C4',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1870,98,'C4 SpaceTourer','C4 ספייסטורר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1871,98,'C4 Picasso','C4 פיקאסו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1872,98,'C4x','C4x',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1873,98,'C5','C5',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1874,98,'C5 Aircross','C5 איירקרוס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1875,98,'C6','C6',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1876,98,'C8','C8',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1877,98,'DS3','DS3',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1878,98,'DS4','DS4',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1879,98,'DS5','DS5',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1880,98,'XM','XM',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1881,98,'ZX','ZX',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1882,98,'e-C4','e-C4',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1883,98,'e-C4 X','e-C4 X',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1884,98,'Berlingo','ברלינגו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1885,98,'Jumpy','ג\'אמפי',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1886,98,'Jumper','ג׳אמפר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1887,98,'Sexo','סקסו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1888,98,'Xantha','קסנטיה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1889,98,'Kasara','קסרה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1890,99,'#1','#1',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1891,99,'#3','#3',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1892,99,'#5','#5',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1893,99,'EQ Fortwo','EQ פורטו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1894,99,'Fortwo','פורטו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1895,99,'Forfour','פורפור',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1896,100,'Logistar 100','לוגיסטאר 100',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1897,100,'Logistar 200','לוגיסטאר 200',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1898,100,'Metro','מטרו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1899,101,'Octavia','אוקטביה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1900,101,'Enyaq iV','אניאק iV',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1901,101,'Yeti','ייטי',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1902,101,'Superb','סופרב',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1903,101,'Citigo','סיטיגו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1904,101,'Scala','סקאלה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1905,101,'Fabia','פאביה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1906,101,'Felicia','פליסיה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1907,101,'Kamiq','קאמיק',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:56'),
(1908,101,'Karoq','קארוק',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1909,101,'Kodiaq','קודיאק',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1910,101,'Rapid','ראפיד',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1911,101,'Roomster','רומסטר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1912,102,'ET5','ET5',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1913,103,'5','5',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1914,103,'EV-3','EV-3',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1915,104,'V7E','V7E',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1916,104,'Super One','סופר וואן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1917,105,'eTunland','eTunland',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1918,105,'Tuano Island','אי טואנו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1919,105,'Vio','ויו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1920,105,'Toneland G7','טונלנד G7',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1921,105,'Cavan Lepho Plus','קאוון לפו פלוס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1922,106,'2','2',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1923,107,'ID.3','ID.3',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1924,107,'ID.4','ID.4',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1925,107,'ID.5','ID.5',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1926,107,'ID.6','ID.6',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1927,107,'ID.7','ID.7',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1928,107,'ID.Buzz','ID.Buzz',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1929,107,'LT','LT',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1930,107,'LT 35','LT 35',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1931,107,'T-Cross','T-קרוס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1932,107,'T-Roc','T-רוק',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1933,107,'Atlas','אטלס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1934,107,'Ios','איוס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1935,107,'Amarok','אמארוק',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1936,107,'Ep','אפ',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1937,107,'Artown','ארטאון',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1938,107,'Ignorant','בורה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1939,107,'Jetta','ג\'טה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1940,107,'Golf','גולף',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1941,107,'Vento','ונטו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1942,107,'Beetle','חיפושית',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1943,107,'Taigo','טאיגו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1944,107,'Tarot','טארו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1945,107,'Touareg','טוארג',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1946,107,'Turan','טוראן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1947,107,'Tiguan','טיגואן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1948,107,'Tiguan Allspace','טיגואן אולספייס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1949,107,'Tyrone','טיירון',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1950,107,'Transporter','טרנספורטר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1951,107,'Multivan','מולטיוואן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1952,107,'Passat','פאסאט',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1953,107,'Passat CC','פאסאט CC',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1954,107,'Polo','פולו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1955,107,'Peyton','פייטון',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1956,107,'Caddy','קאדי',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1957,107,'California','קליפורניה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1958,107,'Caravelle','קראוול',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1959,107,'Crafter','קראפטר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1960,107,'Scirocco','שירוקו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1961,108,'Grand Prix','גרנד פרי',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1962,108,'Solstice','סולסטיס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1963,109,'F-150','F-150',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1964,109,'F-250','F-250',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1965,109,'F-350','F-350',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1966,109,'S-Max','S-מקס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1967,109,'Edge','אדג\'',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1968,109,'Escort','אסקורט',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1969,109,'Escape','אסקייפ',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1970,109,'Econoline','אקונוליין',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1971,109,'Expedition','אקספדישן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1972,109,'Explorer','אקספלורר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1973,109,'Bronco','ברונקו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1974,109,'Bronco Sport','ברונקו ספורט',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1975,109,'Galaxy','גלאקסי',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1976,109,'Taurus','טאורוס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1977,109,'Tornao Custom','טורנאו קאסטום',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1978,109,'Tourneo Connect','טורנאו קונקט',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1979,109,'Tracer','טרייסר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1980,109,'Transit','טרנזיט',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1981,109,'Transit Custom','טרנזיט קוסטום',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1982,109,'Maverick','מאבריק',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1983,109,'Mondeo','מונדאו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1984,109,'Mustang','מוסטנג',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1985,109,'Mustang Mach-E','מוסטנג Mach-E',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1986,109,'Puma','פומה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1987,109,'Focus','פוקוס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1988,109,'Fiesta','פיאסטה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1989,109,'Fusion','פיוז\'ן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1990,109,'Kuga','קוגה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1991,109,'Ranger','ריינג\'ר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1992,4,'718','718',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1993,4,'911 Carrera','911 קאררה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1994,4,'Boxster','בוקסטר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1995,4,'Taycan','טייקן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1996,4,'from Cannes','מקאן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1997,4,'Panamera','פאנאמרה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1998,4,'Cayman','קאיימן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(1999,4,'Cayenne','קאיין',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2000,110,'S7','S7',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2001,110,'Friday','פריידי',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2002,111,'Porter','פורטר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2003,112,'500','500',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2004,112,'500E','500E',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2005,112,'500L','500L',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2006,112,'500X','500X',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2007,112,'Matrix','Matrix',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2008,112,'V60SP','V60SP',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2009,112,'Oliza','אוליזה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2010,112,'Uno','אונו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2011,112,'Albea','אלבאה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2012,112,'Brava','בראבה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2013,112,'Bravo','בראבו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2014,112,'Grand Panda','גראנד פנדה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2015,112,'Dublo','דובלו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2016,112,'Ducato','דוקאטו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2017,112,'Tipo','טיפו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2018,112,'Croma','כרומה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2019,112,'Lido','לידו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2020,112,'Linea','לינאה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2021,112,'Multipla','מולטיפלה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2022,112,'Marea','מריאה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2023,112,'Sadichi','סדיצ\'י',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2024,112,'Scudo','סקודו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2025,112,'Fullback','פולבק',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2026,112,'Punto','פונטו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2027,112,'Fiorino','פיורינו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2028,112,'Palio','פליו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2029,112,'Panda','פנדה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2030,112,'Kubo','קובו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2031,113,'106','106',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2032,113,'107','107',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2033,113,'108','108',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2034,113,'2008','2008',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2035,113,'205','205',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2036,113,'206','206',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2037,113,'207','207',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2038,113,'208','208',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2039,113,'3008','3008',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2040,113,'301','301',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2041,113,'306','306',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2042,113,'307','307',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2043,113,'308','308',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2044,113,'405','405',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2045,113,'406','406',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2046,113,'407','407',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2047,113,'408','408',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2048,113,'5008','5008',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2049,113,'508','508',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2050,113,'605','605',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2051,113,'607','607',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2052,113,'RCZ','RCZ',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2053,113,'iOn','iOn',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2054,113,'Expert','אקספרט',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2055,113,'Boxer','בוקסר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2056,113,'Beeper','ביפר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2057,113,'Traveler','טראוולר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2058,113,'Partner','פרטנר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2059,113,'Rifter','ריפטר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2060,9,'296 GTB','296 GTB',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2061,9,'458','458',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2062,9,'488','488',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2063,9,'575M Maranello','575M מרנלו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2064,9,'812 GTS','812 GTS',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2065,9,'812 Superfast','812 סופרפאסט',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2066,9,'F12','F12',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2067,9,'F8 Tributo','F8 טריבוטו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2068,9,'F8 Spider','F8 ספיידר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2069,9,'GTC4Lusso','GTC4Lusso',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2070,9,'GTS 296','GTS 296',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2071,9,'SF90','SF90',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2072,9,'Purosangue','פורוסאנגווה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2073,9,'Portofino','פורטופינו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2074,9,'California','קליפורניה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2075,114,'FX','FX',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2076,114,'Pack 8','אריזו 8',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2077,114,'Tiago 4 Pro','טיאגו 4 פרו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2078,114,'Tigo 7 Pro','טיגו 7 פרו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2079,114,'Tigo 8 Pro','טיגו 8 פרו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2080,114,'Tigo 9','טיגו 9',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2081,115,'ATS','ATS',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2082,115,'CT5','CT5',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2083,115,'CT6','CT6',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2084,115,'CTS','CTS',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2085,115,'DTS','DTS',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2086,115,'SRX','SRX',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2087,115,'STS','STS',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2088,115,'XT4','XT4',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2089,115,'XT5','XT5',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2090,115,'XT6','XT6',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2091,115,'XTS','XTS',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2092,115,'Optician','אופטיק',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2093,115,'Escalade','אסקלייד',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2094,115,'Lyric','לייריק',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2095,115,'Seville','סוויל',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2096,115,'Fleetwood','פליטווד',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2097,116,'GS-6','GS-6',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2098,117,'Ateca','אטקה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2099,117,'Bourne','בורן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2100,117,'Tuscan','טווסקאן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2101,117,'Tremmer','טראמר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2102,117,'Leon','לאון',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2103,117,'Formentor','פורמנטור',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2104,118,'EV3','EV3',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2105,118,'EV6','EV6',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2106,118,'EV9','EV9',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2107,118,'K2500','K2500',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2108,118,'K5','K5',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2109,118,'K9','K9',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2110,118,'XCeed','XCeed',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2111,118,'Optima','אופטימה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2112,118,'Ophirus','אופירוס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2113,118,'Joyce','ג\'ויס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2114,118,'Telluride','טלורייד',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2115,118,'Magentis','מג\'נטיס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2116,118,'Mentor/Spy','מנטור/ספיה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2117,118,'Niro','נירו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2118,118,'Niro Plus','נירו פלוס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2119,118,'Soul','סול',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2120,118,'Sorento','סורנטו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2121,118,'Stonic','סטוניק',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2122,118,'Stinger','סטינגר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2123,118,'Ceed','סיד',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2124,118,'Seltos','סלטוס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2125,118,'Sportage','ספורטז\'',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2126,118,'Sepia','ספיה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2127,118,'Cerato','סראטו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2128,118,'Forte','פורטה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2129,118,'Picanto','פיקנטו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2130,118,'Fregio','פרג\'יו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2131,118,'Pride','פרייד',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2132,118,'Karens','קארנס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2133,118,'Cadenza','קדנזה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2134,118,'Clarus','קלארוס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2135,118,'Carnival','קרניבל',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2136,118,'Rio','ריו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2137,118,'Shuma','שומה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2138,119,'Torres','טורס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2139,119,'Tivoli','טיבולי',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2140,119,'Musso','מוסו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2141,119,'Rexton','רקסטון',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2142,120,'300','300',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2143,120,'300M','300M',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2144,120,'PT Cruiser','PT קרוזר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2145,120,'Grand Voyager','גראנד וויאג\'ר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2146,120,'Voyager','וויאג\'ר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2147,120,'Town and Country','טאון אנד קאנטרי',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2148,120,'Neon','נאון',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2149,120,'Sebring','סברינג',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2150,120,'Stratos','סטרטוס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2151,120,'Saratoga','סרטוגה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2152,120,'Pacifica','פסיפיקה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2153,120,'Crossfire','קרוספייר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2154,121,'1500','1500',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2155,121,'2500','2500',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2156,121,'3500','3500',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2157,122,'200','200',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2158,122,'25','25',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2159,122,'400','400',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2160,122,'45','45',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2161,122,'600','600',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2162,122,'75','75',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2163,8,'Spectre','ספקטר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2164,8,'Cullinan','קאלינן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2165,125,'19','19',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2166,125,'5','5',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2167,125,'Australian','אוסטרל',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2168,125,'Express','אקספרס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2169,125,'Arkana','ארקנה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2170,125,'Wal-Satis','וול-סאטיס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2171,125,'Zoe','זואי',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2172,125,'Twingo','טווינגו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2173,125,'Talia/Symbol','טליה/סימבול',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2174,125,'Trafic','טראפיק',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2175,125,'Laguna','לגונה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2176,125,'Logan','לוגאן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2177,125,'Latitude','לטיטוד',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2178,125,'Master','מאסטר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2179,125,'Megane','מגאן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2180,125,'Megan E-Tech','מגאן E-Tech',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2181,125,'Sandero','סנדרו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2182,125,'Snick','סניק',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2183,125,'Fluence','פלואנס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2184,125,'Kadagar','קדגא\'ר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2185,125,'Koleos','קוליאוס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2186,125,'Clio','קליאו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2187,125,'Kangoo','קנגו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2188,125,'Capture','קפצ\'ור',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2189,126,'Aveo','אבאו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2190,126,'Optra','אופטרה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2191,126,'Orlando','אורלנדו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2192,126,'Impala','אימפלה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2193,126,'Elro','אלרו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2194,126,'Astro','אסטרו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2195,126,'Epica','אפיקה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2196,126,'Uplander','אפלנדר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2197,126,'Equinox','אקווינוקס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2198,126,'EUV striking','בולט EUV',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2199,126,'Bolt EV','בולט EV',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2200,126,'Blazer','בלייזר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2201,126,'Blazer EV','בלייזר EV',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2202,126,'Brightdrop','ברייטדרופ',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2203,126,'Volt','וולט',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2204,126,'Vivant/Razo','ויואנט/רזו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2205,126,'Tahoe','טאהו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2206,126,'Travers','טראוורס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2207,126,'Trax','טראקס',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2208,126,'Trail Blazer','טרייל בלייזר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2209,126,'Lumina minivan','לומינה מיניוואן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2210,126,'Malibu','מאליבו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2211,126,'Suburban','סוברבן',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2212,126,'Savannah','סוואנה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2213,126,'Sonic','סוניק',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2214,126,'Silverado','סילברדו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2215,126,'Silverado EV','סילברדו EV',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2216,126,'Spark','ספארק',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2217,126,'Camaro','קאמארו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2218,126,'Cavalier','קוואליר',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2219,126,'Colorado','קולורדו',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2220,126,'Corvette','קורבט',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2221,126,'Corsica','קורסיקה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2222,126,'Captiva','קפטיבה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2223,126,'Cruze','קרוז',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14'),
(2224,127,'Sufa','סופה',NULL,'2026-12-01 09:33:14','2026-12-01 09:33:14');
/*!40000 ALTER TABLE `car_models` ENABLE KEYS */;

--
-- Table structure for table `cars`
--

DROP TABLE IF EXISTS `cars`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cars` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` bigint(20) unsigned NOT NULL,
  `car_model_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `stock_no` varchar(30) NOT NULL,
  `title` varchar(160) NOT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `cost_price` decimal(12,2) DEFAULT NULL,
  `mileage` int(10) unsigned NOT NULL DEFAULT 0,
  `previous_owners` tinyint(3) unsigned DEFAULT NULL,
  `transmission` enum('automatic','manual') NOT NULL DEFAULT 'automatic',
  `fuel_type` enum('petrol','diesel','hybrid','electric') NOT NULL DEFAULT 'petrol',
  `body_type` enum('sedan','suv','coupe','convertible','hatchback','pickup') NOT NULL DEFAULT 'sedan',
  `color` varchar(40) NOT NULL DEFAULT 'Black',
  `engine` varchar(60) DEFAULT NULL,
  `horsepower` smallint(5) unsigned DEFAULT NULL,
  `torque` smallint(5) unsigned DEFAULT NULL,
  `drivetrain` varchar(30) DEFAULT NULL,
  `seats` tinyint(3) unsigned NOT NULL DEFAULT 5,
  `condition` enum('new','used') NOT NULL DEFAULT 'used',
  `status` enum('available','reserved','sold') NOT NULL DEFAULT 'available',
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cars_stock_no_unique` (`stock_no`),
  KEY `cars_car_model_id_foreign` (`car_model_id`),
  KEY `cars_created_by_foreign` (`created_by`),
  KEY `cars_status_price_index` (`status`,`price`),
  KEY `cars_brand_id_status_index` (`brand_id`,`status`),
  KEY `cars_year_index` (`year`),
  CONSTRAINT `cars_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`),
  CONSTRAINT `cars_car_model_id_foreign` FOREIGN KEY (`car_model_id`) REFERENCES `car_models` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cars_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cars`
--

/*!40000 ALTER TABLE `cars` DISABLE KEYS */;
INSERT INTO `cars` VALUES
(1,1,1,NULL,'NLM-0001','Mercedes-Benz S 580 4MATIC',2023,950000.00,870000.00,12500,2,'automatic','petrol','sedan','Obsidian Black','4.0L V8 Biturbo + EQ Boost',496,700,'4x4',5,'used','available',1,'2026-11-30 11:33:05','2026-12-06 14:49:50',NULL),
(2,2,2,NULL,'NLM-0002','BMW 740i M Sport',2024,780000.00,710000.00,3200,0,'automatic','petrol','sedan','Tanzanite Blue','3.0L I6 Turbo + 48V',375,520,'4x2',5,'new','available',1,'2026-11-30 11:33:05','2026-12-02 15:04:04',NULL),
(3,3,3,NULL,'NLM-0003','Audi A8 L 55 TFSI',2022,690000.00,620000.00,41000,1,'automatic','petrol','sedan','Daytona Gray','3.0L V6 TFSI + 48V',340,500,'4x4',5,'used','sold',0,'2026-11-30 11:33:05','2026-12-05 12:19:57',NULL),
(4,4,4,NULL,'NLM-0004','Porsche 911 Carrera S',2023,1150000.00,1050000.00,8600,2,'automatic','petrol','coupe','Guards Red','3.0L Flat-6 Twin-Turbo',443,530,'4x2',4,'used','available',1,'2026-11-30 11:33:05','2026-11-30 14:52:46',NULL),
(5,5,5,NULL,'NLM-0005','Range Rover Autobiography',2023,1250000.00,1140000.00,15800,3,'automatic','petrol','suv','British Racing Green','4.4L V8 Twin-Turbo',523,750,'4x4',5,'used','available',1,'2026-11-30 11:33:05','2026-11-30 14:52:46',NULL),
(6,6,6,NULL,'NLM-0006','Lexus LX 600 F-Sport',2024,980000.00,900000.00,5200,0,'automatic','petrol','suv','Black','3.5L V6 Twin-Turbo',409,650,'4x4',7,'new','available',0,'2026-11-30 11:33:05','2026-11-30 14:52:46',NULL),
(7,7,7,NULL,'NLM-0007','Bentley Continental GT V8',2022,1900000.00,1720000.00,9400,2,'automatic','petrol','coupe','Verdant Green','4.0L V8 Twin-Turbo',542,770,'4x4',4,'used','sold',1,'2026-11-30 11:33:05','2026-12-04 15:10:18',NULL),
(8,8,8,NULL,'NLM-0008','Rolls-Royce Ghost Black Badge',2023,3200000.00,2950000.00,3800,3,'automatic','petrol','sedan','Arctic White','6.75L V12 Twin-Turbo',591,900,'4x4',5,'used','available',1,'2026-11-30 11:33:05','2026-11-30 14:52:46',NULL),
(9,9,9,NULL,'NLM-0009','Ferrari Roma',2022,2300000.00,2100000.00,6200,1,'automatic','petrol','coupe','Rosso Corsa','3.9L V8 Twin-Turbo',612,760,'4x2',4,'used','available',1,'2026-11-30 11:33:05','2026-11-30 14:52:46',NULL),
(10,10,10,NULL,'NLM-0010','Lamborghini Urus S',2023,2050000.00,1880000.00,11500,1,'automatic','petrol','suv','Giallo Auge','4.0L V8 Twin-Turbo',657,850,'4x4',5,'used','reserved',0,'2026-11-30 11:33:05','2026-11-30 18:35:38',NULL),
(11,11,11,NULL,'NLM-0011','Tesla Model S Plaid',2023,620000.00,555000.00,21000,2,'automatic','electric','sedan','Midnight Silver','Tri-Motor Electric',1020,1420,'4x4',5,'used','available',0,'2026-11-30 11:33:05','2026-11-30 14:52:46',NULL),
(12,12,12,NULL,'NLM-0012','GMC Yukon Denali Ultimate',2024,750000.00,675000.00,8900,0,'automatic','petrol','suv','Onyx Black','6.2L V8',420,624,'4x4',8,'new','available',0,'2026-11-30 11:33:05','2026-12-04 15:09:39',NULL),
(14,9,2065,1,'NLM-0013','Ferrari 812 Compitizione',2024,8000000.00,NULL,53,1,'automatic','petrol','coupe','Gray','6.5 V8 N.A',830,692,'4x2',2,'used','available',1,'2026-11-30 16:33:47','2026-12-01 09:44:23',NULL),
(15,69,1540,1,'NLM-0015','Toyota Corolla',2020,80000.00,67000.00,110000,2,'automatic','hybrid','sedan','white','1.8',122,142,'4x2',5,'used','available',0,'2026-12-03 10:09:45','2026-12-03 10:09:45',NULL);
/*!40000 ALTER TABLE `cars` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_cars_price_audit
AFTER UPDATE ON cars
FOR EACH ROW
BEGIN
    IF OLD.price <> NEW.price OR OLD.status <> NEW.status THEN
        INSERT INTO audit_logs (user_id, user_name, action, table_name, record_id, description, old_values, new_values, ip_address, user_agent, created_at)
        VALUES (@audit_user_id, @audit_user_name, 'UPDATE', 'cars', NEW.id,
                CONCAT('Car updated: ', NEW.stock_no),
                JSON_OBJECT('price', OLD.price, 'status', OLD.status),
                JSON_OBJECT('price', NEW.price, 'status', NEW.status),
                @audit_ip, @audit_user_agent, NOW());
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(160) DEFAULT NULL,
  `phone` varchar(30) NOT NULL,
  `national_id` varchar(9) DEFAULT NULL,
  `city` varchar(80) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customers_national_id_unique` (`national_id`),
  KEY `customers_phone_index` (`phone`),
  KEY `customers_full_name_index` (`full_name`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES
(7,'Yossi Cohen','yossi.cohen@example.com','0521110011','034567891','Tel Aviv',NULL,NULL,'2026-11-30 14:53:25','2026-11-30 14:53:25'),
(8,'Noa Levi','noa.levi@example.com','0532220022','034567909','Herzliya',NULL,NULL,'2026-11-30 14:53:25','2026-12-05 11:26:48'),
(9,'Omar Haddad','omar.haddad@example.com','0543330033','034567917','Haifa',NULL,NULL,'2026-11-30 14:53:25','2026-12-05 11:26:48'),
(10,'Maya Ben-David','maya.bd@example.com','0554440044','034567925','Ramat Gan',NULL,NULL,'2026-11-30 14:53:25','2026-12-05 11:26:48'),
(11,'Elias Mizrahi','elias.m@example.com','0565550055','034567933','Jerusalem',NULL,NULL,'2026-11-30 14:53:25','2026-12-05 11:26:48'),
(12,'Tamar Azoulay','tamar.az@example.com','0576660066','034567941','Netanya',NULL,NULL,'2026-11-30 14:53:25','2026-12-05 11:26:48'),
(14,'mhmd','sdfesfesdf@nahya.com','0520000002','045245685','haifa','haifa',NULL,'2026-12-04 15:08:49','2026-12-04 15:08:49'),
(17,'سيبث','f862d04bbf@emailinbo.live','0520000002','826644742','حيفا','حيفا',NULL,'2026-12-06 16:57:31','2026-12-06 16:57:31');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;

--
-- Table structure for table `inquiries`
--

DROP TABLE IF EXISTS `inquiries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `inquiries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `car_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(160) DEFAULT NULL,
  `phone` varchar(30) NOT NULL,
  `message` text NOT NULL,
  `status` enum('new','read','replied') NOT NULL DEFAULT 'new',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inquiries_car_id_foreign` (`car_id`),
  KEY `inquiries_status_index` (`status`),
  CONSTRAINT `inquiries_car_id_foreign` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inquiries`
--

/*!40000 ALTER TABLE `inquiries` DISABLE KEYS */;
INSERT INTO `inquiries` VALUES
(4,1,'Eitan Peretz','eitan.peretz@example.com','0527778899','Is the final price negotiable? I am ready to visit the showroom this week.','read','2026-11-30 14:53:25','2026-12-06 15:21:32'),
(5,3,'Lior Shalev','lior.shalev@example.com','0538889900','Do you offer a warranty on this vehicle?','read','2026-11-30 14:53:25','2026-11-30 14:53:25'),
(6,14,'Mhmd Nahya',NULL,'0509167477','can i have more negoeaetin for this viechle','replied','2026-11-30 17:01:28','2026-11-30 17:01:46'),
(7,5,'محمد محاميد',NULL,'0509874123','السلام عليكم بدي استفسر عن طرق الدفع','replied','2026-12-06 15:12:17','2026-12-06 15:13:04');
/*!40000 ALTER TABLE `inquiries` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_inquiries_after_insert
AFTER INSERT ON inquiries
FOR EACH ROW
BEGIN
    INSERT INTO audit_logs (user_id, user_name, action, table_name, record_id, description, new_values, ip_address, user_agent, created_at)
    VALUES (@audit_user_id, @audit_user_name, 'INQUIRY', 'inquiries', NEW.id,
            CONCAT('Inquiry from ', NEW.name),
            JSON_OBJECT('name', NEW.name, 'phone', NEW.phone, 'car_id', NEW.car_id),
            @audit_ip, @audit_user_agent, NOW());
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES
(1,'0001_01_01_000000_create_users_table',1),
(2,'0001_01_01_000001_create_cache_table',1),
(3,'0001_01_01_000002_create_jobs_table',1),
(4,'2025_01_01_000100_add_role_to_users_table',2),
(5,'2025_01_01_000200_create_brands_table',2),
(6,'2025_01_01_000300_create_car_models_table',2),
(7,'2025_01_01_000400_create_cars_table',2),
(8,'2025_01_01_000500_create_car_images_table',2),
(9,'2025_01_01_000600_create_customers_table',2),
(10,'2025_01_01_000700_create_sales_table',2),
(11,'2025_01_01_000800_create_payments_table',2),
(12,'2025_01_01_000900_create_test_drives_table',2),
(13,'2025_01_01_001000_create_inquiries_table',2),
(14,'2025_01_01_001100_create_audit_logs_table',2),
(15,'2025_01_01_001200_create_settings_table',2),
(16,'2025_01_01_001300_create_advanced_sql_objects',2),
(17,'2026_11_30_133305_create_personal_access_tokens_table',3),
(18,'2025_01_01_001400_add_specifications_to_cars_table',4),
(19,'2025_01_01_001500_add_localized_descriptions_to_cars_table',5),
(20,'2025_01_01_000350_add_name_he_to_brands_and_car_models',6),
(21,'2025_01_01_000360_make_body_type_nullable_on_car_models',6),
(22,'2025_01_01_001600_add_previous_owners_to_cars_table',7),
(23,'2025_01_01_001700_add_last_login_at_to_users_table',8),
(24,'2026_12_05_000100_remove_car_descriptions',9),
(25,'2026_12_05_000200_normalize_customers_and_phones',9),
(26,'2026_12_05_000300_extend_payment_methods',9),
(27,'2026_12_05_000400_update_sp_create_sale_for_split_payments',9),
(28,'2026_12_05_000500_extend_audit_logs_for_activity_page',9),
(29,'2026_12_05_000600_drop_test_drives',9),
(30,'2026_12_06_000100_drop_acceleration_and_top_speed_from_cars',10),
(31,'2026_12_06_000200_simplify_car_drivetrain_values',11),
(32,'2026_12_06_000300_add_user_name_to_audit_logs',12),
(33,'2026_12_06_000400_add_username_to_users_table',13);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `method` enum('cash','bank_transfer','card','installment','financing','check') NOT NULL DEFAULT 'cash',
  `reference` varchar(80) DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payments_sale_id_foreign` (`sale_id`),
  CONSTRAINT `payments_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES
(6,6,760000.00,'bank_transfer','INV-20261130-00001','2026-11-30 14:53:25','2026-11-30 14:53:25','2026-11-30 14:53:25'),
(7,7,1850000.00,'cash','INV-20261130-00007','2026-11-30 14:53:25','2026-11-30 14:53:25','2026-11-30 14:53:25'),
(8,8,2010000.00,'card','INV-20261130-00008','2026-11-30 14:53:25','2026-11-30 14:53:25','2026-11-30 14:53:25'),
(9,9,735000.00,'installment','INV-20261130-00009','2026-11-30 14:53:25','2026-11-30 14:53:25','2026-11-30 14:53:25'),
(10,10,1900000.00,'bank_transfer','INV-20261204-00010','2026-12-04 15:10:18','2026-12-04 15:10:18','2026-12-04 15:10:18'),
(11,11,350000.00,'bank_transfer',NULL,'2026-12-05 12:19:57','2026-12-05 12:19:57','2026-12-05 12:19:57'),
(12,11,340000.00,'financing',NULL,'2026-12-05 12:19:57','2026-12-05 12:19:57','2026-12-05 12:19:57');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
INSERT INTO `personal_access_tokens` VALUES
(1,'App\\Models\\User',1,'admin-panel','c57574ee7c85dc0ac18f6f27384291946dbc6718c80f26f3908340acea44a7cf','[\"*\"]','2026-11-30 11:33:50',NULL,'2026-11-30 11:33:49','2026-11-30 11:33:50'),
(2,'App\\Models\\User',1,'admin-panel','055f6c93c0de35cc84e999281e0a39ce220a8ee41bb7b83ae2368ea79761a4c6','[\"*\"]',NULL,NULL,'2026-12-07 17:01:17','2026-12-07 17:01:17');
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;

--
-- Table structure for table `sales`
--

DROP TABLE IF EXISTS `sales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_no` varchar(40) NOT NULL,
  `car_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `sale_price` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL,
  `payment_method` enum('cash','bank_transfer','installment','financing','check','card','mixed') NOT NULL DEFAULT 'cash',
  `payment_status` enum('paid','partial','pending') NOT NULL DEFAULT 'paid',
  `sale_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sales_invoice_no_unique` (`invoice_no`),
  KEY `sales_car_id_foreign` (`car_id`),
  KEY `sales_customer_id_foreign` (`customer_id`),
  KEY `sales_user_id_foreign` (`user_id`),
  KEY `sales_sale_date_index` (`sale_date`),
  KEY `sales_payment_status_index` (`payment_status`),
  CONSTRAINT `sales_car_id_foreign` FOREIGN KEY (`car_id`) REFERENCES `cars` (`id`),
  CONSTRAINT `sales_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `sales_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales`
--

/*!40000 ALTER TABLE `sales` DISABLE KEYS */;
INSERT INTO `sales` VALUES
(6,'INV-20261130-00001',2,7,1,775000.00,15000.00,760000.00,'bank_transfer','paid','2026-08-14','Seeded showroom sale','2026-11-30 14:53:25','2026-11-30 14:53:25'),
(7,'INV-20261130-00007',7,8,1,1895000.00,45000.00,1850000.00,'cash','paid','2026-09-03','Seeded showroom sale','2026-11-30 14:53:25','2026-11-30 14:53:25'),
(8,'INV-20261130-00008',10,9,1,2045000.00,35000.00,2010000.00,'financing','paid','2026-10-21','Seeded showroom sale','2026-11-30 14:53:25','2026-11-30 14:53:25'),
(9,'INV-20261130-00009',12,10,1,745000.00,10000.00,735000.00,'installment','paid','2026-11-12','Seeded showroom sale','2026-11-30 14:53:25','2026-11-30 14:53:25'),
(10,'INV-20261204-00010',7,14,4,1900000.00,0.00,1900000.00,'bank_transfer','paid','2026-12-04','העברת זהב','2026-12-04 15:10:18','2026-12-04 15:10:18'),
(11,'INV-20261205-00011',3,14,1,690000.00,0.00,690000.00,'mixed','paid','2026-12-05',NULL,'2026-12-05 12:19:57','2026-12-05 12:19:57');
/*!40000 ALTER TABLE `sales` ENABLE KEYS */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER trg_sales_after_insert
AFTER INSERT ON sales
FOR EACH ROW
BEGIN
    UPDATE cars SET status = 'sold', updated_at = NOW() WHERE id = NEW.car_id;

    INSERT INTO audit_logs (user_id, user_name, action, table_name, record_id, description, new_values, ip_address, user_agent, created_at)
    VALUES (@audit_user_id, @audit_user_name, 'SALE', 'sales', NEW.id,
            CONCAT('Sale ', NEW.invoice_no),
            JSON_OBJECT(
                'invoice_no', NEW.invoice_no,
                'car_id', NEW.car_id,
                'total_amount', NEW.total_amount,
                'payment_method', NEW.payment_method,
                'payment_status', NEW.payment_status
            ),
            @audit_ip, @audit_user_agent, NOW());
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES
('uvi5uj2jdsE98DH07FKIZchEKT4XzLWfyPFGD1aS',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36','YTo3OntzOjY6Il90b2tlbiI7czo0MDoiVGd3MEF5MEJrMmJ3WXlGTkpSdG9EMFM1dFdXZHI4SFdON0dvTG5pQSI7czozOiJ1cmwiO2E6MDp7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjQwOiJodHRwOi8vMTI3LjAuMC4xOjgxMDAvYWRtaW4vdXNlcnMvY3JlYXRlIjtzOjU6InJvdXRlIjtzOjE4OiJhZG1pbi51c2Vycy5jcmVhdGUiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjY6ImxvY2FsZSI7czoyOiJhciI7czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiN2Y1ZWU0OGNjYjY0MGIyMjVhZjlhN2YzMDg4OWIzM2JjM2MwMjdiOGQxYTIxOWY0YTFhNjBjOWY5ZTE4MzY5NCI7fQ==',1796662879);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `key` varchar(60) NOT NULL,
  `value` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES
('brand.dark','brand/l0hssXLRC10ns7gYJ6RagjMoZbQLY7cJBdBOUJ0d.png','2026-12-06 16:06:06','2026-12-06 16:06:06'),
('brand.light','brand/Ybu8TAmJB1mow2qTkxp9yHpJPHVovKTigZnRTukd.png','2026-12-06 16:06:46','2026-12-06 16:06:46'),
('showroom.address','Hamenofim St. 15','2026-12-04 11:51:35','2026-12-04 12:57:01'),
('showroom.city','herzliya','2026-12-04 12:57:01','2026-12-04 12:57:01'),
('showroom.email','sales@nahya.co.il','2026-12-04 11:51:35','2026-12-04 11:51:35'),
('showroom.phone','05-266-9899','2026-12-04 11:51:35','2026-12-04 19:04:02'),
('working_hours.0','{\"open\":\"10:00\",\"close\":\"19:00\"}','2026-12-02 12:34:17','2026-12-03 09:51:15'),
('working_hours.1','{\"open\":\"10:00\",\"close\":\"19:00\"}','2026-12-02 12:34:17','2026-12-03 09:51:15'),
('working_hours.2','{\"open\":\"10:00\",\"close\":\"19:00\"}','2026-12-02 12:34:17','2026-12-03 09:51:15'),
('working_hours.3','{\"open\":\"10:00\",\"close\":\"19:00\"}','2026-12-02 12:34:17','2026-12-03 09:51:15'),
('working_hours.4','{\"open\":\"10:00\",\"close\":\"17:00\"}','2026-12-02 12:34:17','2026-12-03 09:51:15'),
('working_hours.5','{\"open\":\"10:00\",\"close\":\"14:00\"}','2026-12-02 12:34:17','2026-12-03 09:51:15'),
('working_hours.6','null','2026-12-02 12:34:17','2026-12-02 12:34:17');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'admin',
  `phone` varchar(30) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_username_unique` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'Nahya Admin','admin@nahya.com','admin',NULL,'$2y$12$5OAKDSWL21209BbUYvLUx.vWKmefd5op9KzH6hd74ga6vpLgpNKzi','admin','0520000001',1,'2026-12-07 17:01:17',NULL,'2026-11-30 11:33:05','2026-12-07 17:01:17'),
(4,'Nahya Staff','staff@nahya.com','staff',NULL,'$2y$12$JJDk1eFIoLCrfwHWGRQhtuh6lSE9PQv57gd8GszzokBuwgTN9iGZO','staff','0520000002',1,'2026-12-06 14:21:28',NULL,'2026-12-04 12:42:46','2026-12-06 14:21:28');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;

--
-- Temporary table structure for view `v_available_cars`
--

DROP TABLE IF EXISTS `v_available_cars`;
/*!50001 DROP VIEW IF EXISTS `v_available_cars`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `v_available_cars` AS SELECT
 1 AS `id`,
  1 AS `stock_no`,
  1 AS `title`,
  1 AS `year`,
  1 AS `price`,
  1 AS `mileage`,
  1 AS `status`,
  1 AS `body_type`,
  1 AS `transmission`,
  1 AS `fuel_type`,
  1 AS `color`,
  1 AS `is_featured`,
  1 AS `brand`,
  1 AS `model`,
  1 AS `primary_image`,
  1 AS `car_age` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_customer_purchases`
--

DROP TABLE IF EXISTS `v_customer_purchases`;
/*!50001 DROP VIEW IF EXISTS `v_customer_purchases`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `v_customer_purchases` AS SELECT
 1 AS `id`,
  1 AS `full_name`,
  1 AS `phone`,
  1 AS `purchases`,
  1 AS `total_spent`,
  1 AS `last_purchase` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_inventory_value`
--

DROP TABLE IF EXISTS `v_inventory_value`;
/*!50001 DROP VIEW IF EXISTS `v_inventory_value`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `v_inventory_value` AS SELECT
 1 AS `brand_id`,
  1 AS `brand`,
  1 AS `total_cars`,
  1 AS `available_cars`,
  1 AS `reserved_cars`,
  1 AS `sold_cars`,
  1 AS `stock_value` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_monthly_sales`
--

DROP TABLE IF EXISTS `v_monthly_sales`;
/*!50001 DROP VIEW IF EXISTS `v_monthly_sales`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `v_monthly_sales` AS SELECT
 1 AS `period`,
  1 AS `yr`,
  1 AS `mn`,
  1 AS `cars_sold`,
  1 AS `revenue`,
  1 AS `avg_sale` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_sales_summary`
--

DROP TABLE IF EXISTS `v_sales_summary`;
/*!50001 DROP VIEW IF EXISTS `v_sales_summary`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `v_sales_summary` AS SELECT
 1 AS `id`,
  1 AS `invoice_no`,
  1 AS `sale_date`,
  1 AS `sale_price`,
  1 AS `discount`,
  1 AS `total_amount`,
  1 AS `payment_method`,
  1 AS `payment_status`,
  1 AS `car_title`,
  1 AS `stock_no`,
  1 AS `brand`,
  1 AS `customer_name`,
  1 AS `customer_phone`,
  1 AS `sold_by` */;
SET character_set_client = @saved_cs_client;

--
-- Dumping events for database 'nahya_luxury_motors'
--

--
-- Dumping routines for database 'nahya_luxury_motors'
--
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP FUNCTION IF EXISTS `fn_car_age` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_car_age`(p_year INT) RETURNS int(11)
    DETERMINISTIC
RETURN (YEAR(CURDATE()) - p_year) ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP FUNCTION IF EXISTS `fn_profit_margin` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_profit_margin`(p_price DECIMAL(12,2), p_cost DECIMAL(12,2)) RETURNS decimal(6,2)
    DETERMINISTIC
RETURN (IF(p_cost IS NULL OR p_cost = 0, 0, ROUND(((p_price - p_cost) / p_cost) * 100, 2))) ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_brand_stock` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_brand_stock`(IN p_brand_id BIGINT)
BEGIN
    SELECT
        b.name AS brand,
        COUNT(c.id) AS total_cars,
        COALESCE(SUM(c.status = 'available'), 0) AS available,
        COALESCE(SUM(c.status = 'sold'), 0) AS sold,
        COALESCE(SUM(CASE WHEN c.status <> 'sold' THEN c.price ELSE 0 END), 0) AS stock_value
    FROM brands b
    LEFT JOIN cars c ON c.brand_id = b.id AND c.deleted_at IS NULL
    WHERE b.id = p_brand_id
    GROUP BY b.id, b.name;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_create_sale` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_create_sale`(
    IN p_car_id BIGINT,
    IN p_customer_id BIGINT,
    IN p_user_id BIGINT,
    IN p_sale_price DECIMAL(12,2),
    IN p_discount DECIMAL(12,2),
    IN p_payments JSON,
    IN p_notes TEXT,
    OUT p_sale_id BIGINT
)
BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_total DECIMAL(12,2);
    DECLARE v_invoice VARCHAR(40);
    DECLARE v_payment_method VARCHAR(20);
    DECLARE v_paid DECIMAL(12,2) DEFAULT 0;
    DECLARE v_count INT DEFAULT 0;
    DECLARE v_payment_status VARCHAR(20);

    SELECT status INTO v_status FROM cars WHERE id = p_car_id AND deleted_at IS NULL FOR UPDATE;

    IF v_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Car not found';
    END IF;

    IF v_status <> 'available' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Car is not available for sale';
    END IF;

    SET v_total = p_sale_price - COALESCE(p_discount, 0);
    IF v_total < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Discount cannot exceed the sale price';
    END IF;

    IF p_payments IS NULL OR JSON_VALID(p_payments) = 0 THEN
        SET p_payments = '[]';
    END IF;

    SELECT COALESCE(SUM(jt.amount), 0), COUNT(*)
      INTO v_paid, v_count
      FROM JSON_TABLE(p_payments, '$[*]' COLUMNS (
            amount DECIMAL(12,2) PATH '$.amount'
      )) AS jt;

    IF v_paid > v_total THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payments exceed the sale total';
    END IF;

    IF v_count = 0 THEN
        SET v_payment_method = 'cash';
    ELSEIF v_count = 1 THEN
        SELECT jt.method INTO v_payment_method
          FROM JSON_TABLE(p_payments, '$[*]' COLUMNS (
                method VARCHAR(20) PATH '$.method'
          )) AS jt
          LIMIT 1;
    ELSE
        SET v_payment_method = 'mixed';
    END IF;

    SET v_payment_status = CASE
        WHEN v_paid >= v_total THEN 'paid'
        WHEN v_paid > 0 THEN 'partial'
        ELSE 'pending'
    END;

    SET v_invoice = CONCAT('INV-', DATE_FORMAT(NOW(), '%Y%m%d'), '-',
        LPAD((SELECT COALESCE(MAX(id), 0) + 1 FROM sales), 5, '0'));

    INSERT INTO sales (invoice_no, car_id, customer_id, user_id, sale_price, discount,
                       total_amount, payment_method, payment_status, sale_date, notes, created_at, updated_at)
    VALUES (v_invoice, p_car_id, p_customer_id, p_user_id, p_sale_price, COALESCE(p_discount, 0),
            v_total, v_payment_method, v_payment_status, CURDATE(), p_notes, NOW(), NOW());

    SET p_sale_id = LAST_INSERT_ID();

    INSERT INTO payments (sale_id, amount, method, reference, paid_at, created_at, updated_at)
    SELECT p_sale_id, jt.amount, COALESCE(jt.method, 'cash'), jt.reference, NOW(), NOW(), NOW()
      FROM JSON_TABLE(p_payments, '$[*]' COLUMNS (
            method VARCHAR(20) PATH '$.method',
            amount DECIMAL(12,2) PATH '$.amount',
            reference VARCHAR(80) PATH '$.reference'
      )) AS jt;

    UPDATE cars SET status = 'sold', updated_at = NOW() WHERE id = p_car_id;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_monthly_report` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_monthly_report`(IN p_year INT, IN p_month INT)
BEGIN
    SELECT
        COUNT(*) AS cars_sold,
        COALESCE(SUM(total_amount), 0) AS revenue,
        COALESCE(ROUND(AVG(total_amount), 2), 0) AS avg_sale,
        COALESCE(MAX(total_amount), 0) AS top_sale
    FROM sales
    WHERE YEAR(sale_date) = p_year AND MONTH(sale_date) = p_month;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Final view structure for view `v_available_cars`
--

/*!50001 DROP VIEW IF EXISTS `v_available_cars`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_available_cars` AS select `c`.`id` AS `id`,`c`.`stock_no` AS `stock_no`,`c`.`title` AS `title`,`c`.`year` AS `year`,`c`.`price` AS `price`,`c`.`mileage` AS `mileage`,`c`.`status` AS `status`,`c`.`body_type` AS `body_type`,`c`.`transmission` AS `transmission`,`c`.`fuel_type` AS `fuel_type`,`c`.`color` AS `color`,`c`.`is_featured` AS `is_featured`,`b`.`name` AS `brand`,`m`.`name` AS `model`,(select `ci`.`path` from `car_images` `ci` where `ci`.`car_id` = `c`.`id` order by `ci`.`is_primary` desc,`ci`.`sort_order`,`ci`.`id` limit 1) AS `primary_image`,`fn_car_age`(`c`.`year`) AS `car_age` from ((`cars` `c` join `brands` `b` on(`b`.`id` = `c`.`brand_id`)) left join `car_models` `m` on(`m`.`id` = `c`.`car_model_id`)) where `c`.`status` = 'available' and `c`.`deleted_at` is null */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_customer_purchases`
--

/*!50001 DROP VIEW IF EXISTS `v_customer_purchases`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_customer_purchases` AS select `cu`.`id` AS `id`,`cu`.`full_name` AS `full_name`,`cu`.`phone` AS `phone`,count(`s`.`id`) AS `purchases`,coalesce(sum(`s`.`total_amount`),0) AS `total_spent`,max(`s`.`sale_date`) AS `last_purchase` from (`customers` `cu` left join `sales` `s` on(`s`.`customer_id` = `cu`.`id`)) group by `cu`.`id`,`cu`.`full_name`,`cu`.`phone` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_inventory_value`
--

/*!50001 DROP VIEW IF EXISTS `v_inventory_value`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_inventory_value` AS select `b`.`id` AS `brand_id`,`b`.`name` AS `brand`,count(`c`.`id`) AS `total_cars`,coalesce(sum(`c`.`status` = 'available'),0) AS `available_cars`,coalesce(sum(`c`.`status` = 'reserved'),0) AS `reserved_cars`,coalesce(sum(`c`.`status` = 'sold'),0) AS `sold_cars`,coalesce(sum(case when `c`.`status` <> 'sold' then `c`.`price` else 0 end),0) AS `stock_value` from (`brands` `b` left join `cars` `c` on(`c`.`brand_id` = `b`.`id` and `c`.`deleted_at` is null)) group by `b`.`id`,`b`.`name` order by coalesce(sum(case when `c`.`status` <> 'sold' then `c`.`price` else 0 end),0) desc */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_monthly_sales`
--

/*!50001 DROP VIEW IF EXISTS `v_monthly_sales`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_monthly_sales` AS select date_format(`s`.`sale_date`,'%Y-%m') AS `period`,year(`s`.`sale_date`) AS `yr`,month(`s`.`sale_date`) AS `mn`,count(0) AS `cars_sold`,sum(`s`.`total_amount`) AS `revenue`,round(avg(`s`.`total_amount`),2) AS `avg_sale` from `sales` `s` group by date_format(`s`.`sale_date`,'%Y-%m'),year(`s`.`sale_date`),month(`s`.`sale_date`) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_sales_summary`
--

/*!50001 DROP VIEW IF EXISTS `v_sales_summary`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_sales_summary` AS select `s`.`id` AS `id`,`s`.`invoice_no` AS `invoice_no`,`s`.`sale_date` AS `sale_date`,`s`.`sale_price` AS `sale_price`,`s`.`discount` AS `discount`,`s`.`total_amount` AS `total_amount`,`s`.`payment_method` AS `payment_method`,`s`.`payment_status` AS `payment_status`,`c`.`title` AS `car_title`,`c`.`stock_no` AS `stock_no`,`b`.`name` AS `brand`,`cu`.`full_name` AS `customer_name`,`cu`.`phone` AS `customer_phone`,`u`.`name` AS `sold_by` from ((((`sales` `s` join `cars` `c` on(`c`.`id` = `s`.`car_id`)) join `brands` `b` on(`b`.`id` = `c`.`brand_id`)) join `customers` `cu` on(`cu`.`id` = `s`.`customer_id`)) left join `users` `u` on(`u`.`id` = `s`.`user_id`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed on 2026-12-07 19:01:44
