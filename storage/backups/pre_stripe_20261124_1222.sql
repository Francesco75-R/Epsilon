-- MySQL dump 10.13  Distrib 8.4.7, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: epsilon
-- ------------------------------------------------------
-- Server version	8.4.7

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admin`
--

DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admin_email_unique` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin`
--

LOCK TABLES `admin` WRITE;
/*!40000 ALTER TABLE `admin` DISABLE KEYS */;
INSERT INTO `admin` VALUES (2,'AMENOUGLO','Francesco','amenouglofrancesco0@gmail.com','$2y$12$ysFfhtL1XYXRok7PJcSVnuUFT.k1I6dFK.jMCKXgW055dVla8/sBe','2026-11-05 17:39:21','2026-11-05 17:39:21'),(36,'KPATCHA','Eric','eric00@gmail.com','$2y$12$uIwMh4NO7FUNUT0GOZYA9O0iwKk.kcaLR5CijMLPKp3KhVLlRVCni','2026-11-16 17:21:33','2026-11-16 17:21:33');
/*!40000 ALTER TABLE `admin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `annonce_vues`
--

DROP TABLE IF EXISTS `annonce_vues`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `annonce_vues` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `annonce_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `annonce_vues_user_id_foreign` (`user_id`),
  KEY `idx_annonce_vues_dedup` (`annonce_id`,`ip_address`,`created_at`),
  KEY `idx_annonce_vues_period` (`annonce_id`,`created_at`)
) ENGINE=MyISAM AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `annonce_vues`
--

LOCK TABLES `annonce_vues` WRITE;
/*!40000 ALTER TABLE `annonce_vues` DISABLE KEYS */;
INSERT INTO `annonce_vues` VALUES (1,22,30,'127.0.0.1','2026-11-16 13:24:56'),(20,87,87,'::1','2026-11-16 17:00:43'),(6,33,1,'::1','2026-11-16 13:42:08'),(13,54,NULL,'::1','2026-11-16 15:48:02'),(16,33,1,'::1','2026-11-16 16:08:11'),(19,85,83,'::1','2026-11-16 16:59:41'),(21,89,91,'::1','2026-11-16 17:01:54'),(22,91,95,'::1','2026-11-16 17:03:27'),(23,93,99,'::1','2026-11-16 17:05:31'),(24,95,104,'::1','2026-11-16 17:08:35'),(25,97,108,'::1','2026-11-16 17:10:16'),(29,4,2,'::1','2026-11-23 13:52:46'),(28,33,1,'::1','2026-11-23 13:41:06'),(30,4,2,'::1','2026-11-23 14:56:34'),(31,132,187,'::1','2026-11-23 15:49:25');
/*!40000 ALTER TABLE `annonce_vues` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `annonces`
--

DROP TABLE IF EXISTS `annonces`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `annonces` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `titre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `categorie` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `etat` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lieu` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `photos` json NOT NULL,
  `prix` bigint NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `stock` int NOT NULL DEFAULT '1',
  `vues` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `annonces_user_id_foreign` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=137 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `annonces`
--

LOCK TABLES `annonces` WRITE;
/*!40000 ALTER TABLE `annonces` DISABLE KEYS */;
INSERT INTO `annonces` VALUES (1,1,'Toyota Rav4 2026','Véhicules','Neuf','Lomé-Baguida','[\"produit/1793902214_6aecc6865be5d.jpg\", \"produit/1793902214_6aecc6865ccf3.jpg\", \"produit/1793902214_6aecc6865d669.jpg\", \"produit/1793902214_6aecc6865e1fb.jpg\", \"produit/1793902214_6aecc6865e9bb.jpeg\"]',25000000,'Toyata Rav4 2026 neuf moteur hybrid-250km/h',1,0,'2026-11-05 18:10:14','2026-11-05 18:10:14'),(4,1,'Iphone 18 pro','Smartphones & Tech','Neuf','Baguida','[\"produit/1794562356_6af6d93441b0a.jpg\", \"produit/1794562356_6af6d934423ac.png\", \"produit/1794562356_6af6d93442be6.webp\", \"produit/1794562356_6af6d9344346c.jpg\"]',980000,'Téléphone iphone 18 pro plus la plus performante actuellement',20,2,'2026-11-13 09:32:36','2026-11-23 15:22:16'),(33,2,'Nike air jordan 3','Mode & Beauté','Neuf','Avepozo','[\"produit/1794836488_6afb080861aa4.jpg\", \"produit/1794836488_6afb080861e17.jpg\", \"produit/1794836488_6afb0808622cc.jpg\", \"produit/1794836488_6afb08086284b.jpg\", \"produit/1794836488_6afb080862bb5.png\"]',25000,'Des paires neufs de nike air Jordan 3',14,3,'2026-11-16 13:41:28','2026-11-23 13:41:06'),(132,1,'pommande gommage','Mode & Maison','Neuf','Baguida','[\"produit/1795448911_6b04604f76d76.jpeg\", \"produit/1795448911_6b04604f7721f.png\", \"produit/1795448911_6b04604f77761.jpg\", \"produit/1795448911_6b04604f77f2e.webp\"]',15000,'pommade commestique pour les gommages de visages et de peau élimine tous les boutons',30,1,'2026-11-23 15:48:31','2026-11-23 16:22:45');
/*!40000 ALTER TABLE `annonces` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('laravel-cache-49aa87f0e05023cd313564342b93dd8a:timer','i:1795448971;',1795448971),('laravel-cache-49aa87f0e05023cd313564342b93dd8a','i:10;',1795448971),('laravel-cache-eedf81881d18758216d88797f42d23bb:timer','i:1795448971;',1795448971),('laravel-cache-eedf81881d18758216d88797f42d23bb','i:3;',1795448971),('laravel-cache-77693d04ecb219a17f61a9c169eb79dc:timer','i:1795520649;',1795520649),('laravel-cache-77693d04ecb219a17f61a9c169eb79dc','i:11;',1795520649),('laravel-cache-36d697713b761850c3595d8bc75b0317:timer','i:1795520651;',1795520651),('laravel-cache-36d697713b761850c3595d8bc75b0317','i:3;',1795520651),('laravel-cache-90a769eeadb495651db23d82688b0b8b:timer','i:1795446507;',1795446507),('laravel-cache-90a769eeadb495651db23d82688b0b8b','i:2;',1795446507),('laravel-cache-0d1a868b6816a2ce4c6e790bc017ba24:timer','i:1795446533;',1795446533),('laravel-cache-0d1a868b6816a2ce4c6e790bc017ba24','i:1;',1795446533),('laravel-cache-8583e16c75018ff775fe195030343bda:timer','i:1795445082;',1795445082),('laravel-cache-8583e16c75018ff775fe195030343bda','i:4;',1795445082),('laravel-cache-29ed0048cb2386283d074edb74b52aa8:timer','i:1795445089;',1795445089),('laravel-cache-29ed0048cb2386283d074edb74b52aa8','i:1;',1795445089),('laravel-cache-e6ab56ed7bc241b022a0399cb8fde7ca:timer','i:1795445300;',1795445300),('laravel-cache-e6ab56ed7bc241b022a0399cb8fde7ca','i:6;',1795445300),('laravel-cache-9b7d6fc7bab65e5534f6932fd39bf6d3:timer','i:1795445310;',1795445310),('laravel-cache-9b7d6fc7bab65e5534f6932fd39bf6d3','i:2;',1795445310),('laravel-cache-5ed94439c15bb8bec6d7b3b2da07df08:timer','i:1795520677;',1795520677),('laravel-cache-5ed94439c15bb8bec6d7b3b2da07df08','i:2;',1795520677),('laravel-cache-76adde6cd56cafa864f9b462eaf01823:timer','i:1795445396;',1795445396),('laravel-cache-76adde6cd56cafa864f9b462eaf01823','i:10;',1795445396),('laravel-cache-e80b4bfb2599492ef7490c47d4090401:timer','i:1795445405;',1795445405),('laravel-cache-e80b4bfb2599492ef7490c47d4090401','i:3;',1795445405),('laravel-cache-9dc4d85daa4d5b65e8158554d7ef6cfc:timer','i:1795445518;',1795445518),('laravel-cache-9dc4d85daa4d5b65e8158554d7ef6cfc','i:14;',1795445518),('laravel-cache-1b778ef256e602dbf06fa48addf8c8a6:timer','i:1795445526;',1795445526),('laravel-cache-1b778ef256e602dbf06fa48addf8c8a6','i:5;',1795445526),('laravel-cache-3f28dd3c74784cea90e35b15ebff0420:timer','i:1795451040;',1795451040),('laravel-cache-3f28dd3c74784cea90e35b15ebff0420','i:1;',1795451040),('laravel-cache-7ac7400fc9a558978643cae887173de0:timer','i:1795451025;',1795451025),('laravel-cache-7ac7400fc9a558978643cae887173de0','i:1;',1795451025),('laravel-cache-9d69726fd9c70b90abf7e024f23e1cb1:timer','i:1795450480;',1795450480),('laravel-cache-9d69726fd9c70b90abf7e024f23e1cb1','i:17;',1795450480),('laravel-cache-efab95c5b044b27243c06149443972e2:timer','i:1795450485;',1795450485),('laravel-cache-efab95c5b044b27243c06149443972e2','i:7;',1795450485),('laravel-cache-fb883dc4cd988a3d0902a6b0966276eb:timer','i:1795450685;',1795450685),('laravel-cache-fb883dc4cd988a3d0902a6b0966276eb','i:17;',1795450685),('laravel-cache-015baf7212437658ad72d50a526dca9b:timer','i:1795450690;',1795450690),('laravel-cache-015baf7212437658ad72d50a526dca9b','i:7;',1795450690),('laravel-cache-b22d720773cf96ddd3ea0b373d69d72e:timer','i:1795450708;',1795450708),('laravel-cache-b22d720773cf96ddd3ea0b373d69d72e','i:6;',1795450708),('laravel-cache-a2b6f8669947bf827dec0088011573a6:timer','i:1795450717;',1795450717),('laravel-cache-a2b6f8669947bf827dec0088011573a6','i:2;',1795450717),('laravel-cache-de8a19f9426c4c59787bcbeed9118959:timer','i:1795520517;',1795520517),('laravel-cache-de8a19f9426c4c59787bcbeed9118959','i:14;',1795520517),('laravel-cache-5fed3f9e2a4c41b0c6e693a83de81100:timer','i:1795520525;',1795520525),('laravel-cache-5fed3f9e2a4c41b0c6e693a83de81100','i:5;',1795520525),('laravel-cache-f1d1fa465f2b63b22afcb4b2af8e839e:timer','i:1795520550;',1795520550),('laravel-cache-f1d1fa465f2b63b22afcb4b2af8e839e','i:6;',1795520550),('laravel-cache-3ba9347857876ba426196c7aa9abe4d6:timer','i:1795520556;',1795520556),('laravel-cache-3ba9347857876ba426196c7aa9abe4d6','i:2;',1795520556),('laravel-cache-6ea5f2594d7285200f155c13eedfc1a3:timer','i:1795520651;',1795520651),('laravel-cache-6ea5f2594d7285200f155c13eedfc1a3','i:14;',1795520651),('laravel-cache-235f3f00530f9c8568c90f50dfc7de91:timer','i:1795520658;',1795520658),('laravel-cache-235f3f00530f9c8568c90f50dfc7de91','i:5;',1795520658),('laravel-cache-c10813d2aad1234444a9d34b82a46da9:timer','i:1795520683;',1795520683),('laravel-cache-c10813d2aad1234444a9d34b82a46da9','i:6;',1795520683),('laravel-cache-c2579f390a037da0e99e89832dff4ac8:timer','i:1795520689;',1795520689),('laravel-cache-c2579f390a037da0e99e89832dff4ac8','i:2;',1795520689);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `commande_items`
--

DROP TABLE IF EXISTS `commande_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `commande_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sous_commande_id` bigint unsigned NOT NULL,
  `annonce_id` bigint unsigned DEFAULT NULL,
  `quantite` int NOT NULL,
  `prix_unitaire` decimal(15,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `commande_items_sous_commande_id_foreign` (`sous_commande_id`),
  KEY `commande_items_annonce_id_foreign` (`annonce_id`)
) ENGINE=MyISAM AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `commande_items`
--

LOCK TABLES `commande_items` WRITE;
/*!40000 ALTER TABLE `commande_items` DISABLE KEYS */;
INSERT INTO `commande_items` VALUES (1,1,118,2,50000.00,'2026-11-23 13:32:32','2026-11-23 13:32:32'),(2,2,119,1,30000.00,'2026-11-23 13:32:33','2026-11-23 13:32:33'),(3,3,120,2,50000.00,'2026-11-23 13:33:46','2026-11-23 13:33:46'),(4,4,121,1,30000.00,'2026-11-23 13:33:46','2026-11-23 13:33:46'),(5,5,33,2,25000.00,'2026-11-23 13:41:33','2026-11-23 13:41:33'),(6,6,4,2,980000.00,'2026-11-23 13:53:04','2026-11-23 13:53:04'),(7,7,4,2,980000.00,'2026-11-23 14:07:35','2026-11-23 14:07:35'),(16,16,4,2,980000.00,'2026-11-23 14:57:21','2026-11-23 14:57:21'),(17,17,4,2,980000.00,'2026-11-23 14:58:22','2026-11-23 14:58:22'),(19,19,4,1,980000.00,'2026-11-23 15:29:39','2026-11-23 15:29:39'),(20,20,4,1,980000.00,'2026-11-23 15:30:14','2026-11-23 15:30:14'),(21,21,4,1,980000.00,'2026-11-23 15:34:14','2026-11-23 15:34:14'),(22,22,132,2,15000.00,'2026-11-23 15:49:39','2026-11-23 15:49:39'),(23,23,132,2,15000.00,'2026-11-23 15:51:17','2026-11-23 15:51:17');
/*!40000 ALTER TABLE `commande_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `commandes`
--

DROP TABLE IF EXISTS `commandes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `commandes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `client_id` bigint unsigned NOT NULL,
  `montant_total` decimal(15,2) NOT NULL,
  `transaction_id` varchar(90) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_method` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fedapay_transaction_id` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `statut_paiement` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `email_envoye` tinyint(1) NOT NULL DEFAULT '0',
  `cart_hash` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `commandes_reference_unique` (`reference`),
  UNIQUE KEY `commandes_fedapay_transaction_id_unique` (`fedapay_transaction_id`),
  KEY `commandes_client_id_statut_paiement_index` (`client_id`,`statut_paiement`),
  KEY `commandes_client_id_cart_hash_index` (`client_id`,`cart_hash`),
  KEY `commandes_transaction_id_index` (`transaction_id`)
) ENGINE=MyISAM AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `commandes`
--

LOCK TABLES `commandes` WRITE;
/*!40000 ALTER TABLE `commandes` DISABLE KEYS */;
INSERT INTO `commandes` VALUES (3,'EPS-20261123-AEE780',1,50000.00,'548613',NULL,'548613','en_attente',0,'c1f7d152e660e6b5dd26e6d41f901742cf849e37cab8626ed1dd5ce8dff3daad',NULL,'2026-11-23 13:41:33','2026-11-23 13:41:35'),(4,'EPS-20261123-BDBA4E',2,1960000.00,'548726',NULL,'548726','echouee',0,'2ec1a04ddefdde46351b7240aae59790ce6511180e47021fa71e0bcf533da419',NULL,'2026-11-23 13:53:04','2026-11-23 14:07:27'),(5,'EPS-20261123-AAB55C',2,1960000.00,'548731',NULL,'548731','en_attente',0,'2ec1a04ddefdde46351b7240aae59790ce6511180e47021fa71e0bcf533da419',NULL,'2026-11-23 14:07:35','2026-11-23 14:07:37'),(14,'EPS-20261123-5C0C8A',2,1960000.00,'548775',NULL,'548775','echouee',0,'2ec1a04ddefdde46351b7240aae59790ce6511180e47021fa71e0bcf533da419',NULL,'2026-11-23 14:57:21','2026-11-23 14:58:16'),(15,'EPS-20261123-751812',2,1960000.00,'548788',NULL,'548788','en_attente',0,'2ec1a04ddefdde46351b7240aae59790ce6511180e47021fa71e0bcf533da419',NULL,'2026-11-23 14:58:22','2026-11-23 15:07:55'),(18,'EPS-20261123-45301A',187,980000.00,'548817',NULL,'548817','echouee',0,'51a96f64f51779cebd3f8e221204ac8457ecddd4d9223f31aab655b4edf2c668',NULL,'2026-11-23 15:30:14','2026-11-23 15:32:46'),(17,'EPS-20261123-73F570',187,980000.00,'548816',NULL,'548816','echouee',0,'51a96f64f51779cebd3f8e221204ac8457ecddd4d9223f31aab655b4edf2c668',NULL,'2026-11-23 15:29:39','2026-11-23 15:29:55'),(19,'EPS-20261123-078073',187,980000.00,'548828',NULL,'548828','echouee',0,'51a96f64f51779cebd3f8e221204ac8457ecddd4d9223f31aab655b4edf2c668',NULL,'2026-11-23 15:34:14','2026-11-23 15:48:36'),(20,'EPS-20261123-25D45F',187,30000.00,'548834',NULL,'548834','echouee',0,'734eb5fd1ba340be421a2acfea13c164a1560ade9d6f9a8ce785a8135ecaf77b',NULL,'2026-11-23 15:49:39','2026-11-23 15:51:11'),(21,'EPS-20261123-01D1E0',187,30000.00,'TXN-EPS-637EE104','tmoney','TXN-EPS-637EE104','payee',1,'734eb5fd1ba340be421a2acfea13c164a1560ade9d6f9a8ce785a8135ecaf77b','2026-11-23 16:19:51','2026-11-23 15:51:17','2026-11-23 16:19:51');
/*!40000 ALTER TABLE `commandes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `favoris`
--

DROP TABLE IF EXISTS `favoris`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `favoris` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `annonce_id` bigint unsigned NOT NULL,
  `vu` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `favoris_user_id_annonce_id_unique` (`user_id`,`annonce_id`),
  KEY `favoris_annonce_id_foreign` (`annonce_id`)
) ENGINE=MyISAM AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `favoris`
--

LOCK TABLES `favoris` WRITE;
/*!40000 ALTER TABLE `favoris` DISABLE KEYS */;
/*!40000 ALTER TABLE `favoris` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sender_id` bigint unsigned NOT NULL,
  `receiver_id` bigint unsigned NOT NULL,
  `annonce_id` bigint unsigned DEFAULT NULL,
  `contenu` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `lu` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `messages_annonce_id_foreign` (`annonce_id`),
  KEY `idx_messages_receiver_unread` (`receiver_id`,`lu`),
  KEY `idx_messages_thread` (`sender_id`,`receiver_id`,`created_at`)
) ENGINE=MyISAM AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` VALUES (3,1,2,33,'bonjour j\'aimerais prendre les paires',1,'2026-11-16 13:43:30','2026-11-16 14:04:05'),(46,2,1,NULL,'D\'accord bro tu peut m\'envoyer l\'argent',1,'2026-11-16 17:17:43','2026-11-16 17:42:38'),(47,1,2,33,'⚠️ Avertissement de l\'administration Epsilon : Votre annonce « Nike air jordan 3 » a fait l\'objet d\'un signalement pour « Arnaque ou fraude ». Merci de vérifier et corriger votre publication sans délai sous peine de suppression ou de suspension de vos droits vendeur.',1,'2026-11-16 17:19:51','2026-11-16 17:20:05');
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_10_19_155010_annonces',1),(5,'2026_11_05_000000_create_verifications_table',1),(6,'2026_11_05_162929_admin',1),(7,'2026_11_13_082345_panier',2),(8,'2026_11_13_110000_create_signalements_table',3),(9,'2026_11_16_130000_create_annonce_vues_and_messages_tables',4),(10,'2026_11_16_150000_add_langue_to_users_table',5),(11,'2026_11_16_160000_add_reported_user_id_to_signalements_table',6),(12,'2026_11_23_130000_create_escrow_fedapay_tables',7),(13,'2026_11_23_160000_adapt_tables_for_epsilon_pay_gateway',8);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `paniers`
--

DROP TABLE IF EXISTS `paniers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `paniers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `annonce_id` bigint unsigned NOT NULL,
  `quantite` int NOT NULL DEFAULT '1',
  `vu` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `paniers_user_id_annonce_id_unique` (`user_id`,`annonce_id`),
  KEY `paniers_annonce_id_foreign` (`annonce_id`)
) ENGINE=MyISAM AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `paniers`
--

LOCK TABLES `paniers` WRITE;
/*!40000 ALTER TABLE `paniers` DISABLE KEYS */;
INSERT INTO `paniers` VALUES (5,8,4,5,1,'2026-11-13 09:58:58','2026-11-13 09:59:01'),(6,8,1,1,1,'2026-11-13 09:59:23','2026-11-13 09:59:29'),(36,1,132,2,1,'2026-11-23 15:48:51','2026-11-23 15:48:54'),(22,2,4,2,1,'2026-11-23 13:52:51','2026-11-23 14:56:51');
/*!40000 ALTER TABLE `paniers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payouts`
--

DROP TABLE IF EXISTS `payouts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payouts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `vendeur_id` bigint unsigned NOT NULL,
  `payout_method_id` bigint unsigned DEFAULT NULL,
  `montant` decimal(15,2) NOT NULL,
  `statut` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `payout_reference` varchar(90) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fedapay_payout_id` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payouts_payout_method_id_foreign` (`payout_method_id`),
  KEY `payouts_vendeur_id_statut_index` (`vendeur_id`,`statut`),
  KEY `payouts_payout_reference_index` (`payout_reference`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payouts`
--

LOCK TABLES `payouts` WRITE;
/*!40000 ALTER TABLE `payouts` DISABLE KEYS */;
/*!40000 ALTER TABLE `payouts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `remboursements`
--

DROP TABLE IF EXISTS `remboursements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `remboursements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sous_commande_id` bigint unsigned NOT NULL,
  `client_id` bigint unsigned NOT NULL,
  `montant` decimal(15,2) NOT NULL,
  `operateur` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_reception` varchar(35) COLLATE utf8mb4_unicode_ci NOT NULL,
  `statut` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `payout_reference` varchar(90) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fedapay_payout_id` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `remboursements_client_id_statut_index` (`client_id`,`statut`),
  KEY `remboursements_sous_commande_id_index` (`sous_commande_id`),
  KEY `remboursements_payout_reference_index` (`payout_reference`)
) ENGINE=MyISAM AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `remboursements`
--

LOCK TABLES `remboursements` WRITE;
/*!40000 ALTER TABLE `remboursements` DISABLE KEYS */;
INSERT INTO `remboursements` VALUES (6,23,187,30000.00,'tmoney','+22870756785','traite','PAYOUT-EPS-9BD6307D','PAYOUT-EPS-9BD6307D','2026-11-23 16:22:45','2026-11-23 16:22:45');
/*!40000 ALTER TABLE `remboursements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('rpWb2GOv5QJdWj2QTIvAdBXoBVQ7YTydv3XNQt0b',180,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo5OntzOjY6Il90b2tlbiI7czo0MDoidVhFS29CMzZ6elljeFRQOTA5Sm1WRlBPemhsSFVjZDZyY2x1ZlV3NyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9jb21tYW5kZXMiO3M6NToicm91dGUiO3M6MTU6ImNvbW1hbmRlcy5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE4MDtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiMWNhNDZjY2UxOGY1YjA3MTBkN2JiOWZhYzk2MTNlN2VmZGIxZDZiYzQzOWUxMTg4MDVmOTMyMDY3MWM4ZjI1ZSI7czoyNToibGFzdF9jaGVja291dF9jb21tYW5kZV9pZCI7aTo3O3M6MjM6Imxhc3RfY2hlY2tvdXRfY2FydF9oYXNoIjtzOjY0OiIwMzVkY2Y0M2RhMWIxOWQyYWEyZWI2ZDQxYjFiYzhkYzAzZWNlYzQ3ZmIyODdhMjlkY2QyYTc5MWI3MWYzMDc2IjtzOjIxOiJhY3RpdmVfY2hlY2tvdXRfdG9rZW4iO3M6MTE6ImUyZV90b2tfMDAxIjtzOjI0OiJsYXN0X3BhaWRfY2hlY2tvdXRfdG9rZW4iO3M6MTE6ImUyZV90b2tfMDAxIjt9',1795445260),('xguJAytj4FQU98WDxSda0ppRKWfWpVY5XfBhvR3Z',174,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YToxMDp7czo2OiJfdG9rZW4iO3M6NDA6InNzWWo1aFNLWmY3UE9vZ2dzc25jaWJ4a2hPVlZBbldhdXo2NzZ6OUQiO3M6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjc0OiJodHRwOi8vZXBzaWxvbi5sb2NhbC9jaGVja291dC9mZWRhcGF5L2NhbGxiYWNrLzY/aWQ9NTQ4NzU5JnN0YXR1cz1hcHByb3ZlZCI7czo1OiJyb3V0ZSI7czoxNzoiY2hlY2tvdXQuY2FsbGJhY2siO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YToxOntpOjA7czo3OiJzdWNjZXNzIjt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxNzQ7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6IjBkOTRkYWNlYWMxZDQyOTYwMmI3N2FhMjExMjM1OTdmNmMyNjlmZGQyMzhmNDZjZDM0NTZjNzg4N2EzNWZhNDUiO3M6MjU6Imxhc3RfY2hlY2tvdXRfY29tbWFuZGVfaWQiO2k6NjtzOjIzOiJsYXN0X2NoZWNrb3V0X2NhcnRfaGFzaCI7czo2NDoiM2E0YTJjNTgzYWU2OWRjZDU0OWEzNDM5MjNiNzdhM2ZhMTlkZDFjOTVlMjE3Zjg0MmJmMzE1MzljY2NlYmNlOCI7czoyMToiYWN0aXZlX2NoZWNrb3V0X3Rva2VuIjtzOjExOiJlMmVfdG9rXzAwMSI7czoyNDoibGFzdF9wYWlkX2NoZWNrb3V0X3Rva2VuIjtzOjExOiJlMmVfdG9rXzAwMSI7czo3OiJzdWNjZXNzIjtzOjE3NToiUGFpZW1lbnQgRmVkYVBheSB2YWxpZMOpIGF2ZWMgc3VjY8OocyAhIFZvcyBmb25kcyBzb250IHPDqWN1cmlzw6lzIHNvdXMgc8OpcXVlc3RyZSBldCBsJ2UtbWFpbCBjb250ZW5hbnQgdm90cmUgUVIgQ29kZSBldCBjb2RlIGRlIGxpdnJhaXNvbiDDoCA2IGNoaWZmcmVzIHZvdXMgYSDDqXTDqSBlbnZvecOpLiI7fQ==',1795445037),('GwgJvsauvvAgZWnzVu9ymoAZECCUpcesgbR8hdmR',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiSktxZk4zTzVZNlBaMmlNMWhTVzNCZlpjNHZFcnF1NEJjU0VpbFJxVyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6OTI6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2xpdnJhaXNvbi92YWxpZGVyL2NhZWY0NTM3LWIxZjAtNGViOC1hM2JmLTRmMWMwZDlmNTM2ZC04ZjJjZmNiMWYyYWQyMmQwIjtzOjU6InJvdXRlIjtzOjE0OiJsaXZyYWlzb24uc2hvdyI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1795445362),('kR6j44pU28uhxUBbGNndHcAVXgMsNd8RrLnWK5ky',184,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo5OntzOjY6Il90b2tlbiI7czo0MDoiUVhoNDBSblo2YlVwdmJxcnlWeWUza3R3SVlrT2RycmtjZ1RUQWd0YyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9jb21tYW5kZXMiO3M6NToicm91dGUiO3M6MTU6ImNvbW1hbmRlcy5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE4NDtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiYWI3ODFiYTFhODBmMDNhMjk3Zjk0MTMyNWE5MTFlZDM5MjZlOWMxMzdiZGY3YjQzN2E5YWI4ZmViNmZiYzQ2MiI7czoyNToibGFzdF9jaGVja291dF9jb21tYW5kZV9pZCI7aTo4O3M6MjM6Imxhc3RfY2hlY2tvdXRfY2FydF9oYXNoIjtzOjY0OiIyYzJjMzU4ODViMzA3MTFkMGVhZDUxOWZkNGYzMWE2ZGRiNzJlOGUwNDZhMTI1YjJkYjIwZDI5ODZlYzk0NmM1IjtzOjIxOiJhY3RpdmVfY2hlY2tvdXRfdG9rZW4iO3M6MTE6ImUyZV90b2tfMDAxIjtzOjI0OiJsYXN0X3BhaWRfY2hlY2tvdXRfdG9rZW4iO3M6MTE6ImUyZV90b2tfMDAxIjt9',1795445355),('p8ejGbXPrvBwkzyNuWt5b96vTc57An0RvDRSK6Lq',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiUXFJM1QzMlAyYTJZRnJiQmFDZXhqdEVXcm94VlZoQklSRk4xV3JMZCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6OTI6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2xpdnJhaXNvbi92YWxpZGVyLzNkODYzYzdmLTU5ODMtNDFkMS1iYjY2LTEwYmUyMTMwZjA2ZS1hZGFkMTUxOGUxMzlmN2YzIjtzOjU6InJvdXRlIjtzOjE0OiJsaXZyYWlzb24uc2hvdyI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1795445266),('LJ1MQwyA39wKxt8kch8OWYlboOqVpbsDOYFlRefj',195,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoianoxbnE4V1YyZktxZEJ2Um4xT1Q1djg5dDd1QnVldGl3NTJaazlSZSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDU6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9yZW1ib3Vyc2VtZW50cyI7czo1OiJyb3V0ZSI7czoyMDoicmVtYm91cnNlbWVudHMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxOTU7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6IjU5NDVhZDNlODI2ZDEwNTk4NzYxM2U0NDFjMTVmM2QyNWJhNjUwMGU5YWM2OGUyNmUxYTViZDg3OGFiNTBkNmUiO30=',1795520649),('3hQkEOkF0HQbEffbDkckocX5bH2rDo3jrhE3vmRT',194,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiaW5KOHBNdjZmdVQxTTVrRnVMaXpyd3VGaG9DTFBpUldZVXNYWmQxQiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDM6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9wb3J0ZWZldWlsbGUiO3M6NToicm91dGUiO3M6MTg6InBvcnRlZmV1aWxsZS5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE5NDtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiZTYyNWVkMjY5M2U2NTJjZmZhNWY2YTVkYTI3OGViMjkxMmMwZDlmZWZmMTkyMjk2NDg0OTY3NWU1ODA3MGNhZiI7fQ==',1795520632),('6pozN4cMeGgBMHW1p6kjVuw2JiVhpnrNktt7yb6c',195,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo4OntzOjY6Il90b2tlbiI7czo0MDoiMU9nU0d1NmEzanZjYjg1Z0ZkSjh1NjV6VlNqS2l5aU9XVzh1SG9TQyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9jb21tYW5kZXMiO3M6NToicm91dGUiO3M6MTU6ImNvbW1hbmRlcy5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE5NTtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiNTk0NWFkM2U4MjZkMTA1OTg3NjEzZTQ0MWMxNWYzZDI1YmE2NTAwZTlhYzY4ZTI2ZTFhNWJkODc4YWI1MGQ2ZSI7czoyNToibGFzdF9jaGVja291dF9jb21tYW5kZV9pZCI7aTozMTtzOjIzOiJsYXN0X2NoZWNrb3V0X2NhcnRfaGFzaCI7czo2NDoiYWQ1NGQyNGExZTA2MGFkNTFjNWMxZjE2MzljOTY2MWJiMzZhYjE3NWI5MzgwMDkxM2UwNWVkNjIwMGE4YmI2MyI7czoyMToiYWN0aXZlX2NoZWNrb3V0X3Rva2VuIjtzOjI0OiJmMjcxMTJmMmM5YTEwOWQ5ZTAzMjhiMGEiO30=',1795520612),('dW0qRao18dMcr2enClbplHRhWynlLXtw5snfMdkT',193,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiNHFad3RnMTZuV2h0eUlvbFg3cWN2R25nb1Y4S3NxZUpMQWVhTUpaUCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDU6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9yZW1ib3Vyc2VtZW50cyI7czo1OiJyb3V0ZSI7czoyMDoicmVtYm91cnNlbWVudHMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxOTM7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImY5MDA0MWVjOWY4NzY1MWEwNjBmZGIxNjQ1MzdjMGJkYTU0MjllMTQ4NGU5NDk3MmUwYjUyZjBhYmQ2NzJiZmUiO30=',1795520514),('rbNFUZbk7PE6Nn0FkTHgyN2qIIhkZV3xpzOKaQ57',192,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoieG96YWE2RnJqdDJYWlBEa1BRMDQxRXU1bnh0OUJ6NE40UWxHV1EyMiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDM6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9wb3J0ZWZldWlsbGUiO3M6NToicm91dGUiO3M6MTg6InBvcnRlZmV1aWxsZS5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE5MjtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiNzYzYmM5NWEzMjMwOTM2OGNhNTU4NGM0YTQ2MzYyOGFmMjdlZDhkMGQ5NTk3NTAxZDFhYTI5NjI4NTAwNmM1MSI7fQ==',1795520498),('17meuxNmneDONHgL8vPTH1uKDdhPvdog0MA32tYg',193,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo4OntzOjY6Il90b2tlbiI7czo0MDoieFdlRnRYd2VxYzBuOWpmT3Fpc3lkZ01CYVd3R3lMTndzMVN5cmQ2TiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9jb21tYW5kZXMiO3M6NToicm91dGUiO3M6MTU6ImNvbW1hbmRlcy5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE5MztzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiZjkwMDQxZWM5Zjg3NjUxYTA2MGZkYjE2NDUzN2MwYmRhNTQyOWUxNDg0ZTk0OTcyZTBiNTJmMGFiZDY3MmJmZSI7czoyNToibGFzdF9jaGVja291dF9jb21tYW5kZV9pZCI7aToyODtzOjIzOiJsYXN0X2NoZWNrb3V0X2NhcnRfaGFzaCI7czo2NDoiMzlmZmY0Njg3ZDdkOTE5YTQxZjg4OWYxOWRmZGEyZGY5MTgzM2E4MjY2YzM2MWFjMzA0MGQyMmI5NDM2OWYyOSI7czoyMToiYWN0aXZlX2NoZWNrb3V0X3Rva2VuIjtzOjI0OiI1YWJhYjAwNTk0MmNhM2I1N2RlZjgzNGEiO30=',1795520479),('DMuGYkYPADCH3pPi5pcJ8TEjyiAYAj1t9M3wGXpx',191,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiaFBYRjRVeG5tMDFCbG53ZEpHWEk0MnhXT3dOa0REcVFTaEdZU244UyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDU6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9yZW1ib3Vyc2VtZW50cyI7czo1OiJyb3V0ZSI7czoyMDoicmVtYm91cnNlbWVudHMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxOTE7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6IjA3NzBlMDI1N2E0MDFjNGQ1NTcxNTE3M2ViNGE4NWZlYTYxZjliMTg2YzBmZjFiOGVjZmI3ZGVmYTEwNDcxNGEiO30=',1795450671),('G3xVOchT3hqtvmDvfxyAKzsuGT6ouOkMHx4Sp8D2',190,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiM1NmRlpnbGI5NVUyQXF2Y2ZFclJkamcwNUI4OEw3ZWk1Z3pSSnFROCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDM6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9wb3J0ZWZldWlsbGUiO3M6NToicm91dGUiO3M6MTg6InBvcnRlZmV1aWxsZS5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE5MDtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiOTAzZDY0MzE1NDllOTczN2M1YjM5NjFkODBiYjcwZTAyZDk2OWM5YzBkMTdmMDMxNDFjMjZiYjE3NDVlM2QyNiI7fQ==',1795450658),('ZFiZ4SBvby5hG6GRq0WQNUeVHeAfHDYPiiHYwpHm',191,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo5OntzOjY6Il90b2tlbiI7czo0MDoiaUZUQjZ4TVk2b1N0SjYxcUxMd1d0REI3VXl4OWhHdEdPZDl0MTBURyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9jb21tYW5kZXMiO3M6NToicm91dGUiO3M6MTU6ImNvbW1hbmRlcy5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE5MTtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiMDc3MGUwMjU3YTQwMWM0ZDU1NzE1MTczZWI0YTg1ZmVhNjFmOWIxODZjMGZmMWI4ZWNmYjdkZWZhMTA0NzE0YSI7czoyNToibGFzdF9jaGVja291dF9jb21tYW5kZV9pZCI7aToyNTtzOjIzOiJsYXN0X2NoZWNrb3V0X2NhcnRfaGFzaCI7czo2NDoiNGFjNzg2ZTRiZDkyYTZjNjJmMzUwOWY3ODAzYzkwNTc0YmRjNDVjZDFkMmEwYmE5NDhjNWYzM2U2ZTMyM2M2MSI7czoyMToiYWN0aXZlX2NoZWNrb3V0X3Rva2VuIjtzOjI0OiJmNjI5N2Y4YmE2ZTcwZThlYjlmOTNjOTkiO3M6MjQ6Imxhc3RfcGFpZF9jaGVja291dF90b2tlbiI7czoyNDoiZjYyOTdmOGJhNmU3MGU4ZWI5ZjkzYzk5Ijt9',1795450640),('kQGHmN46CgANi9pjrtCr4IVtT0sCYoaqYSyb9kNT',189,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiVEJodWVWcFI0dnFTZk5MVUtBSEhEM1FGcmRQdGFGbTc2bXlQODV0TSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDU6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9yZW1ib3Vyc2VtZW50cyI7czo1OiJyb3V0ZSI7czoyMDoicmVtYm91cnNlbWVudHMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxODk7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6IjEyMjFkNDZjY2NiYWNlNGZiZTliZTk5MGMxNTFhODQyOTVjMmFiN2UyMjY3NzQ2OGY1NDllOTE5ZWYxNjFhOWEiO30=',1795450451),('SMZRwvP5gqL7X7gD7ud03nkd7YAbjAZpCAxuZ5oc',189,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo5OntzOjY6Il90b2tlbiI7czo0MDoiSGgyRnNnWnFFZzBNY3FtV2libDdtdDFvY29NZVo1V2xrQUZweGpYWCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9jb21tYW5kZXMiO3M6NToicm91dGUiO3M6MTU6ImNvbW1hbmRlcy5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE4OTtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiMTIyMWQ0NmNjY2JhY2U0ZmJlOWJlOTkwYzE1MWE4NDI5NWMyYWI3ZTIyNjc3NDY4ZjU0OWU5MTllZjE2MWE5YSI7czoyNToibGFzdF9jaGVja291dF9jb21tYW5kZV9pZCI7aToyMjtzOjIzOiJsYXN0X2NoZWNrb3V0X2NhcnRfaGFzaCI7czo2NDoiZGZmMjFlZWI0ZWE2YTFlNzcwNTA5YjA5OTNmODAwYzEzNjI5ZWFhNTU3MWYyZDQ5MzBkNjQyNDliZGQ1MzRiNCI7czoyMToiYWN0aXZlX2NoZWNrb3V0X3Rva2VuIjtzOjI0OiI1NGNlYWExODlmMWQ4YTZmMjE4YzlmOTIiO3M6MjQ6Imxhc3RfcGFpZF9jaGVja291dF90b2tlbiI7czoyNDoiNTRjZWFhMTg5ZjFkOGE2ZjIxOGM5ZjkyIjt9',1795450436),('4SNG4hBtEcB4CffgY6C8UpgbDIg7prMkpfD7lc0O',187,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo5OntzOjY6Il90b2tlbiI7czo0MDoiT0JnT3dlclhROHgxRjEwUmZ2YlFzVks2dm1FNXJ4Vm42aThkYnJjQiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9jb21tYW5kZXMiO3M6NToicm91dGUiO3M6MTU6ImNvbW1hbmRlcy5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE4NztzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiZDY2NWFjZjVjZDk3NGRmNmZhMjQ1ZjkwZTAzMGYxZDIwNDNiNmE0N2Q2YzNlYTE4MTg4MDhiYTE2ZWFhZWU0ZCI7czoyNToibGFzdF9jaGVja291dF9jb21tYW5kZV9pZCI7aToxNjtzOjIzOiJsYXN0X2NoZWNrb3V0X2NhcnRfaGFzaCI7czo2NDoiNTFhOTZmNjRmNTE3NzljZWJkM2Y4ZTIyMTIwNGFjODQ1N2VjZGRkNGQ5MjIzZjMxYWFiNjU1YjRlZGYyYzY2OCI7czoyMToiYWN0aXZlX2NoZWNrb3V0X3Rva2VuIjtzOjIwOiJlcmljX2lwaG9uZV90ZXN0XzAwMSI7czoyNDoibGFzdF9wYWlkX2NoZWNrb3V0X3Rva2VuIjtzOjIwOiJlcmljX2lwaG9uZV90ZXN0XzAwMSI7fQ==',1795447331),('c0fzf3QL6HMg7860PcxvjaB79LmW6DoURXOFXVe7',186,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoicEtYb01jSjk4YThnT3lKZmNTZmR0SzlvazVodzkzd2dmamRuQk52eSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDU6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9yZW1ib3Vyc2VtZW50cyI7czo1OiJyb3V0ZSI7czoyMDoicmVtYm91cnNlbWVudHMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxODY7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6IjM5MWE5YTU2ZjIyM2Q1NmM3YTk3ZTdhOGNhODdmNDg5MWU2NGUwNjk0YmIyYTA5MTk3MTI0NzViNGE4MTNjNTAiO30=',1795445502),('sLnK8iWETyVXuOYwuRjQW48h7Fpl0tUFYsaM6SLg',186,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo5OntzOjY6Il90b2tlbiI7czo0MDoiR1ZXSHRJOGgza21wWHJFM2JXUUQ1bmlpeVlUYTBkM2xxQWltRzczTSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9jb21tYW5kZXMiO3M6NToicm91dGUiO3M6MTU6ImNvbW1hbmRlcy5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE4NjtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiMzkxYTlhNTZmMjIzZDU2YzdhOTdlN2E4Y2E4N2Y0ODkxZTY0ZTA2OTRiYjJhMDkxOTcxMjQ3NWI0YTgxM2M1MCI7czoyNToibGFzdF9jaGVja291dF9jb21tYW5kZV9pZCI7aToxMTtzOjIzOiJsYXN0X2NoZWNrb3V0X2NhcnRfaGFzaCI7czo2NDoiNjE0NTIxM2VlYzhmM2Y0NjllYzBhYWY5ZWM2NmQ1YzQwN2M0OThiZWVkZTRjZmFiMTQ3MmU1NWYwOTc4NWM0NCI7czoyMToiYWN0aXZlX2NoZWNrb3V0X3Rva2VuIjtzOjExOiJlMmVfdG9rXzAwMSI7czoyNDoibGFzdF9wYWlkX2NoZWNrb3V0X3Rva2VuIjtzOjExOiJlMmVfdG9rXzAwMSI7fQ==',1795445476),('TynfpCZ4tIxjb10iD4tdNhzBXQm8qfbIJb1yAHtl',184,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiMkZlZHNVbU5EMldRUk1hUjd2N3k1RDFGRmltTXBnOG5UMTA2Sjh5dCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDU6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2Rhc2hib2FyZC9yZW1ib3Vyc2VtZW50cyI7czo1OiJyb3V0ZSI7czoyMDoicmVtYm91cnNlbWVudHMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxODQ7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImFiNzgxYmExYTgwZjAzYTI5N2Y5NDEzMjVhOTExZWQzOTI2ZTljMTM3YmRmN2I0MzdhOWFiOGZlYjZmYmM0NjIiO30=',1795445378),('XTI8v1kps6lymAIVJncYBDA1jsKjidp0jrZbH9JL',187,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','YToxMDp7czo2OiJfdG9rZW4iO3M6NDA6IjRNeHpTT2Z2ZjYzaXh6cTJhTkdGNm9NbnNhVFFIQ0ZINUtWVzRBTTQiO3M6NjoiX2ZsYXNoIjthOjI6e3M6MzoibmV3IjthOjA6e31zOjM6Im9sZCI7YTowOnt9fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjQwOiJodHRwOi8vZXBzaWxvbi5sb2NhbC9kYXNoYm9hcmQvY29tbWFuZGVzIjtzOjU6InJvdXRlIjtzOjE1OiJjb21tYW5kZXMuaW5kZXgiO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxODc7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6ImQ2NjVhY2Y1Y2Q5NzRkZjZmYTI0NWY5MGUwMzBmMWQyMDQzYjZhNDdkNmMzZWExODE4ODA4YmExNmVhYWVlNGQiO3M6MTg6InZpZXdlZF9hbm5vbmNlXzEzMiI7czoyNToiMjAyNi0xMS0yM1QxNTo0OToyNSswMDowMCI7czoyNToibGFzdF9jaGVja291dF9jb21tYW5kZV9pZCI7aToyMTtzOjIzOiJsYXN0X2NoZWNrb3V0X2NhcnRfaGFzaCI7czo2NDoiNzM0ZWI1ZmQxYmEzNDBiZTQyMWEyYWNmZWExM2MxNjRhMTU2MGFkZTlkNmY5YThjZTc4NWE4MTM1ZWNhZjc3YiI7czoyMToiYWN0aXZlX2NoZWNrb3V0X3Rva2VuIjtzOjI0OiIyMTFkYTZkNDNlNmI2ZTc0YzViZThiZTYiO3M6MjQ6Imxhc3RfcGFpZF9jaGVja291dF90b2tlbiI7czoyNDoiMjExZGE2ZDQzZTZiNmU3NGM1YmU4YmU2Ijt9',1795450980),('WXcvlyalg4wHlhWAjaSMnDEMezcjQetieCzrJXky',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiNTZIV005dVRpRkJPYjEwVmpqSVZKRW9PYXR6MWM3S3FFTmRiaXg0NiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjY6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2xvZ2luIjtzOjU6InJvdXRlIjtzOjU6ImxvZ2luIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1795444771),('a0s4wIk4QGH2RBXxAlXfCuSml53U5YtgfiiUVTUm',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoib3czZFVRWE5HdFRzQzdnbThPaDdXVHlnUlFET2NOZXpmRFViOEdNbSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6OTI6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2xpdnJhaXNvbi92YWxpZGVyLzY2MThkMDk4LTgxZjUtNGZiMy1iMDZhLTFjNTkzZTcyOWMxMi01MjRhZTA2NTE3YmYwZmI4IjtzOjU6InJvdXRlIjtzOjE0OiJsaXZyYWlzb24uc2hvdyI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1795445483),('mqYpQvyvu998CVoQ4tictMvpobkRfLqcwWnvrYpS',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiRHBUdXJBWXFJbWhOTW00VXA1VWNRYjlPVXdZTldNMWoxYVN0S2R5QSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6OTI6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2xpdnJhaXNvbi92YWxpZGVyL2JhZjBjMWMxLTZlN2YtNGNhMC04MDhkLTdmNTZiYTFhODRjOS02YzZkOTQ5NmNiOThjYmE2IjtzOjU6InJvdXRlIjtzOjE0OiJsaXZyYWlzb24uc2hvdyI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1795447335),('MdBXFgD7ERktNVmsf9YL9upM4Mrkk1LtsNAhjk9p',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiSW9HYWVYd29QVVV0V0NsUkpxbjdsMmpaU1VFMFF4ZEFVdVBvbFhPdCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6OTI6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2xpdnJhaXNvbi92YWxpZGVyLzNmZjFlMTdkLWEwZmQtNGZjOC04ODNkLTE5ZGI3YWRlMTdmNS02MGM3M2M1Mjc4NDkxMzY3IjtzOjU6InJvdXRlIjtzOjE0OiJsaXZyYWlzb24uc2hvdyI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1795450441),('pzeHqrWa0zl2ocTITC8m5hp4qM3GyO6ij3xRRZqZ',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiYXFyWU5lSWpKNzZLanRVZnBMbHc0YlFMN3F3cEljTWpUZGdCVDYyYiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6OTI6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2xpdnJhaXNvbi92YWxpZGVyLzcwOGQ4Mjc4LWVhYzItNGMzMi1iODg2LTVkZWViYWI1YmUzNi1mYjEyZjQyMTA0YjcwY2I5IjtzOjU6InJvdXRlIjtzOjE0OiJsaXZyYWlzb24uc2hvdyI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1795450645),('ccahqQmLMjlpElW7I7i5BFimgc3ySnHwS87dAkMP',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiVVBuSUxMaWJJUVBUVFJKWG1XeW5mbDRqYWxWOU9FcmtVY3ZiVmJsRyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6OTI6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2xpdnJhaXNvbi92YWxpZGVyLzkxYTcxYTc0LWJiOTQtNDA2NS1iMjAyLWNmMTZlNjhjY2ZhNS00MjE4ODI2ZGYxNGYzOWNhIjtzOjU6InJvdXRlIjtzOjE0OiJsaXZyYWlzb24uc2hvdyI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1795520486),('GoU1XCpBnpDIlAbuXmtfNPSbjQtNRkvNlRDRuunA',NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.8154.6 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiaUpDTmhpcWdxblZ2MmFlaEM4b0UxaWF5UWZvakgxOEdGN3NtcDRlUSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6OTI6Imh0dHA6Ly9lcHNpbG9uLmxvY2FsL2xpdnJhaXNvbi92YWxpZGVyLzI1M2IyZDZhLTE3YjYtNDAyNy05NzJiLWY0MWMzOGE3OTczZi02NWZjZjI1YmY1MDQzNWVmIjtzOjU6InJvdXRlIjtzOjE0OiJsaXZyYWlzb24uc2hvdyI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1795520619);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `signalements`
--

DROP TABLE IF EXISTS `signalements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `signalements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `annonce_id` bigint unsigned DEFAULT NULL,
  `reported_user_id` bigint unsigned DEFAULT NULL,
  `motif` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `preuve` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `statut` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `reponse_admin` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `signalements_user_id_foreign` (`user_id`),
  KEY `signalements_annonce_id_foreign` (`annonce_id`),
  KEY `signalements_reported_user_id_foreign` (`reported_user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `signalements`
--

LOCK TABLES `signalements` WRITE;
/*!40000 ALTER TABLE `signalements` DISABLE KEYS */;
INSERT INTO `signalements` VALUES (17,1,33,2,'Arnaque ou fraude','j\'ai pas reçu mon colis',NULL,'traite',NULL,'2026-11-16 16:25:48','2026-11-16 17:23:06');
/*!40000 ALTER TABLE `signalements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sous_commandes`
--

DROP TABLE IF EXISTS `sous_commandes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sous_commandes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `commande_id` bigint unsigned NOT NULL,
  `vendeur_id` bigint unsigned NOT NULL,
  `montant_vendeur` decimal(15,2) NOT NULL,
  `statut` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'payee',
  `delivery_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `delivery_token` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code_attempts` int NOT NULL DEFAULT '0',
  `delivered_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sous_commandes_delivery_code_unique` (`delivery_code`),
  UNIQUE KEY `sous_commandes_delivery_token_unique` (`delivery_token`),
  KEY `sous_commandes_vendeur_id_statut_index` (`vendeur_id`,`statut`),
  KEY `sous_commandes_commande_id_statut_index` (`commande_id`,`statut`)
) ENGINE=MyISAM AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sous_commandes`
--

LOCK TABLES `sous_commandes` WRITE;
/*!40000 ALTER TABLE `sous_commandes` DISABLE KEYS */;
INSERT INTO `sous_commandes` VALUES (1,1,162,100000.00,'livree','413381','d7882aad-88bc-4af7-9fca-24175b9e5cf7-fd24ab9d5060c9ab',1,'2026-11-23 13:32:40','2026-11-23 13:32:32','2026-11-23 13:32:40'),(2,1,163,30000.00,'remboursee','114816','3230053b-066a-4cdb-826b-469db51a30c5-8adcf45ca94562ad',0,NULL,'2026-11-23 13:32:33','2026-11-23 13:32:41'),(3,2,165,100000.00,'livree','415629','3ba759f4-1c47-4ea6-8df6-f207e02a1b4c-82e537eea56e37f4',1,'2026-11-23 13:33:53','2026-11-23 13:33:46','2026-11-23 13:33:53'),(4,2,166,30000.00,'remboursee','145937','ad18c921-ea5f-42dd-90c1-a83696f09016-19293185a9630ca3',0,NULL,'2026-11-23 13:33:46','2026-11-23 13:33:55'),(5,3,2,50000.00,'payee','306549','767b9e82-9a44-4d0a-a647-d61402cb82f7-91c65d39840114a1',0,NULL,'2026-11-23 13:41:33','2026-11-23 13:41:33'),(6,4,1,1960000.00,'payee','486231','0e13bfdb-5ab0-47e2-a3d9-332afdab4114-939612d99498ffa3',0,NULL,'2026-11-23 13:53:04','2026-11-23 13:53:04'),(7,5,1,1960000.00,'payee','463880','155e97f8-7a64-4cec-bdfa-19c5c586fb3c-3ae0f809ed80d1a9',0,NULL,'2026-11-23 14:07:35','2026-11-23 14:07:35'),(19,17,1,980000.00,'payee','192656','44015c2d-5a0c-49e1-890f-9349c0314da2-ad19d4738dfa0870',0,NULL,'2026-11-23 15:29:39','2026-11-23 15:29:39'),(17,15,1,1960000.00,'payee','925024','b9866bb9-2612-4f4c-ab3e-3089140a21e2-10b5c115aed4db14',0,NULL,'2026-11-23 14:58:22','2026-11-23 14:58:22'),(16,14,1,1960000.00,'payee','961642','471add5d-ac91-44cd-9d14-19f22639de4d-146169681cd3f24f',0,NULL,'2026-11-23 14:57:21','2026-11-23 14:57:21'),(20,18,1,980000.00,'payee','492167','2fd0edc7-ebd3-4d84-af61-0e04ab9b5aca-1c60832b9d267068',0,NULL,'2026-11-23 15:30:14','2026-11-23 15:30:14'),(21,19,1,980000.00,'payee','154395','d6be0dbd-81b5-4bea-b86b-d4757e0b7129-247bf619922d2d1a',0,NULL,'2026-11-23 15:34:14','2026-11-23 15:34:14'),(22,20,1,30000.00,'payee','776384','072f3582-8aaf-4d72-907e-eb522162cdd8-cb65de179664156f',0,NULL,'2026-11-23 15:49:39','2026-11-23 15:49:39'),(23,21,1,30000.00,'remboursee','646369','4702c2c5-09e6-40aa-8812-3e2246b6eda4-cdbb6c4f79ae0650',0,NULL,'2026-11-23 15:51:17','2026-11-23 16:22:45');
/*!40000 ALTER TABLE `sous_commandes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(90) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telephone` varchar(35) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `adresse` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `genre` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profil` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'client',
  `langue` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fr',
  `solde_en_attente` decimal(15,2) NOT NULL DEFAULT '0.00',
  `solde_disponible` decimal(15,2) NOT NULL DEFAULT '0.00',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=196 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'AMENOUGLO','Francesco','amenouglofrancesco0@gmail.com','+22870756785','Lomé-Baguida','Masculin','photo/1794835865_photo_6afb059909ab8.jpeg','vendeur','fr',0.00,0.00,'2026-11-05 18:00:33','$2y$12$Gf515gNEdXW0LKqWjDlDSe7YUKybycuxDkeLZrWXQUuqz/9hPRX0C','AVudO3zxvtbOcyS9rzqvHmwisrJuxwHT7BLjxJWPFYAMH2nXKRX4vPk8VDsY','2026-11-05 17:59:41','2026-11-23 16:22:45'),(8,'AMENOUGLO','Francesco','amenouglofrancesco0@outlook.com','+22870756785','Tokoin','Masculin','photo/1794349963_photo_6af39b8b81681.jpg','client','fr',0.00,0.00,'2026-11-10 19:46:18','$2y$12$LQNfA7O3T1YinqMzv1Cbie6J2UZcErnhPGecX1iZuz.qi1AUrn3Aq',NULL,'2026-11-10 19:46:18','2026-11-16 19:52:30'),(9,'AMENOUGLO','Francesco','felicioamenouglo042@gmail.com','+22898588034',NULL,NULL,NULL,'client','fr',0.00,0.00,'2026-11-10 19:59:00','$2y$12$HyTpxFwPHIMl/7izA8OyDu8wQCuXzqI6rTTLv3TkTAKWelMvO5SHK',NULL,'2026-11-10 19:59:00','2026-11-10 19:59:00'),(187,'KOUTO','Eric','amenouglofrancesco03@gmail.com','+22964000001','Baguida','Masculin',NULL,'client','fr',0.00,0.00,'2026-11-23 15:21:51','$2y$12$wzWdUJvJdXtJTXdIqO74uOy/KrHn5bdYBjncd3SmTFSTUGDTUtrRC',NULL,'2026-11-23 15:20:34','2026-11-23 15:39:27');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vendeur_payout_methods`
--

DROP TABLE IF EXISTS `vendeur_payout_methods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vendeur_payout_methods` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `type` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_telephone` varchar(35) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nom_titulaire` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rib_iban` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `vendeur_payout_methods_user_id_is_default_index` (`user_id`,`is_default`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vendeur_payout_methods`
--

LOCK TABLES `vendeur_payout_methods` WRITE;
/*!40000 ALTER TABLE `vendeur_payout_methods` DISABLE KEYS */;
/*!40000 ALTER TABLE `vendeur_payout_methods` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `verifications`
--

DROP TABLE IF EXISTS `verifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `verifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `carte` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'En cours',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `verified_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `verifications_user_id_foreign` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `verifications`
--

LOCK TABLES `verifications` WRITE;
/*!40000 ALTER TABLE `verifications` DISABLE KEYS */;
INSERT INTO `verifications` VALUES (1,1,'photo/selfie_1_1793901702_6aecc486c9478.jpeg','carte/carte_1_1793901702_6aecc486ca7bf.jpeg','verifier','2026-11-05 18:01:42','2026-11-05 18:02:50'),(2,2,'photo/selfie_2_1794155564_6af0a42c8ce49.jpg','carte/carte_2_1794155564_6af0a42c8e1eb.jpg','approved','2026-11-08 16:32:44','2026-11-16 13:33:05'),(3,8,'photo/selfie_8_1794341435_6af37a3bcd17d.jpeg','carte/carte_8_1794341435_6af37a3bcd4e5.jpeg','Rejeté','2026-11-10 20:10:35',NULL),(4,8,'photo/selfie_8_1794349368_6af39938ebf3c.jpg','carte/carte_8_1794349368_6af39938ec2b6.jpg','approved','2026-11-10 22:22:48','2026-11-16 19:31:36');
/*!40000 ALTER TABLE `verifications` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_verifications_before_update` BEFORE UPDATE ON `verifications` FOR EACH ROW BEGIN
                IF LOWER(NEW.status) IN ('verifier', 'vérifié', 'verifie', 'approved') AND NEW.verified_at IS NULL THEN
                    SET NEW.verified_at = NOW();
                ELSEIF LOWER(NEW.status) NOT IN ('verifier', 'vérifié', 'verifie', 'approved') THEN
                    SET NEW.verified_at = NULL;
                END IF;
            END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_verifications_after_update` AFTER UPDATE ON `verifications` FOR EACH ROW BEGIN
                IF LOWER(NEW.status) IN ('verifier', 'vérifié', 'verifie', 'approved') THEN
                    UPDATE users SET profil = 'vendeur' WHERE id = NEW.user_id;
                ELSE
                    UPDATE users SET profil = 'client' WHERE id = NEW.user_id;
                END IF;
            END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Dumping routines for database 'epsilon'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-24 12:22:43
