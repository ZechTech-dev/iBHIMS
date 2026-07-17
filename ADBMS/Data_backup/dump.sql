-- MySQL dump 10.13  Distrib 8.0.44, for Win64 (x86_64)
--
-- Host: localhost    Database: simple_db
-- ------------------------------------------------------
-- Server version	8.0.44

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
-- Table structure for table `neknek`
--

DROP TABLE IF EXISTS `neknek`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `neknek` (
  `Staff_ID` int NOT NULL AUTO_INCREMENT,
  `ID_of_Staff` varchar(8) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Age_of_staff` int NOT NULL,
  `Position_of_Staff` int NOT NULL,
  PRIMARY KEY (`Staff_ID`),
  KEY `Position_of_Staff` (`Position_of_Staff`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `neknek`
--

LOCK TABLES `neknek` WRITE;
/*!40000 ALTER TABLE `neknek` DISABLE KEYS */;
INSERT INTO `neknek` VALUES (1,'G001','Ahmed Rahman',28,1),(2,'G002','Nour Alvi',32,1),(3,'G003','Omar Khalid',25,1),(4,'G004','Salma Noor',30,1),(5,'R001','Jason Miller',26,7),(6,'R002','Hannah Cooper',27,7),(7,'R003','Ethan Brooks',24,7),(8,'R004','Laura Bennett',29,2),(9,'R005','Michael Turner',31,2),(10,'A001','Kevin Brooks',22,3),(11,'A002','Lina Santos',23,3),(12,'A003','Ryan Patel',24,3),(13,'A004','Sophia Nguyen',25,3),(14,'M001','Robert Hayes',35,4),(15,'M002','Daniel Foster',38,4),(16,'T001','Maya Collins',29,5),(17,'T002','Aisha Karim',27,5),(18,'T003','Ben Walker',26,5),(19,'C001','Jose Ramirez',33,6),(20,'C002','Fatima Iqbal',28,6),(21,'C003','Lucas Moreno',30,6);
/*!40000 ALTER TABLE `neknek` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `single_column_table`
--

DROP TABLE IF EXISTS `single_column_table`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `single_column_table` (
  `id` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `single_column_table`
--

LOCK TABLES `single_column_table` WRITE;
/*!40000 ALTER TABLE `single_column_table` DISABLE KEYS */;
INSERT INTO `single_column_table` VALUES (0),(1),(2),(4),(5),(123),(2222),(123213123);
/*!40000 ALTER TABLE `single_column_table` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-02-09  4:13:29
