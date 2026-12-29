/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.16-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: bank_saruma
-- ------------------------------------------------------
-- Server version	10.11.16-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `bank_saruma`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `bank_saruma` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `bank_saruma`;

--
-- Table structure for table `app_users`
--

DROP TABLE IF EXISTS `app_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `app_users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(64) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `office_code` varchar(40) DEFAULT NULL,
  `can_access_calculator` tinyint(1) NOT NULL DEFAULT 1,
  `can_access_reports` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_app_users_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `app_users`
--

LOCK TABLES `app_users` WRITE;
/*!40000 ALTER TABLE `app_users` DISABLE KEYS */;
INSERT INTO `app_users` VALUES
(1,'Zycan','$2y$10$QKWbDyyXvpbiGRrkvFJ11ebVOdPxjf9w3P89tmb275MX7BLR9HK9u','admin',NULL,1,1,1,'2026-12-04 08:01:03'),
(7,'Eci','$2y$10$9g2tf7M8a8RksvPORRxYQuunpqwbgI2QJlKH9ziR3SNlhKN/FdPVi','user','head_office_operational',1,1,1,'2026-12-04 09:48:11');
/*!40000 ALTER TABLE `app_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `report_uploads`
--

DROP TABLE IF EXISTS `report_uploads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `report_uploads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category` enum('teller','customer_service','operational','menrisk_sop','menrisk_other') NOT NULL,
  `office_code` varchar(40) DEFAULT NULL,
  `report_name` varchar(150) NOT NULL,
  `stored_filename` char(32) NOT NULL,
  `file_size` int(10) unsigned NOT NULL,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `uploaded_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_report_uploads_stored_filename` (`stored_filename`),
  KEY `idx_report_uploads_category_uploaded_at` (`category`,`uploaded_at`),
  KEY `fk_report_uploads_uploaded_by` (`uploaded_by`),
  KEY `idx_report_uploads_office_category_uploaded_at` (`office_code`,`category`,`uploaded_at`),
  CONSTRAINT `fk_report_uploads_uploaded_by` FOREIGN KEY (`uploaded_by`) REFERENCES `app_users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `report_uploads`
--

LOCK TABLES `report_uploads` WRITE;
/*!40000 ALTER TABLE `report_uploads` DISABLE KEYS */;
INSERT INTO `report_uploads` VALUES
(2,'customer_service',NULL,'Creva','d95fd763f15748238879f9fafbfe0ae5',52847,1,'2026-12-04 15:55:54');
/*!40000 ALTER TABLE `report_uploads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'bank_saruma'
--

--
-- Dumping routines for database 'bank_saruma'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-04 19:23:50
