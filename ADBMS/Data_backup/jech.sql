-- MySQL dump 10.13  Distrib 8.0.44, for Win64 (x86_64)
--
-- Host: localhost    Database: carnival_management_Db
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
-- Table structure for table `assignment_ride_operator`
--

DROP TABLE IF EXISTS `assignment_ride_operator`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `assignment_ride_operator` (
  `Assignment_ID` int NOT NULL AUTO_INCREMENT,
  `Ride_Type_Assignment` int NOT NULL,
  `Staff_Assigned_ID` int NOT NULL,
  `Staff_Assigned_Position` int NOT NULL,
  `Staff_Location` int NOT NULL,
  PRIMARY KEY (`Assignment_ID`),
  KEY `Ride_Type_Assignment` (`Ride_Type_Assignment`),
  KEY `Staff_Assigned_ID` (`Staff_Assigned_ID`),
  KEY `Staff_Assigned_Position` (`Staff_Assigned_Position`),
  KEY `Staff_Location` (`Staff_Location`),
  CONSTRAINT `assignment_ride_operator_ibfk_1` FOREIGN KEY (`Ride_Type_Assignment`) REFERENCES `rides_information` (`Ride_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `assignment_ride_operator_ibfk_2` FOREIGN KEY (`Staff_Assigned_ID`) REFERENCES `staff` (`Staff_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `assignment_ride_operator_ibfk_3` FOREIGN KEY (`Staff_Assigned_Position`) REFERENCES `position` (`Position_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `assignment_ride_operator_ibfk_4` FOREIGN KEY (`Staff_Location`) REFERENCES `location` (`Location_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `assignment_ride_operator`
--

LOCK TABLES `assignment_ride_operator` WRITE;
/*!40000 ALTER TABLE `assignment_ride_operator` DISABLE KEYS */;
INSERT INTO `assignment_ride_operator` VALUES (15,17,5,2,1),(16,18,9,3,1),(17,13,13,4,1),(18,14,15,5,1),(19,16,18,6,1),(20,13,6,2,2),(21,14,10,3,2),(22,15,14,4,2),(23,14,16,5,2),(24,16,19,6,2);
/*!40000 ALTER TABLE `assignment_ride_operator` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_information`
--

DROP TABLE IF EXISTS `customer_information`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_information` (
  `Ticket_ID` int NOT NULL AUTO_INCREMENT,
  `Type_of_Ticket` int NOT NULL,
  `Name` varchar(50) NOT NULL,
  `Age` int NOT NULL,
  `Birthdate` date DEFAULT NULL,
  `Purchase_Time` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `Discount_Applied` int DEFAULT '1',
  `Base_Price` decimal(6,2) NOT NULL,
  `Final_Price` decimal(6,2) NOT NULL,
  `Discount_Total` decimal(6,2) NOT NULL,
  PRIMARY KEY (`Ticket_ID`),
  KEY `Type_of_Ticket` (`Type_of_Ticket`),
  KEY `Discount_Applied` (`Discount_Applied`),
  CONSTRAINT `customer_information_ibfk_1` FOREIGN KEY (`Type_of_Ticket`) REFERENCES `ticket_type` (`Ticket_Type_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `customer_information_ibfk_2` FOREIGN KEY (`Discount_Applied`) REFERENCES `discount` (`Discount_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `customer_information_chk_1` CHECK ((`Age` >= 5))
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_information`
--

LOCK TABLES `customer_information` WRITE;
/*!40000 ALTER TABLE `customer_information` DISABLE KEYS */;
INSERT INTO `customer_information` VALUES (1,1,'Jer Zechariah Madriaga',19,'2006-08-28','2026-01-03 05:56:55',2,599.00,479.20,119.80),(2,1,'Johanna Alexa Arboleda',19,'2006-01-24','2026-01-03 08:36:41',2,599.00,479.20,119.80),(3,3,'Lemuel Molina',19,'2003-12-20','2026-01-03 08:36:41',1,1999.00,1999.00,0.00),(4,2,'Princess Katheleen Misa',19,'2004-05-30','2026-01-03 08:40:59',2,999.00,799.20,199.80),(5,3,'Akoocio Jariz Senangelo',15,'2010-12-20','2026-01-03 08:42:06',2,1999.00,1599.20,399.80),(6,2,'Shibuli Gomez',16,'2010-01-07','2026-01-07 06:26:37',4,999.00,0.00,999.00);
/*!40000 ALTER TABLE `customer_information` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = cp850 */ ;
/*!50003 SET character_set_results = cp850 */ ;
/*!50003 SET collation_connection  = cp850_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `set_prices_before_insert` BEFORE INSERT ON `customer_information` FOR EACH ROW BEGIN
    
    SET NEW.Base_Price = (SELECT Price FROM Ticket_Type WHERE Ticket_Type_ID = NEW.Type_of_Ticket);

    
    IF NEW.Birthdate IS NOT NULL
       AND DATE_FORMAT(NEW.Birthdate, '%m-%d') = DATE_FORMAT(NEW.Purchase_Time, '%m-%d') THEN
        SET NEW.Discount_Applied = (SELECT Discount_ID FROM Discount WHERE Discount_Name = 'Birthday');
    END IF;

    
    SET NEW.Final_Price = ROUND(
        NEW.Base_Price * (1 - (SELECT Discount_Percent FROM Discount WHERE Discount_ID = NEW.Discount_Applied)/100),
        2
    );

    
    SET NEW.Discount_Total = NEW.Base_Price - NEW.Final_Price;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `discount`
--

DROP TABLE IF EXISTS `discount`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `discount` (
  `Discount_ID` int NOT NULL AUTO_INCREMENT,
  `Discount_Name` varchar(30) NOT NULL,
  `Discount_Percent` decimal(5,2) NOT NULL,
  PRIMARY KEY (`Discount_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `discount`
--

LOCK TABLES `discount` WRITE;
/*!40000 ALTER TABLE `discount` DISABLE KEYS */;
INSERT INTO `discount` VALUES (1,'None',0.00),(2,'Student',20.00),(3,'Senior',20.00),(4,'Birthday',100.00);
/*!40000 ALTER TABLE `discount` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `food`
--

DROP TABLE IF EXISTS `food`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `food` (
  `Food_ID` int NOT NULL AUTO_INCREMENT,
  `Type_of_Food` varchar(100) NOT NULL,
  `Food_Cost` int NOT NULL,
  PRIMARY KEY (`Food_ID`),
  UNIQUE KEY `Type_of_Food` (`Type_of_Food`),
  CONSTRAINT `food_chk_1` CHECK ((`Food_Cost` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `food`
--

LOCK TABLES `food` WRITE;
/*!40000 ALTER TABLE `food` DISABLE KEYS */;
INSERT INTO `food` VALUES (1,'Fishball',20),(2,'Kikiam',25),(3,'Squidball',30),(4,'Isaw',40),(5,'Betamax',35),(6,'Barbecue',50),(7,'Banana Cue',30),(8,'Camote Cue',30),(9,'Turon',25),(10,'Taho',20),(11,'Cotton Candy',40),(12,'Popcorn',35);
/*!40000 ALTER TABLE `food` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `food_booth`
--

DROP TABLE IF EXISTS `food_booth`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `food_booth` (
  `Food_Booth_ID` int NOT NULL AUTO_INCREMENT,
  `Food_Booth_Name` varchar(90) DEFAULT NULL,
  `Food_Type` int NOT NULL,
  `Food_Booth_Staff` int NOT NULL,
  `Food_Booth_Location` int NOT NULL,
  PRIMARY KEY (`Food_Booth_ID`),
  KEY `Food_Type` (`Food_Type`),
  KEY `Food_Booth_Staff` (`Food_Booth_Staff`),
  KEY `Food_Booth_Location` (`Food_Booth_Location`),
  CONSTRAINT `food_booth_ibfk_1` FOREIGN KEY (`Food_Type`) REFERENCES `food` (`Food_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `food_booth_ibfk_2` FOREIGN KEY (`Food_Booth_Staff`) REFERENCES `staff` (`Staff_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `food_booth_ibfk_3` FOREIGN KEY (`Food_Booth_Location`) REFERENCES `location` (`Location_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `food_booth`
--

LOCK TABLES `food_booth` WRITE;
/*!40000 ALTER TABLE `food_booth` DISABLE KEYS */;
INSERT INTO `food_booth` VALUES (6,'Street Food Stall',1,5,1),(7,'Street Food Stall',2,5,1),(8,'Street Food Stall',3,5,1),(9,'Street Food Stall',4,5,1),(10,'Street Food Stall',5,5,1),(11,'Grilled Food Stall',6,6,4),(12,'Grilled Food Stall',4,6,4),(13,'Grilled Food Stall',5,6,4),(14,'Sweet Food Stall',7,7,2),(15,'Sweet Food Stall',8,7,2),(16,'Sweet Food Stall',9,7,2),(17,'Sweet Food Stall',10,7,2),(18,'Sweet Food Stall',11,7,2),(19,'Sweet Food Stall',12,7,2);
/*!40000 ALTER TABLE `food_booth` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `location`
--

DROP TABLE IF EXISTS `location`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `location` (
  `Location_ID` int NOT NULL AUTO_INCREMENT,
  `Location_Name` varchar(100) NOT NULL,
  PRIMARY KEY (`Location_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `location`
--

LOCK TABLES `location` WRITE;
/*!40000 ALTER TABLE `location` DISABLE KEYS */;
INSERT INTO `location` VALUES (1,'Adventure Zone'),(2,'Family Lane'),(3,'Water Park'),(4,'Thrill Alley');
/*!40000 ALTER TABLE `location` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `position`
--

DROP TABLE IF EXISTS `position`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `position` (
  `Position_ID` int NOT NULL AUTO_INCREMENT,
  `Type_of_Position` varchar(30) NOT NULL,
  PRIMARY KEY (`Position_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `position`
--

LOCK TABLES `position` WRITE;
/*!40000 ALTER TABLE `position` DISABLE KEYS */;
INSERT INTO `position` VALUES (1,'Guard in Entrance'),(2,'Ride Operator'),(3,'Assistant Ride Operator'),(4,'Maintenance Technician'),(5,'Ticket Booth Staff'),(6,'Cleaning Staff'),(7,'Food Stall Vendor');
/*!40000 ALTER TABLE `position` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ride_type`
--

DROP TABLE IF EXISTS `ride_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ride_type` (
  `Type_ID` int NOT NULL AUTO_INCREMENT,
  `Type_of_ride` varchar(50) NOT NULL,
  PRIMARY KEY (`Type_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ride_type`
--

LOCK TABLES `ride_type` WRITE;
/*!40000 ALTER TABLE `ride_type` DISABLE KEYS */;
INSERT INTO `ride_type` VALUES (1,'Thrill Ride'),(2,'Family Ride'),(3,'Water Ride'),(4,'Kids Ride'),(5,'Extreme Ride');
/*!40000 ALTER TABLE `ride_type` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rides_information`
--

DROP TABLE IF EXISTS `rides_information`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rides_information` (
  `Ride_ID` int NOT NULL AUTO_INCREMENT,
  `Ride_Name` varchar(50) NOT NULL,
  `Type` int NOT NULL,
  `Capacity` int NOT NULL,
  `Description` varchar(500) NOT NULL,
  `Location_ID` int DEFAULT NULL,
  PRIMARY KEY (`Ride_ID`),
  KEY `Type` (`Type`),
  CONSTRAINT `rides_information_ibfk_1` FOREIGN KEY (`Type`) REFERENCES `ride_type` (`Type_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rides_information`
--

LOCK TABLES `rides_information` WRITE;
/*!40000 ALTER TABLE `rides_information` DISABLE KEYS */;
INSERT INTO `rides_information` VALUES (11,'Sky Drop',1,20,'Tall drop ride with a sudden free fall',4),(12,'Storm Chaser',1,18,'Fast thrill ride with wind effects',4),(13,'Grand Wheel',2,40,'Large ferris wheel suitable for all ages',2),(14,'River Cruise',2,30,'Relaxing boat ride around the park',2),(15,'Splash Falls',3,24,'Water ride with a big splash ending',3),(16,'Lazy River',3,35,'Gentle floating river ride',3),(17,'Mini Cars',4,12,'Small driving ride designed for children',1),(18,'Kids Carousel',4,20,'Classic merry-go-round for children',1),(19,'Velocity X',5,10,'Extreme speed ride with sharp twists',4),(20,'Xtreme Drop',5,12,'Very high drop ride for thrill seekers',4);
/*!40000 ALTER TABLE `rides_information` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff`
--

DROP TABLE IF EXISTS `staff`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `staff` (
  `Staff_ID` int NOT NULL AUTO_INCREMENT,
  `ID_of_Staff` varchar(8) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Age_of_staff` int NOT NULL,
  `Position_of_Staff` int NOT NULL,
  PRIMARY KEY (`Staff_ID`),
  KEY `Position_of_Staff` (`Position_of_Staff`),
  CONSTRAINT `staff_ibfk_1` FOREIGN KEY (`Position_of_Staff`) REFERENCES `position` (`Position_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff`
--

LOCK TABLES `staff` WRITE;
/*!40000 ALTER TABLE `staff` DISABLE KEYS */;
INSERT INTO `staff` VALUES (1,'G001','Ahmed Rahman',28,1),(2,'G002','Nour Alvi',32,1),(3,'G003','Omar Khalid',25,1),(4,'G004','Salma Noor',30,1),(5,'R001','Jason Miller',26,7),(6,'R002','Hannah Cooper',27,7),(7,'R003','Ethan Brooks',24,7),(8,'R004','Laura Bennett',29,2),(9,'R005','Michael Turner',31,2),(10,'A001','Kevin Brooks',22,3),(11,'A002','Lina Santos',23,3),(12,'A003','Ryan Patel',24,3),(13,'A004','Sophia Nguyen',25,3),(14,'M001','Robert Hayes',35,4),(15,'M002','Daniel Foster',38,4),(16,'T001','Maya Collins',29,5),(17,'T002','Aisha Karim',27,5),(18,'T003','Ben Walker',26,5),(19,'C001','Jose Ramirez',33,6),(20,'C002','Fatima Iqbal',28,6),(21,'C003','Lucas Moreno',30,6);
/*!40000 ALTER TABLE `staff` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ticket_type`
--

DROP TABLE IF EXISTS `ticket_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ticket_type` (
  `Ticket_Type_ID` int NOT NULL AUTO_INCREMENT,
  `Type_of_Ticket` varchar(25) NOT NULL,
  `Price` decimal(6,2) NOT NULL,
  PRIMARY KEY (`Ticket_Type_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ticket_type`
--

LOCK TABLES `ticket_type` WRITE;
/*!40000 ALTER TABLE `ticket_type` DISABLE KEYS */;
INSERT INTO `ticket_type` VALUES (1,'Basic Pass',599.00),(2,'ExpressDay Pass',999.00),(3,'VIP Pass',1999.00);
/*!40000 ALTER TABLE `ticket_type` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-02-08 21:06:59
