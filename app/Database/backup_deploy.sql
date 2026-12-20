-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: cepre_unac_virtual
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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
-- Table structure for table `areas_curriculares`
--

DROP TABLE IF EXISTS `areas_curriculares`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `areas_curriculares` (
  `id_area` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  PRIMARY KEY (`id_area`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `areas_curriculares`
--

LOCK TABLES `areas_curriculares` WRITE;
/*!40000 ALTER TABLE `areas_curriculares` DISABLE KEYS */;
INSERT INTO `areas_curriculares` VALUES (1,'Aptitud Académica'),(3,'Ciencias'),(4,'Letras y Humanidades'),(2,'Matemática');
/*!40000 ALTER TABLE `areas_curriculares` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `asignaciones`
--

DROP TABLE IF EXISTS `asignaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `asignaciones` (
  `id_asignacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_aula` int(11) NOT NULL,
  `id_curso` int(11) NOT NULL,
  `id_docente` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_asignacion`),
  UNIQUE KEY `uk_aula_curso` (`id_aula`,`id_curso`),
  KEY `fk_asig_curso` (`id_curso`),
  KEY `fk_asig_docente` (`id_docente`),
  CONSTRAINT `fk_asig_aula` FOREIGN KEY (`id_aula`) REFERENCES `aulas` (`id_aula`) ON DELETE CASCADE,
  CONSTRAINT `fk_asig_curso` FOREIGN KEY (`id_curso`) REFERENCES `cursos` (`id_curso`),
  CONSTRAINT `fk_asig_docente` FOREIGN KEY (`id_docente`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=209 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `asignaciones`
--

LOCK TABLES `asignaciones` WRITE;
/*!40000 ALTER TABLE `asignaciones` DISABLE KEYS */;
INSERT INTO `asignaciones` VALUES (1,1,1,6),(2,1,2,7),(3,1,3,8),(4,1,4,9),(5,1,5,10),(6,1,6,11),(7,1,7,12),(8,1,8,13),(9,1,9,2),(10,1,10,14),(11,1,11,15),(12,1,12,16),(13,1,13,17),(14,1,14,18),(16,2,1,6),(17,2,2,7),(18,2,3,8),(19,2,4,9),(20,2,5,10),(21,2,6,11),(22,2,7,12),(23,2,8,13),(24,2,9,2),(25,2,10,14),(26,2,11,15),(27,2,12,16),(28,2,13,17),(29,2,14,18),(30,3,1,6),(31,3,2,7),(32,3,3,8),(33,3,4,9),(34,3,5,10),(35,3,6,11),(36,3,7,12),(37,3,8,13),(38,3,9,2),(39,3,10,14),(40,3,11,15),(41,3,12,16),(42,3,13,17),(43,3,14,18),(45,4,1,6),(46,4,2,7),(47,4,3,8),(48,4,4,9),(49,4,5,10),(50,4,6,11),(51,4,7,12),(52,4,8,13),(53,4,9,2),(54,4,10,14),(55,4,11,15),(56,4,12,16),(57,4,13,17),(58,4,14,18),(60,5,1,6),(61,5,2,7),(62,5,3,8),(63,5,4,9),(64,5,5,10),(65,5,6,11),(66,5,7,12),(67,5,8,13),(68,5,9,2),(69,5,10,14),(70,5,11,15),(71,5,12,16),(72,5,13,17),(73,5,14,18),(75,6,1,6),(76,6,2,7),(77,6,3,8),(78,6,4,9),(79,6,5,10),(80,6,6,11),(81,6,7,12),(82,6,8,13),(83,6,9,2),(84,6,10,14),(85,6,11,15),(86,6,12,16),(87,6,13,17),(88,6,14,18),(90,7,1,6),(91,7,2,7),(92,7,3,8),(93,7,4,9),(94,7,5,10),(95,7,6,11),(96,7,7,12),(97,7,8,13),(98,7,9,2),(99,7,10,14),(100,7,11,15),(101,7,12,16),(102,7,13,17),(103,7,14,18),(105,8,1,6),(106,8,2,7),(107,8,3,8),(108,8,4,9),(109,8,5,10),(110,8,6,11),(111,8,7,12),(112,8,8,13),(113,8,9,2),(114,8,10,14),(115,8,11,15),(116,8,12,16),(117,8,13,17),(118,8,14,18),(120,9,1,6),(121,9,2,7),(122,9,3,8),(123,9,4,9),(124,9,5,10),(125,9,6,11),(126,9,7,12),(127,9,8,13),(128,9,9,2),(129,9,10,14),(130,9,11,15),(131,9,12,16),(132,9,13,17),(133,9,14,18),(135,10,1,6),(136,10,2,7),(137,10,3,8),(138,10,4,9),(139,10,5,10),(140,10,6,11),(141,10,7,12),(142,10,8,13),(143,10,9,2),(144,10,10,14),(145,10,11,15),(146,10,12,16),(147,10,13,17),(148,10,14,18),(150,11,1,6),(151,11,2,7),(152,11,3,8),(153,11,4,9),(154,11,5,10),(155,11,6,11),(156,11,7,12),(157,11,8,13),(158,11,9,2),(159,11,10,14),(160,11,11,15),(161,11,12,16),(162,11,13,17),(163,11,14,18),(165,12,1,6),(166,12,2,7),(167,12,3,8),(168,12,4,9),(169,12,5,10),(170,12,6,11),(171,12,7,12),(172,12,8,13),(173,12,9,2),(174,12,10,14),(175,12,11,15),(176,12,12,16),(177,12,13,17),(178,12,14,18),(180,13,1,6),(181,13,2,7),(182,13,3,8),(183,13,4,9),(184,13,5,10),(185,13,6,11),(186,13,7,12),(187,13,8,13),(188,13,9,2),(189,13,10,14),(190,13,11,15),(191,13,12,16),(192,13,13,17),(193,13,14,18),(195,14,1,6),(196,14,2,7),(197,14,3,8),(198,14,4,9),(199,14,5,10),(200,14,6,11),(201,14,7,12),(202,14,8,13),(203,14,9,2),(204,14,10,14),(205,14,11,15),(206,14,12,16),(207,14,13,17),(208,14,14,18);
/*!40000 ALTER TABLE `asignaciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `asistencias_aula`
--

DROP TABLE IF EXISTS `asistencias_aula`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `asistencias_aula` (
  `id_asistencia` int(11) NOT NULL AUTO_INCREMENT,
  `id_aula` int(11) NOT NULL,
  `id_asignacion` int(11) NOT NULL,
  `id_estudiante` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `hora_registro` time NOT NULL,
  `latitud` decimal(10,7) DEFAULT NULL,
  `longitud` decimal(10,7) DEFAULT NULL,
  `metodo` enum('QR_GPS','PIN','MANUAL') NOT NULL DEFAULT 'QR_GPS',
  PRIMARY KEY (`id_asistencia`),
  UNIQUE KEY `uq_asistencia_diaria` (`id_asignacion`,`id_estudiante`,`fecha`),
  KEY `idx_asist_aula_fecha` (`id_aula`,`fecha`),
  KEY `fk_asist_estudiante` (`id_estudiante`),
  CONSTRAINT `fk_asist_asignacion` FOREIGN KEY (`id_asignacion`) REFERENCES `asignaciones` (`id_asignacion`) ON DELETE CASCADE,
  CONSTRAINT `fk_asist_aula` FOREIGN KEY (`id_aula`) REFERENCES `aulas` (`id_aula`) ON DELETE CASCADE,
  CONSTRAINT `fk_asist_estudiante` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `asistencias_aula`
--

LOCK TABLES `asistencias_aula` WRITE;
/*!40000 ALTER TABLE `asistencias_aula` DISABLE KEYS */;
INSERT INTO `asistencias_aula` VALUES (4,12,173,43,'2026-12-07','03:02:29',NULL,NULL,'MANUAL'),(5,2,24,47,'2026-12-07','03:02:49',NULL,NULL,'MANUAL'),(16,1,1,4,'2026-12-12','02:19:06',NULL,NULL,'MANUAL');
/*!40000 ALTER TABLE `asistencias_aula` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `aulas`
--

DROP TABLE IF EXISTS `aulas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `aulas` (
  `id_aula` int(11) NOT NULL AUTO_INCREMENT,
  `id_ciclo` int(11) NOT NULL,
  `id_sede` int(11) NOT NULL DEFAULT 1,
  `id_grupo` int(11) DEFAULT NULL,
  `id_bloque` int(11) NOT NULL,
  `id_aula_fisica` int(11) DEFAULT NULL,
  `nombre` varchar(50) NOT NULL,
  `turno` enum('Mañana','Tarde') NOT NULL,
  `modalidad` enum('Presencial','Virtual') NOT NULL DEFAULT 'Presencial',
  `capacidad` int(11) DEFAULT 45,
  `url_meet` varchar(255) DEFAULT NULL,
  `token_qr` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id_aula`),
  UNIQUE KEY `uq_ciclo_fisica_turno` (`id_ciclo`,`id_aula_fisica`,`turno`),
  UNIQUE KEY `uq_aulas_token_qr` (`token_qr`),
  KEY `fk_aulas_ciclo` (`id_ciclo`),
  KEY `fk_aulas_bloque` (`id_bloque`),
  KEY `fk_aulas_aula_fisica` (`id_aula_fisica`),
  KEY `fk_aulas_grupo` (`id_grupo`),
  KEY `fk_aulas_sede` (`id_sede`),
  CONSTRAINT `fk_aulas_aula_fisica` FOREIGN KEY (`id_aula_fisica`) REFERENCES `aulas_fisicas` (`id_aula_fisica`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_aulas_bloque` FOREIGN KEY (`id_bloque`) REFERENCES `bloques_academicos` (`id_bloque`),
  CONSTRAINT `fk_aulas_ciclo` FOREIGN KEY (`id_ciclo`) REFERENCES `ciclos` (`id_ciclo`),
  CONSTRAINT `fk_aulas_grupo` FOREIGN KEY (`id_grupo`) REFERENCES `grupos_ciclo` (`id_grupo`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_aulas_sede` FOREIGN KEY (`id_sede`) REFERENCES `sedes` (`id_sede`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `aulas`
--

LOCK TABLES `aulas` WRITE;
/*!40000 ALTER TABLE `aulas` DISABLE KEYS */;
INSERT INTO `aulas` VALUES (1,1,1,1,1,1,'Aula 101','Mañana','Presencial',40,NULL,'931e6af1c664aa83ed87b99a'),(2,1,1,1,2,2,'Aula 102','Mañana','Presencial',40,NULL,'25d4c03289dfbb4ffe796f13'),(3,1,1,1,1,3,'Aula 103','Mañana','Presencial',40,NULL,'40be496f77f83d5e69a5870b'),(4,1,1,1,3,4,'Aula 104','Mañana','Presencial',40,NULL,'0564cc9511a9b097e05e6968'),(5,1,1,4,1,9,'Aula 201','Mañana','Presencial',40,NULL,'1d866f54e08907e2d265c514'),(6,1,1,4,2,10,'Aula 202','Mañana','Presencial',40,NULL,'80eef79e6a697c8d54a61984'),(7,1,1,4,3,11,'Aula 203','Mañana','Presencial',40,NULL,'2e982d6441bed20d795be410'),(8,1,1,5,1,17,'Aula 301','Mañana','Presencial',40,NULL,'7d9b5f164f05c18a5c8e393f'),(9,2,1,2,1,1,'Aula 101','Tarde','Presencial',40,NULL,'6b448a0fef6e9cbb5c43f17a'),(10,2,1,2,2,2,'Aula 102','Tarde','Presencial',40,NULL,'a3b4e5ef0dd9bccbe46f2d4e'),(11,2,1,2,3,4,'Aula 104','Tarde','Presencial',40,NULL,'9ca5f11876c5810f54ec3bdf'),(12,3,1,3,1,NULL,'Sala Virtual 01','Mañana','Virtual',80,'https://meet.google.com/unac-blq1-man','a6433d4b3850b6b63a373107'),(13,3,1,3,2,NULL,'Sala Virtual 02','Mañana','Virtual',80,'https://meet.google.com/unac-blq2-man','cf646c7e7c6b29abeb596960'),(14,3,1,3,3,NULL,'Sala Virtual 03','Tarde','Virtual',80,'https://meet.google.com/unac-blq3-tar','e56a6120ad54994a1b3da575');
/*!40000 ALTER TABLE `aulas` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
DELIMITER ;;
/*!50003 CREATE*/  /*!50003 TRIGGER `trg_crear_asignaciones_aula` AFTER INSERT ON `aulas` FOR EACH ROW BEGIN
    INSERT INTO asignaciones (id_aula, id_curso, id_docente)
    SELECT NEW.id_aula, id_curso, NULL
    FROM cursos;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `aulas_fisicas`
--

DROP TABLE IF EXISTS `aulas_fisicas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `aulas_fisicas` (
  `id_aula_fisica` int(11) NOT NULL AUTO_INCREMENT,
  `id_sede` int(11) NOT NULL DEFAULT 1,
  `piso` tinyint(4) NOT NULL,
  `numero_aula` tinyint(4) NOT NULL,
  `codigo` varchar(10) NOT NULL,
  `capacidad_estandar` int(11) NOT NULL DEFAULT 40,
  `dependencia` enum('CEPRE','CIUNAC','COMPARTIDA','ADMINISTRATIVO') NOT NULL DEFAULT 'CEPRE',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_aula_fisica`),
  UNIQUE KEY `uq_codigo_aula_fisica` (`codigo`),
  UNIQUE KEY `uq_piso_numero` (`piso`,`numero_aula`),
  KEY `fk_aulas_fisicas_sede` (`id_sede`),
  CONSTRAINT `fk_aulas_fisicas_sede` FOREIGN KEY (`id_sede`) REFERENCES `sedes` (`id_sede`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `aulas_fisicas`
--

LOCK TABLES `aulas_fisicas` WRITE;
/*!40000 ALTER TABLE `aulas_fisicas` DISABLE KEYS */;
INSERT INTO `aulas_fisicas` VALUES (1,1,1,1,'101',50,'CEPRE',1),(2,1,1,2,'102',50,'CEPRE',1),(3,1,1,3,'103',50,'CEPRE',1),(4,1,1,4,'104',50,'CEPRE',1),(5,1,1,5,'105',50,'CEPRE',1),(6,1,1,6,'106',50,'CEPRE',1),(7,1,1,7,'107',50,'ADMINISTRATIVO',1),(8,1,1,8,'108',50,'ADMINISTRATIVO',1),(9,1,2,1,'201',50,'CEPRE',1),(10,1,2,2,'202',50,'CEPRE',1),(11,1,2,3,'203',50,'CEPRE',1),(12,1,2,4,'204',50,'CEPRE',1),(13,1,2,5,'205',50,'CEPRE',1),(14,1,2,6,'206',50,'CEPRE',1),(15,1,2,7,'207',50,'CEPRE',1),(16,1,2,8,'208',50,'CEPRE',1),(17,1,3,1,'301',50,'CEPRE',1),(18,1,3,2,'302',50,'CEPRE',1),(19,1,3,3,'303',50,'CEPRE',1),(20,1,3,4,'304',50,'CEPRE',1),(21,1,3,5,'305',50,'CEPRE',1),(22,1,3,6,'306',50,'CEPRE',1),(23,1,3,7,'307',50,'CEPRE',1),(24,1,3,8,'308',50,'CEPRE',1),(25,1,4,1,'401',40,'COMPARTIDA',1),(26,1,4,2,'402',40,'COMPARTIDA',1),(27,1,4,3,'403',40,'COMPARTIDA',1),(28,1,4,4,'404',40,'COMPARTIDA',1),(29,1,4,5,'405',40,'COMPARTIDA',1),(30,1,4,6,'406',40,'COMPARTIDA',1),(31,1,4,7,'407',40,'COMPARTIDA',1),(32,1,4,8,'408',40,'COMPARTIDA',1),(33,1,5,1,'501',40,'CIUNAC',1),(34,1,5,2,'502',40,'CIUNAC',1),(35,1,5,3,'503',40,'CIUNAC',1),(36,1,5,4,'504',40,'CIUNAC',1),(37,1,5,5,'505',40,'CIUNAC',1),(38,1,5,6,'506',40,'CIUNAC',1),(39,1,5,7,'507',40,'CIUNAC',1),(40,1,5,8,'508',40,'CIUNAC',1);
/*!40000 ALTER TABLE `aulas_fisicas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bloques_academicos`
--

DROP TABLE IF EXISTS `bloques_academicos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bloques_academicos` (
  `id_bloque` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_bloque`),
  UNIQUE KEY `codigo` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bloques_academicos`
--

LOCK TABLES `bloques_academicos` WRITE;
/*!40000 ALTER TABLE `bloques_academicos` DISABLE KEYS */;
INSERT INTO `bloques_academicos` VALUES (1,'BLOQUE_I','Bloque I: Ciencias e Ingeniería','Ingeniería de Sistemas, Industrial, Electrónica, Eléctrica, Mecánica, Química, Ambiental, Pesquera, Alimentos, Física, Matemática'),(2,'BLOQUE_II','Bloque II: Ciencias Empresariales','Administración, Contabilidad, Economía'),(3,'BLOQUE_III','Bloque III: Ciencias de la Salud y Educación','Enfermería, Educación Física, Psicología, Educación Inicial');
/*!40000 ALTER TABLE `bloques_academicos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `carreras_referenciales`
--

DROP TABLE IF EXISTS `carreras_referenciales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `carreras_referenciales` (
  `id_carrera` int(11) NOT NULL AUTO_INCREMENT,
  `id_bloque` int(11) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `puntaje_minimo_historico` decimal(6,2) NOT NULL DEFAULT 0.00,
  `puntaje_referencial` decimal(6,2) NOT NULL DEFAULT 0.00,
  `puntaje_minimo_general` decimal(6,2) NOT NULL DEFAULT 0.00,
  `puntaje_referencial_general` decimal(6,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_carrera`),
  KEY `fk_carreras_bloque` (`id_bloque`),
  CONSTRAINT `fk_carreras_bloque` FOREIGN KEY (`id_bloque`) REFERENCES `bloques_academicos` (`id_bloque`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `carreras_referenciales`
--

LOCK TABLES `carreras_referenciales` WRITE;
/*!40000 ALTER TABLE `carreras_referenciales` DISABLE KEYS */;
INSERT INTO `carreras_referenciales` VALUES (1,1,'Ingeniería de Sistemas',30.92,35.92,31.33,36.33),(2,1,'Ingeniería Industrial',30.51,35.51,28.47,33.47),(3,1,'Ingeniería Electrónica',21.37,26.37,25.02,30.02),(4,2,'Contabilidad',30.89,35.89,29.04,34.04),(5,2,'Administración',31.52,36.52,29.61,34.61),(6,2,'Economía',31.38,36.38,30.80,35.80),(7,3,'Enfermería',26.38,31.38,32.01,37.01),(8,1,'Física',2.87,10.00,19.77,24.77),(9,1,'Matemática',6.30,10.00,20.18,25.18),(10,1,'Ingeniería de Alimentos',16.83,20.00,22.11,27.11),(11,1,'Ingeniería Pesquera',14.11,20.00,24.19,29.19),(12,1,'Ingeniería en Energía',12.99,20.00,23.44,28.44),(13,1,'Ingeniería Mecánica',22.68,27.68,26.94,31.94),(14,1,'Ingeniería Eléctrica',21.03,26.03,22.43,27.43),(15,1,'Ingeniería Química',16.61,20.00,23.36,28.36),(16,1,'Ingeniería Ambiental y de Recursos Naturales',20.47,25.47,24.19,29.19),(17,3,'Educación Física',19.01,24.01,22.87,27.87),(18,3,'Psicología',26.38,31.38,32.01,37.01),(19,3,'Educación Inicial',26.38,31.38,32.01,37.01);
/*!40000 ALTER TABLE `carreras_referenciales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ciclos`
--

DROP TABLE IF EXISTS `ciclos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ciclos` (
  `id_ciclo` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `tipo` enum('Regular','Reforzamiento','Intensivo') NOT NULL DEFAULT 'Regular',
  `duracion_semanas` tinyint(4) NOT NULL DEFAULT 16,
  `ingreso_directo` tinyint(1) NOT NULL DEFAULT 1,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_ciclo`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ciclos`
--

LOCK TABLES `ciclos` WRITE;
/*!40000 ALTER TABLE `ciclos` DISABLE KEYS */;
INSERT INTO `ciclos` VALUES (1,'Ciclo Regular 2026-II','Regular',16,1,'2026-09-01','2026-12-20',1),(2,'Ciclo Repaso 2026-II','Reforzamiento',6,0,'2026-11-02','2026-12-14',1),(3,'Ciclo Virtual 2026-II','Regular',16,1,'2026-09-01','2026-12-20',1);
/*!40000 ALTER TABLE `ciclos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `comunicados_globales`
--

DROP TABLE IF EXISTS `comunicados_globales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `comunicados_globales` (
  `id_comunicado` int(11) NOT NULL AUTO_INCREMENT,
  `titulo` varchar(150) NOT NULL,
  `mensaje` text NOT NULL,
  `tipo` enum('informativo','urgente','examen') DEFAULT 'informativo',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_comunicado`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comunicados_globales`
--

LOCK TABLES `comunicados_globales` WRITE;
/*!40000 ALTER TABLE `comunicados_globales` DISABLE KEYS */;
INSERT INTO `comunicados_globales` VALUES (1,'Inicio Ciclo Regular 2026-II (16 semanas)','Las clases presenciales en los pisos 1 al 5 inician a las 08:00 a.m. Recreo de 11:00 a 11:30 a.m.','informativo',1,'2026-12-06 21:04:36'),(2,'Ciclo Repaso Tarde (6 semanas)','Horario de reforzamiento de 15:00 a 20:00 p.m. (módulos de 90 minutos) en aulas del Piso 1.','informativo',1,'2026-12-06 21:04:36'),(3,'Modalidad Virtual (Google Meet)','Los estudiantes del Ciclo Virtual deben ingresar mediante el enlace Meet publicado en su aula.','informativo',1,'2026-12-06 21:04:36');
/*!40000 ALTER TABLE `comunicados_globales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cursos`
--

DROP TABLE IF EXISTS `cursos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cursos` (
  `id_curso` int(11) NOT NULL AUTO_INCREMENT,
  `id_area` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `icono_css` varchar(50) DEFAULT 'bi-book',
  `color_hex` varchar(7) DEFAULT '#0d6efd',
  PRIMARY KEY (`id_curso`),
  UNIQUE KEY `nombre` (`nombre`),
  KEY `fk_cursos_area` (`id_area`),
  CONSTRAINT `fk_cursos_area` FOREIGN KEY (`id_area`) REFERENCES `areas_curriculares` (`id_area`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cursos`
--

LOCK TABLES `cursos` WRITE;
/*!40000 ALTER TABLE `cursos` DISABLE KEYS */;
INSERT INTO `cursos` VALUES (1,1,'Aptitud Lógico Matemática','bi-cpu','#6f42c1'),(2,1,'Aptitud para la Comunicación Verbal y Escrita','bi-chat-quote','#6610f2'),(3,1,'Aptitud para la Comunicación de Valores','bi-heart-pulse','#d63384'),(4,2,'Aritmética','bi-123','#0d6efd'),(5,2,'Álgebra','bi-x-diamond','#0a58ca'),(6,2,'Geometría','bi-triangle','#3d8bfd'),(7,2,'Trigonometría','bi-compass','#084298'),(8,2,'Estadística','bi-bar-chart-line','#6ea8fe'),(9,3,'Física','bi-lightning-charge','#198754'),(10,3,'Química','bi-droplet-half','#20c997'),(11,3,'Biología','bi-virus','#146c43'),(12,4,'Lenguaje / Comunicación','bi-journal-text','#fd7e14'),(13,4,'Historia y Geografía','bi-globe-americas','#dc3545'),(14,4,'Economía','bi-cash-coin','#ffc107');
/*!40000 ALTER TABLE `cursos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `evaluaciones_sumativas`
--

DROP TABLE IF EXISTS `evaluaciones_sumativas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evaluaciones_sumativas` (
  `id_sumativo` int(11) NOT NULL AUTO_INCREMENT,
  `id_ciclo` int(11) NOT NULL,
  `id_grupo` int(11) DEFAULT NULL,
  `numero_examen` tinyint(4) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `peso_porcentaje` decimal(5,2) NOT NULL,
  `fecha_examen` date NOT NULL,
  `entidad_responsable` enum('CEPRE','ADMISION') NOT NULL DEFAULT 'CEPRE',
  `publicado` tinyint(1) NOT NULL DEFAULT 0,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_sumativo`),
  KEY `idx_sumativo_ciclo` (`id_ciclo`),
  KEY `idx_sumativo_grupo` (`id_grupo`),
  CONSTRAINT `fk_sumativos_ciclo` FOREIGN KEY (`id_ciclo`) REFERENCES `ciclos` (`id_ciclo`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sumativos_grupo` FOREIGN KEY (`id_grupo`) REFERENCES `grupos_ciclo` (`id_grupo`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `evaluaciones_sumativas`
--

LOCK TABLES `evaluaciones_sumativas` WRITE;
/*!40000 ALTER TABLE `evaluaciones_sumativas` DISABLE KEYS */;
INSERT INTO `evaluaciones_sumativas` VALUES (1,1,NULL,1,'1er Examen Sumativo Mensual (Sem. 4)',10.00,'2026-09-27','CEPRE',1,'2026-12-07 00:15:43'),(2,1,NULL,2,'2do Examen Sumativo Mensual (Sem. 8)',20.00,'2026-10-25','CEPRE',1,'2026-12-07 00:15:43'),(3,1,NULL,3,'3er Examen Sumativo Mensual (Sem. 12)',30.00,'2026-11-22','CEPRE',1,'2026-12-07 00:15:43');
/*!40000 ALTER TABLE `evaluaciones_sumativas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `examen_alternativas`
--

DROP TABLE IF EXISTS `examen_alternativas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `examen_alternativas` (
  `id_alternativa` int(11) NOT NULL AUTO_INCREMENT,
  `id_pregunta` int(11) NOT NULL,
  `letra` char(1) NOT NULL,
  `texto` text NOT NULL,
  `es_correcta` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_alternativa`),
  KEY `fk_alt_pregunta` (`id_pregunta`),
  CONSTRAINT `fk_alt_pregunta` FOREIGN KEY (`id_pregunta`) REFERENCES `examen_preguntas` (`id_pregunta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `examen_alternativas`
--

LOCK TABLES `examen_alternativas` WRITE;
/*!40000 ALTER TABLE `examen_alternativas` DISABLE KEYS */;
/*!40000 ALTER TABLE `examen_alternativas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `examen_preguntas`
--

DROP TABLE IF EXISTS `examen_preguntas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `examen_preguntas` (
  `id_pregunta` int(11) NOT NULL AUTO_INCREMENT,
  `id_examen` int(11) NOT NULL,
  `enunciado` text NOT NULL,
  `imagen_ruta` varchar(255) DEFAULT NULL,
  `solucion_texto` text DEFAULT NULL,
  `orden` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_pregunta`),
  KEY `fk_preg_examen` (`id_examen`),
  CONSTRAINT `fk_preg_examen` FOREIGN KEY (`id_examen`) REFERENCES `examenes` (`id_examen`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `examen_preguntas`
--

LOCK TABLES `examen_preguntas` WRITE;
/*!40000 ALTER TABLE `examen_preguntas` DISABLE KEYS */;
/*!40000 ALTER TABLE `examen_preguntas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `examenes`
--

DROP TABLE IF EXISTS `examenes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `examenes` (
  `id_examen` int(11) NOT NULL AUTO_INCREMENT,
  `id_asignacion` int(11) NOT NULL,
  `numero_semana` tinyint(4) NOT NULL,
  `titulo` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `duracion_minutos` int(11) NOT NULL DEFAULT 30,
  `puntos_por_pregunta` decimal(5,2) NOT NULL DEFAULT 2.00,
  `puntos_en_contra` decimal(5,2) NOT NULL DEFAULT 0.00,
  `es_externo` tinyint(1) NOT NULL DEFAULT 0,
  `url_externa` varchar(255) DEFAULT NULL,
  `fecha_inicio` datetime DEFAULT NULL,
  `fecha_cierre` datetime DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_examen`),
  KEY `fk_exam_asignacion` (`id_asignacion`),
  CONSTRAINT `fk_exam_asignacion` FOREIGN KEY (`id_asignacion`) REFERENCES `asignaciones` (`id_asignacion`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `examenes`
--

LOCK TABLES `examenes` WRITE;
/*!40000 ALTER TABLE `examenes` DISABLE KEYS */;
/*!40000 ALTER TABLE `examenes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `foro_dudas`
--

DROP TABLE IF EXISTS `foro_dudas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `foro_dudas` (
  `id_duda` int(11) NOT NULL AUTO_INCREMENT,
  `id_contenido` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `consulta` text NOT NULL,
  `imagen_problema` varchar(255) DEFAULT NULL,
  `resuelto` tinyint(1) NOT NULL DEFAULT 0,
  `creado_en` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_duda`),
  KEY `fk_duda_contenido` (`id_contenido`),
  KEY `fk_duda_usuario` (`id_usuario`),
  CONSTRAINT `fk_duda_contenido` FOREIGN KEY (`id_contenido`) REFERENCES `semanas_contenido` (`id_contenido`) ON DELETE CASCADE,
  CONSTRAINT `fk_duda_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `foro_dudas`
--

LOCK TABLES `foro_dudas` WRITE;
/*!40000 ALTER TABLE `foro_dudas` DISABLE KEYS */;
INSERT INTO `foro_dudas` VALUES (1,1,3,'Buenas noches compañeros tengo una duda, no me sale el ejercicio numero dos quisiera saber si es que tiene solución.','uploads/foro/1796430557_2965eb637dd75a7f009f.png',1,'2026-12-04 19:29:17'),(2,1,3,'tu poto',NULL,0,'2026-12-11 21:35:32');
/*!40000 ALTER TABLE `foro_dudas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `foro_respuestas`
--

DROP TABLE IF EXISTS `foro_respuestas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `foro_respuestas` (
  `id_respuesta` int(11) NOT NULL AUTO_INCREMENT,
  `id_duda` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `respuesta` text NOT NULL,
  `imagen_solucion` varchar(255) DEFAULT NULL,
  `es_solucion_oficial` tinyint(1) NOT NULL DEFAULT 0,
  `creado_en` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_respuesta`),
  KEY `fk_resp_duda` (`id_duda`),
  KEY `fk_resp_usuario` (`id_usuario`),
  CONSTRAINT `fk_resp_duda` FOREIGN KEY (`id_duda`) REFERENCES `foro_dudas` (`id_duda`) ON DELETE CASCADE,
  CONSTRAINT `fk_resp_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `foro_respuestas`
--

LOCK TABLES `foro_respuestas` WRITE;
/*!40000 ALTER TABLE `foro_respuestas` DISABLE KEYS */;
INSERT INTO `foro_respuestas` VALUES (1,1,2,'claro estimado ahi sale 2.5. aqui envio la respuesta.','uploads/foro/1796430768_b63852627450daab938d.png',1,'2026-12-04 19:32:49');
/*!40000 ALTER TABLE `foro_respuestas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `grupos_ciclo`
--

DROP TABLE IF EXISTS `grupos_ciclo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `grupos_ciclo` (
  `id_grupo` int(11) NOT NULL AUTO_INCREMENT,
  `id_ciclo` int(11) NOT NULL,
  `nombre` varchar(40) NOT NULL,
  `fecha_inicio` date NOT NULL,
  `semana_actual` tinyint(4) NOT NULL DEFAULT 1,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_grupo`),
  KEY `idx_grupo_ciclo` (`id_ciclo`),
  CONSTRAINT `fk_grupos_ciclo` FOREIGN KEY (`id_ciclo`) REFERENCES `ciclos` (`id_ciclo`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `grupos_ciclo`
--

LOCK TABLES `grupos_ciclo` WRITE;
/*!40000 ALTER TABLE `grupos_ciclo` DISABLE KEYS */;
INSERT INTO `grupos_ciclo` VALUES (1,1,'Grupo I','2026-09-01',8,1),(2,2,'Grupo I','2026-11-02',8,1),(3,3,'Grupo I','2026-09-01',8,1),(4,1,'Grupo II','2026-09-22',5,1),(5,1,'Grupo III','2026-10-13',2,1);
/*!40000 ALTER TABLE `grupos_ciclo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historico_puntajes_corte`
--

DROP TABLE IF EXISTS `historico_puntajes_corte`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `historico_puntajes_corte` (
  `id_corte` int(11) NOT NULL AUTO_INCREMENT,
  `proceso` varchar(30) NOT NULL,
  `modalidad` enum('CEPRE','GENERAL') NOT NULL,
  `id_carrera` int(11) NOT NULL,
  `puntaje_minimo` decimal(6,2) NOT NULL,
  `puntaje_referencial` decimal(6,2) NOT NULL,
  `registrado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_corte`),
  UNIQUE KEY `uq_corte_proceso_mod_carrera` (`proceso`,`modalidad`,`id_carrera`),
  KEY `idx_corte_carrera` (`id_carrera`),
  CONSTRAINT `fk_corte_carrera` FOREIGN KEY (`id_carrera`) REFERENCES `carreras_referenciales` (`id_carrera`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historico_puntajes_corte`
--

LOCK TABLES `historico_puntajes_corte` WRITE;
/*!40000 ALTER TABLE `historico_puntajes_corte` DISABLE KEYS */;
INSERT INTO `historico_puntajes_corte` VALUES (1,'2026-I','CEPRE',1,30.92,35.92,'2026-12-07 00:44:02'),(2,'2026-I','CEPRE',2,30.51,35.51,'2026-12-07 00:44:02'),(3,'2026-I','CEPRE',3,21.37,26.37,'2026-12-07 00:44:02'),(4,'2026-I','CEPRE',4,30.89,35.89,'2026-12-07 00:44:02'),(5,'2026-I','CEPRE',5,31.52,36.52,'2026-12-07 00:44:02'),(6,'2026-I','CEPRE',6,31.38,36.38,'2026-12-07 00:44:02'),(7,'2026-I','CEPRE',7,26.38,31.38,'2026-12-07 00:44:02'),(8,'2026-I','CEPRE',8,2.87,10.00,'2026-12-07 00:44:02'),(9,'2026-I','CEPRE',9,6.30,10.00,'2026-12-07 00:44:02'),(10,'2026-I','CEPRE',10,16.83,20.00,'2026-12-07 00:44:02'),(11,'2026-I','CEPRE',11,14.11,20.00,'2026-12-07 00:44:02'),(12,'2026-I','CEPRE',12,12.99,20.00,'2026-12-07 00:44:02'),(13,'2026-I','CEPRE',13,22.68,27.68,'2026-12-07 00:44:02'),(14,'2026-I','CEPRE',14,21.03,26.03,'2026-12-07 00:44:02'),(15,'2026-I','CEPRE',15,16.61,20.00,'2026-12-07 00:44:02'),(16,'2026-I','CEPRE',16,20.47,25.47,'2026-12-07 00:44:02'),(17,'2026-I','CEPRE',17,19.01,24.01,'2026-12-07 00:44:02'),(18,'2026-I','CEPRE',18,26.38,31.38,'2026-12-07 00:44:02'),(19,'2026-I','CEPRE',19,26.38,31.38,'2026-12-07 00:44:02'),(32,'2026-I','GENERAL',1,31.33,36.33,'2026-12-07 00:44:02'),(33,'2026-I','GENERAL',2,28.47,33.47,'2026-12-07 00:44:02'),(34,'2026-I','GENERAL',3,25.02,30.02,'2026-12-07 00:44:02'),(35,'2026-I','GENERAL',4,29.04,34.04,'2026-12-07 00:44:02'),(36,'2026-I','GENERAL',5,29.61,34.61,'2026-12-07 00:44:02'),(37,'2026-I','GENERAL',6,30.80,35.80,'2026-12-07 00:44:02'),(38,'2026-I','GENERAL',7,32.01,37.01,'2026-12-07 00:44:02'),(39,'2026-I','GENERAL',8,19.77,24.77,'2026-12-07 00:44:02'),(40,'2026-I','GENERAL',9,20.18,25.18,'2026-12-07 00:44:02'),(41,'2026-I','GENERAL',10,22.11,27.11,'2026-12-07 00:44:02'),(42,'2026-I','GENERAL',11,24.19,29.19,'2026-12-07 00:44:02'),(43,'2026-I','GENERAL',12,23.44,28.44,'2026-12-07 00:44:02'),(44,'2026-I','GENERAL',13,26.94,31.94,'2026-12-07 00:44:02'),(45,'2026-I','GENERAL',14,22.43,27.43,'2026-12-07 00:44:02'),(46,'2026-I','GENERAL',15,23.36,28.36,'2026-12-07 00:44:02'),(47,'2026-I','GENERAL',16,24.19,29.19,'2026-12-07 00:44:02'),(48,'2026-I','GENERAL',17,22.87,27.87,'2026-12-07 00:44:02'),(49,'2026-I','GENERAL',18,32.01,37.01,'2026-12-07 00:44:02'),(50,'2026-I','GENERAL',19,32.01,37.01,'2026-12-07 00:44:02');
/*!40000 ALTER TABLE `historico_puntajes_corte` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `horarios`
--

DROP TABLE IF EXISTS `horarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `horarios` (
  `id_horario` int(11) NOT NULL AUTO_INCREMENT,
  `id_asignacion` int(11) NOT NULL,
  `dia_semana` enum('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado') NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  PRIMARY KEY (`id_horario`),
  KEY `idx_horario_asignacion` (`id_asignacion`),
  CONSTRAINT `fk_horarios_asignacion` FOREIGN KEY (`id_asignacion`) REFERENCES `asignaciones` (`id_asignacion`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=313 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `horarios`
--

LOCK TABLES `horarios` WRITE;
/*!40000 ALTER TABLE `horarios` DISABLE KEYS */;
INSERT INTO `horarios` VALUES (1,1,'Lunes','08:00:00','09:30:00'),(2,2,'Lunes','09:30:00','11:00:00'),(3,3,'Lunes','11:30:00','13:00:00'),(4,4,'Lunes','13:00:00','14:30:00'),(5,5,'Martes','08:00:00','09:30:00'),(6,6,'Martes','09:30:00','11:00:00'),(7,7,'Martes','11:30:00','13:00:00'),(8,8,'Martes','13:00:00','14:30:00'),(9,9,'Miércoles','08:00:00','09:30:00'),(10,10,'Miércoles','09:30:00','11:00:00'),(11,11,'Miércoles','11:30:00','13:00:00'),(12,12,'Miércoles','13:00:00','14:30:00'),(13,13,'Jueves','08:00:00','09:30:00'),(14,14,'Jueves','09:30:00','11:00:00'),(15,1,'Jueves','11:30:00','13:00:00'),(16,2,'Jueves','13:00:00','14:30:00'),(17,3,'Viernes','08:00:00','09:30:00'),(18,4,'Viernes','09:30:00','11:00:00'),(19,5,'Viernes','11:30:00','13:00:00'),(20,6,'Viernes','13:00:00','14:30:00'),(21,7,'Sábado','08:00:00','09:30:00'),(22,8,'Sábado','09:30:00','11:00:00'),(23,9,'Sábado','11:30:00','13:00:00'),(24,10,'Sábado','13:00:00','14:30:00'),(25,19,'Lunes','08:00:00','09:30:00'),(26,20,'Lunes','09:30:00','11:00:00'),(27,21,'Lunes','11:30:00','13:00:00'),(28,22,'Lunes','13:00:00','14:30:00'),(29,23,'Martes','08:00:00','09:30:00'),(30,24,'Martes','09:30:00','11:00:00'),(31,25,'Martes','11:30:00','13:00:00'),(32,26,'Martes','13:00:00','14:30:00'),(33,27,'Miércoles','08:00:00','09:30:00'),(34,28,'Miércoles','09:30:00','11:00:00'),(35,29,'Miércoles','11:30:00','13:00:00'),(36,16,'Miércoles','13:00:00','14:30:00'),(37,17,'Jueves','08:00:00','09:30:00'),(38,18,'Jueves','09:30:00','11:00:00'),(39,19,'Jueves','11:30:00','13:00:00'),(40,20,'Jueves','13:00:00','14:30:00'),(41,21,'Viernes','08:00:00','09:30:00'),(42,22,'Viernes','09:30:00','11:00:00'),(43,23,'Viernes','11:30:00','13:00:00'),(44,24,'Viernes','13:00:00','14:30:00'),(45,25,'Sábado','08:00:00','09:30:00'),(46,26,'Sábado','09:30:00','11:00:00'),(47,27,'Sábado','11:30:00','13:00:00'),(48,28,'Sábado','13:00:00','14:30:00'),(49,36,'Lunes','08:00:00','09:30:00'),(50,37,'Lunes','09:30:00','11:00:00'),(51,38,'Lunes','11:30:00','13:00:00'),(52,39,'Lunes','13:00:00','14:30:00'),(53,40,'Martes','08:00:00','09:30:00'),(54,41,'Martes','09:30:00','11:00:00'),(55,42,'Martes','11:30:00','13:00:00'),(56,43,'Martes','13:00:00','14:30:00'),(57,30,'Miércoles','08:00:00','09:30:00'),(58,31,'Miércoles','09:30:00','11:00:00'),(59,32,'Miércoles','11:30:00','13:00:00'),(60,33,'Miércoles','13:00:00','14:30:00'),(61,34,'Jueves','08:00:00','09:30:00'),(62,35,'Jueves','09:30:00','11:00:00'),(63,36,'Jueves','11:30:00','13:00:00'),(64,37,'Jueves','13:00:00','14:30:00'),(65,38,'Viernes','08:00:00','09:30:00'),(66,39,'Viernes','09:30:00','11:00:00'),(67,40,'Viernes','11:30:00','13:00:00'),(68,41,'Viernes','13:00:00','14:30:00'),(69,42,'Sábado','08:00:00','09:30:00'),(70,43,'Sábado','09:30:00','11:00:00'),(71,30,'Sábado','11:30:00','13:00:00'),(72,31,'Sábado','13:00:00','14:30:00'),(73,54,'Lunes','08:00:00','09:30:00'),(74,55,'Lunes','09:30:00','11:00:00'),(75,56,'Lunes','11:30:00','13:00:00'),(76,57,'Lunes','13:00:00','14:30:00'),(77,58,'Martes','08:00:00','09:30:00'),(78,45,'Martes','09:30:00','11:00:00'),(79,46,'Martes','11:30:00','13:00:00'),(80,47,'Martes','13:00:00','14:30:00'),(81,48,'Miércoles','08:00:00','09:30:00'),(82,49,'Miércoles','09:30:00','11:00:00'),(83,50,'Miércoles','11:30:00','13:00:00'),(84,51,'Miércoles','13:00:00','14:30:00'),(85,52,'Jueves','08:00:00','09:30:00'),(86,53,'Jueves','09:30:00','11:00:00'),(87,54,'Jueves','11:30:00','13:00:00'),(88,55,'Jueves','13:00:00','14:30:00'),(89,56,'Viernes','08:00:00','09:30:00'),(90,57,'Viernes','09:30:00','11:00:00'),(91,58,'Viernes','11:30:00','13:00:00'),(92,45,'Viernes','13:00:00','14:30:00'),(93,46,'Sábado','08:00:00','09:30:00'),(94,47,'Sábado','09:30:00','11:00:00'),(95,48,'Sábado','11:30:00','13:00:00'),(96,49,'Sábado','13:00:00','14:30:00'),(97,72,'Lunes','08:00:00','09:30:00'),(98,73,'Lunes','09:30:00','11:00:00'),(99,60,'Lunes','11:30:00','13:00:00'),(100,61,'Lunes','13:00:00','14:30:00'),(101,62,'Martes','08:00:00','09:30:00'),(102,63,'Martes','09:30:00','11:00:00'),(103,64,'Martes','11:30:00','13:00:00'),(104,65,'Martes','13:00:00','14:30:00'),(105,66,'Miércoles','08:00:00','09:30:00'),(106,67,'Miércoles','09:30:00','11:00:00'),(107,68,'Miércoles','11:30:00','13:00:00'),(108,69,'Miércoles','13:00:00','14:30:00'),(109,70,'Jueves','08:00:00','09:30:00'),(110,71,'Jueves','09:30:00','11:00:00'),(111,72,'Jueves','11:30:00','13:00:00'),(112,73,'Jueves','13:00:00','14:30:00'),(113,60,'Viernes','08:00:00','09:30:00'),(114,61,'Viernes','09:30:00','11:00:00'),(115,62,'Viernes','11:30:00','13:00:00'),(116,63,'Viernes','13:00:00','14:30:00'),(117,64,'Sábado','08:00:00','09:30:00'),(118,65,'Sábado','09:30:00','11:00:00'),(119,66,'Sábado','11:30:00','13:00:00'),(120,67,'Sábado','13:00:00','14:30:00'),(121,76,'Lunes','08:00:00','09:30:00'),(122,77,'Lunes','09:30:00','11:00:00'),(123,78,'Lunes','11:30:00','13:00:00'),(124,79,'Lunes','13:00:00','14:30:00'),(125,80,'Martes','08:00:00','09:30:00'),(126,81,'Martes','09:30:00','11:00:00'),(127,82,'Martes','11:30:00','13:00:00'),(128,83,'Martes','13:00:00','14:30:00'),(129,84,'Miércoles','08:00:00','09:30:00'),(130,85,'Miércoles','09:30:00','11:00:00'),(131,86,'Miércoles','11:30:00','13:00:00'),(132,87,'Miércoles','13:00:00','14:30:00'),(133,88,'Jueves','08:00:00','09:30:00'),(134,75,'Jueves','09:30:00','11:00:00'),(135,76,'Jueves','11:30:00','13:00:00'),(136,77,'Jueves','13:00:00','14:30:00'),(137,78,'Viernes','08:00:00','09:30:00'),(138,79,'Viernes','09:30:00','11:00:00'),(139,80,'Viernes','11:30:00','13:00:00'),(140,81,'Viernes','13:00:00','14:30:00'),(141,82,'Sábado','08:00:00','09:30:00'),(142,83,'Sábado','09:30:00','11:00:00'),(143,84,'Sábado','11:30:00','13:00:00'),(144,85,'Sábado','13:00:00','14:30:00'),(145,94,'Lunes','08:00:00','09:30:00'),(146,95,'Lunes','09:30:00','11:00:00'),(147,96,'Lunes','11:30:00','13:00:00'),(148,97,'Lunes','13:00:00','14:30:00'),(149,98,'Martes','08:00:00','09:30:00'),(150,99,'Martes','09:30:00','11:00:00'),(151,100,'Martes','11:30:00','13:00:00'),(152,101,'Martes','13:00:00','14:30:00'),(153,102,'Miércoles','08:00:00','09:30:00'),(154,103,'Miércoles','09:30:00','11:00:00'),(155,90,'Miércoles','11:30:00','13:00:00'),(156,91,'Miércoles','13:00:00','14:30:00'),(157,92,'Jueves','08:00:00','09:30:00'),(158,93,'Jueves','09:30:00','11:00:00'),(159,94,'Jueves','11:30:00','13:00:00'),(160,95,'Jueves','13:00:00','14:30:00'),(161,96,'Viernes','08:00:00','09:30:00'),(162,97,'Viernes','09:30:00','11:00:00'),(163,98,'Viernes','11:30:00','13:00:00'),(164,99,'Viernes','13:00:00','14:30:00'),(165,100,'Sábado','08:00:00','09:30:00'),(166,101,'Sábado','09:30:00','11:00:00'),(167,102,'Sábado','11:30:00','13:00:00'),(168,103,'Sábado','13:00:00','14:30:00'),(169,112,'Lunes','08:00:00','09:30:00'),(170,113,'Lunes','09:30:00','11:00:00'),(171,114,'Lunes','11:30:00','13:00:00'),(172,115,'Lunes','13:00:00','14:30:00'),(173,116,'Martes','08:00:00','09:30:00'),(174,117,'Martes','09:30:00','11:00:00'),(175,118,'Martes','11:30:00','13:00:00'),(176,105,'Martes','13:00:00','14:30:00'),(177,106,'Miércoles','08:00:00','09:30:00'),(178,107,'Miércoles','09:30:00','11:00:00'),(179,108,'Miércoles','11:30:00','13:00:00'),(180,109,'Miércoles','13:00:00','14:30:00'),(181,110,'Jueves','08:00:00','09:30:00'),(182,111,'Jueves','09:30:00','11:00:00'),(183,112,'Jueves','11:30:00','13:00:00'),(184,113,'Jueves','13:00:00','14:30:00'),(185,114,'Viernes','08:00:00','09:30:00'),(186,115,'Viernes','09:30:00','11:00:00'),(187,116,'Viernes','11:30:00','13:00:00'),(188,117,'Viernes','13:00:00','14:30:00'),(189,118,'Sábado','08:00:00','09:30:00'),(190,105,'Sábado','09:30:00','11:00:00'),(191,106,'Sábado','11:30:00','13:00:00'),(192,107,'Sábado','13:00:00','14:30:00'),(193,130,'Lunes','15:00:00','16:30:00'),(194,131,'Lunes','16:30:00','18:00:00'),(195,132,'Lunes','18:30:00','20:00:00'),(196,133,'Martes','15:00:00','16:30:00'),(197,120,'Martes','16:30:00','18:00:00'),(198,121,'Martes','18:30:00','20:00:00'),(199,122,'Miércoles','15:00:00','16:30:00'),(200,123,'Miércoles','16:30:00','18:00:00'),(201,124,'Miércoles','18:30:00','20:00:00'),(202,125,'Jueves','15:00:00','16:30:00'),(203,126,'Jueves','16:30:00','18:00:00'),(204,127,'Jueves','18:30:00','20:00:00'),(205,128,'Viernes','15:00:00','16:30:00'),(206,129,'Viernes','16:30:00','18:00:00'),(207,130,'Viernes','18:30:00','20:00:00'),(208,131,'Sábado','15:00:00','16:30:00'),(209,132,'Sábado','16:30:00','18:00:00'),(210,133,'Sábado','18:30:00','20:00:00'),(211,148,'Lunes','15:00:00','16:30:00'),(212,135,'Lunes','16:30:00','18:00:00'),(213,136,'Lunes','18:30:00','20:00:00'),(214,137,'Martes','15:00:00','16:30:00'),(215,138,'Martes','16:30:00','18:00:00'),(216,139,'Martes','18:30:00','20:00:00'),(217,140,'Miércoles','15:00:00','16:30:00'),(218,141,'Miércoles','16:30:00','18:00:00'),(219,142,'Miércoles','18:30:00','20:00:00'),(220,143,'Jueves','15:00:00','16:30:00'),(221,144,'Jueves','16:30:00','18:00:00'),(222,145,'Jueves','18:30:00','20:00:00'),(223,146,'Viernes','15:00:00','16:30:00'),(224,147,'Viernes','16:30:00','18:00:00'),(225,148,'Viernes','18:30:00','20:00:00'),(226,135,'Sábado','15:00:00','16:30:00'),(227,136,'Sábado','16:30:00','18:00:00'),(228,137,'Sábado','18:30:00','20:00:00'),(229,152,'Lunes','15:00:00','16:30:00'),(230,153,'Lunes','16:30:00','18:00:00'),(231,154,'Lunes','18:30:00','20:00:00'),(232,155,'Martes','15:00:00','16:30:00'),(233,156,'Martes','16:30:00','18:00:00'),(234,157,'Martes','18:30:00','20:00:00'),(235,158,'Miércoles','15:00:00','16:30:00'),(236,159,'Miércoles','16:30:00','18:00:00'),(237,160,'Miércoles','18:30:00','20:00:00'),(238,161,'Jueves','15:00:00','16:30:00'),(239,162,'Jueves','16:30:00','18:00:00'),(240,163,'Jueves','18:30:00','20:00:00'),(241,150,'Viernes','15:00:00','16:30:00'),(242,151,'Viernes','16:30:00','18:00:00'),(243,152,'Viernes','18:30:00','20:00:00'),(244,153,'Sábado','15:00:00','16:30:00'),(245,154,'Sábado','16:30:00','18:00:00'),(246,155,'Sábado','18:30:00','20:00:00'),(247,170,'Lunes','08:00:00','09:30:00'),(248,171,'Lunes','09:30:00','11:00:00'),(249,172,'Lunes','11:30:00','13:00:00'),(250,173,'Lunes','13:00:00','14:30:00'),(251,174,'Martes','08:00:00','09:30:00'),(252,175,'Martes','09:30:00','11:00:00'),(253,176,'Martes','11:30:00','13:00:00'),(254,177,'Martes','13:00:00','14:30:00'),(255,178,'Miércoles','08:00:00','09:30:00'),(256,165,'Miércoles','09:30:00','11:00:00'),(257,166,'Miércoles','11:30:00','13:00:00'),(258,167,'Miércoles','13:00:00','14:30:00'),(259,168,'Jueves','08:00:00','09:30:00'),(260,169,'Jueves','09:30:00','11:00:00'),(261,170,'Jueves','11:30:00','13:00:00'),(262,171,'Jueves','13:00:00','14:30:00'),(263,172,'Viernes','08:00:00','09:30:00'),(264,173,'Viernes','09:30:00','11:00:00'),(265,174,'Viernes','11:30:00','13:00:00'),(266,175,'Viernes','13:00:00','14:30:00'),(267,176,'Sábado','08:00:00','09:30:00'),(268,177,'Sábado','09:30:00','11:00:00'),(269,178,'Sábado','11:30:00','13:00:00'),(270,165,'Sábado','13:00:00','14:30:00'),(271,188,'Lunes','08:00:00','09:30:00'),(272,189,'Lunes','09:30:00','11:00:00'),(273,190,'Lunes','11:30:00','13:00:00'),(274,191,'Lunes','13:00:00','14:30:00'),(275,192,'Martes','08:00:00','09:30:00'),(276,193,'Martes','09:30:00','11:00:00'),(277,180,'Martes','11:30:00','13:00:00'),(278,181,'Martes','13:00:00','14:30:00'),(279,182,'Miércoles','08:00:00','09:30:00'),(280,183,'Miércoles','09:30:00','11:00:00'),(281,184,'Miércoles','11:30:00','13:00:00'),(282,185,'Miércoles','13:00:00','14:30:00'),(283,186,'Jueves','08:00:00','09:30:00'),(284,187,'Jueves','09:30:00','11:00:00'),(285,188,'Jueves','11:30:00','13:00:00'),(286,189,'Jueves','13:00:00','14:30:00'),(287,190,'Viernes','08:00:00','09:30:00'),(288,191,'Viernes','09:30:00','11:00:00'),(289,192,'Viernes','11:30:00','13:00:00'),(290,193,'Viernes','13:00:00','14:30:00'),(291,180,'Sábado','08:00:00','09:30:00'),(292,181,'Sábado','09:30:00','11:00:00'),(293,182,'Sábado','11:30:00','13:00:00'),(294,183,'Sábado','13:00:00','14:30:00'),(295,206,'Lunes','15:00:00','16:30:00'),(296,207,'Lunes','16:30:00','18:00:00'),(297,208,'Lunes','18:30:00','20:00:00'),(298,195,'Martes','15:00:00','16:30:00'),(299,196,'Martes','16:30:00','18:00:00'),(300,197,'Martes','18:30:00','20:00:00'),(301,198,'Miércoles','15:00:00','16:30:00'),(302,199,'Miércoles','16:30:00','18:00:00'),(303,200,'Miércoles','18:30:00','20:00:00'),(304,201,'Jueves','15:00:00','16:30:00'),(305,202,'Jueves','16:30:00','18:00:00'),(306,203,'Jueves','18:30:00','20:00:00'),(307,204,'Viernes','15:00:00','16:30:00'),(308,205,'Viernes','16:30:00','18:00:00'),(309,206,'Viernes','18:30:00','20:00:00'),(310,207,'Sábado','15:00:00','16:30:00'),(311,208,'Sábado','16:30:00','18:00:00'),(312,195,'Sábado','18:30:00','20:00:00');
/*!40000 ALTER TABLE `horarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `matriculas`
--

DROP TABLE IF EXISTS `matriculas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `matriculas` (
  `id_matricula` int(11) NOT NULL AUTO_INCREMENT,
  `id_estudiante` int(11) NOT NULL,
  `id_aula` int(11) NOT NULL,
  `id_carrera_objetivo` int(11) DEFAULT NULL,
  `id_carrera_segunda_opcion` int(11) DEFAULT NULL,
  `fecha_matricula` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_matricula`),
  UNIQUE KEY `uk_estudiante_aula` (`id_estudiante`,`id_aula`),
  KEY `fk_mat_aula` (`id_aula`),
  KEY `fk_mat_carrera` (`id_carrera_objetivo`),
  KEY `fk_matriculas_segunda_opcion` (`id_carrera_segunda_opcion`),
  CONSTRAINT `fk_mat_aula` FOREIGN KEY (`id_aula`) REFERENCES `aulas` (`id_aula`),
  CONSTRAINT `fk_mat_carrera` FOREIGN KEY (`id_carrera_objetivo`) REFERENCES `carreras_referenciales` (`id_carrera`) ON DELETE SET NULL,
  CONSTRAINT `fk_mat_estudiante` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE,
  CONSTRAINT `fk_matriculas_segunda_opcion` FOREIGN KEY (`id_carrera_segunda_opcion`) REFERENCES `carreras_referenciales` (`id_carrera`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `matriculas`
--

LOCK TABLES `matriculas` WRITE;
/*!40000 ALTER TABLE `matriculas` DISABLE KEYS */;
INSERT INTO `matriculas` VALUES (1,3,1,1,2,'2026-12-04 19:08:43'),(2,4,1,1,3,'2026-12-04 19:58:21'),(3,5,1,1,8,'2026-12-04 19:58:21'),(4,19,2,2,4,'2026-12-06 21:04:24'),(5,20,3,3,10,'2026-12-06 21:04:24'),(6,21,4,4,17,'2026-12-06 21:04:24'),(7,22,5,5,11,'2026-12-06 21:04:24'),(8,23,6,1,5,'2026-12-06 21:04:24'),(9,24,7,2,7,'2026-12-06 21:04:24'),(10,25,8,3,15,'2026-12-06 21:04:24'),(11,26,9,4,NULL,'2026-12-06 21:04:24'),(12,27,10,5,NULL,'2026-12-06 21:04:24'),(13,28,11,1,NULL,'2026-12-06 21:04:24'),(14,29,12,2,NULL,'2026-12-06 21:04:24'),(15,30,13,3,NULL,'2026-12-06 21:04:24'),(16,31,14,4,NULL,'2026-12-06 21:04:24'),(17,32,1,5,15,'2026-12-06 21:04:24'),(18,33,2,1,6,'2026-12-06 21:04:24'),(19,34,3,2,3,'2026-12-06 21:04:24'),(20,35,4,3,17,'2026-12-06 21:04:24'),(21,36,5,4,3,'2026-12-06 21:04:25'),(22,37,6,5,6,'2026-12-06 21:04:25'),(23,38,7,1,7,'2026-12-06 21:04:25'),(24,39,8,2,12,'2026-12-06 21:04:25'),(25,40,9,3,NULL,'2026-12-06 21:04:25'),(26,41,10,4,NULL,'2026-12-06 21:04:25'),(27,42,11,5,NULL,'2026-12-06 21:04:25'),(28,43,12,1,NULL,'2026-12-06 21:04:25'),(29,44,13,2,NULL,'2026-12-06 21:04:25'),(30,45,14,3,NULL,'2026-12-06 21:04:25'),(31,46,1,4,11,'2026-12-06 21:04:25'),(32,47,2,5,6,'2026-12-06 21:04:25'),(33,48,3,1,15,'2026-12-06 21:04:25');
/*!40000 ALTER TABLE `matriculas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notas_sumativas`
--

DROP TABLE IF EXISTS `notas_sumativas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notas_sumativas` (
  `id_nota_sumativa` int(11) NOT NULL AUTO_INCREMENT,
  `id_sumativo` int(11) NOT NULL,
  `id_estudiante` int(11) NOT NULL,
  `puntaje_matematica` decimal(6,2) NOT NULL DEFAULT 0.00,
  `puntaje_ciencias` decimal(6,2) NOT NULL DEFAULT 0.00,
  `puntaje_letras` decimal(6,2) NOT NULL DEFAULT 0.00,
  `puntaje_aptitud` decimal(6,2) NOT NULL DEFAULT 0.00,
  `puntaje_total` decimal(6,2) NOT NULL DEFAULT 0.00,
  `asistio` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_nota_sumativa`),
  UNIQUE KEY `uq_nota_sumativo_est` (`id_sumativo`,`id_estudiante`),
  KEY `idx_nota_sum_est` (`id_estudiante`),
  CONSTRAINT `fk_notas_sum_est` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notas_sum_eval` FOREIGN KEY (`id_sumativo`) REFERENCES `evaluaciones_sumativas` (`id_sumativo`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notas_sumativas`
--

LOCK TABLES `notas_sumativas` WRITE;
/*!40000 ALTER TABLE `notas_sumativas` DISABLE KEYS */;
INSERT INTO `notas_sumativas` VALUES (1,1,3,24.03,20.03,12.02,24.02,80.10,1),(2,2,3,24.66,20.55,12.33,24.66,82.20,1),(3,3,3,25.29,21.08,12.65,25.28,84.30,1),(4,1,4,19.35,16.13,9.68,19.34,64.50,1),(5,2,4,19.98,16.65,9.99,19.98,66.60,1),(6,3,4,20.61,17.18,10.31,20.60,68.70,1),(7,1,5,21.87,18.23,10.94,21.86,72.90,1),(8,2,5,22.50,18.75,11.25,22.50,75.00,1),(9,3,5,23.13,19.28,11.57,23.12,77.10,1),(10,1,19,21.93,18.28,10.97,21.92,73.10,1),(11,2,19,22.56,18.80,11.28,22.56,75.20,1),(12,3,19,23.19,19.33,11.60,23.18,77.30,1),(13,1,20,25.65,21.38,12.83,25.64,85.50,1),(14,2,20,26.28,21.90,13.14,26.28,87.60,1),(15,3,20,26.91,22.43,13.46,26.90,89.70,1),(16,1,21,19.17,15.98,9.59,19.16,63.90,1),(17,2,21,0.00,0.00,0.00,0.00,0.00,0),(18,3,21,20.43,17.03,10.22,20.42,68.10,1),(19,1,22,20.43,17.03,10.22,20.42,68.10,1),(20,2,22,21.06,17.55,10.53,21.06,70.20,1),(21,3,22,21.69,18.08,10.85,21.68,72.30,1),(22,1,23,22.95,19.13,11.48,22.94,76.50,1),(23,2,23,23.58,19.65,11.79,23.58,78.60,1),(24,3,23,24.21,20.18,12.11,24.20,80.70,1),(25,1,24,25.47,21.23,12.74,25.46,84.90,1),(26,2,24,26.10,21.75,13.05,26.10,87.00,1),(27,3,24,26.73,22.28,13.37,26.72,89.10,1),(28,1,25,17.73,14.78,8.87,17.72,59.10,1),(29,2,25,18.36,15.30,9.18,18.36,61.20,1),(30,3,25,18.99,15.83,9.50,18.98,63.30,1),(31,1,32,20.25,16.88,10.13,20.24,67.50,1),(32,2,32,20.88,17.40,10.44,20.88,69.60,1),(33,3,32,21.51,17.93,10.76,21.50,71.70,1),(34,1,33,22.77,18.98,11.39,22.76,75.90,1),(35,2,33,23.40,19.50,11.70,23.40,78.00,1),(36,3,33,24.03,20.03,12.02,24.02,80.10,1),(37,1,34,24.03,20.03,12.02,24.02,80.10,1),(38,2,34,24.66,20.55,12.33,24.66,82.20,1),(39,3,34,25.29,21.08,12.65,25.28,84.30,1),(40,1,35,17.55,14.63,8.78,17.54,58.50,1),(41,2,35,18.18,15.15,9.09,18.18,60.60,1),(42,3,35,18.81,15.68,9.41,18.80,62.70,1),(43,1,36,20.07,16.73,10.04,20.06,66.90,1),(44,2,36,20.70,17.25,10.35,20.70,69.00,1),(45,3,36,21.33,17.78,10.67,21.32,71.10,1),(46,1,37,21.33,17.78,10.67,21.32,71.10,1),(47,2,37,21.96,18.30,10.98,21.96,73.20,1),(48,3,37,22.59,18.83,11.30,22.58,75.30,1),(49,1,38,23.85,19.88,11.93,23.84,79.50,1),(50,2,38,24.48,20.40,12.24,24.48,81.60,1),(51,3,38,25.11,20.93,12.56,25.10,83.70,1),(52,1,39,26.37,21.98,13.19,26.36,87.90,1),(53,2,39,27.00,22.50,13.50,27.00,90.00,1),(54,3,39,27.63,23.03,13.82,27.62,92.10,1),(55,1,46,18.63,15.53,9.32,18.62,62.10,1),(56,2,46,19.26,16.05,9.63,19.26,64.20,1),(57,3,46,19.89,16.58,9.95,19.88,66.30,1),(58,1,47,21.15,17.63,10.58,21.14,70.50,1),(59,2,47,21.78,18.15,10.89,21.78,72.60,1),(60,3,47,22.41,18.68,11.21,22.40,74.70,1),(61,1,48,23.67,19.73,11.84,23.66,78.90,1),(62,2,48,24.30,20.25,12.15,24.30,81.00,1),(63,3,48,24.93,20.78,12.47,24.92,83.10,1);
/*!40000 ALTER TABLE `notas_sumativas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ponderaciones_bloque`
--

DROP TABLE IF EXISTS `ponderaciones_bloque`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ponderaciones_bloque` (
  `id_ponderacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_bloque` int(11) NOT NULL,
  `id_area` int(11) NOT NULL,
  `cantidad_preguntas` int(11) NOT NULL,
  `puntos_correcta` decimal(6,3) NOT NULL,
  `puntos_incorrecta` decimal(6,3) NOT NULL,
  PRIMARY KEY (`id_ponderacion`),
  UNIQUE KEY `uk_bloque_area` (`id_bloque`,`id_area`),
  KEY `fk_pond_area` (`id_area`),
  CONSTRAINT `fk_pond_area` FOREIGN KEY (`id_area`) REFERENCES `areas_curriculares` (`id_area`),
  CONSTRAINT `fk_pond_bloque` FOREIGN KEY (`id_bloque`) REFERENCES `bloques_academicos` (`id_bloque`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ponderaciones_bloque`
--

LOCK TABLES `ponderaciones_bloque` WRITE;
/*!40000 ALTER TABLE `ponderaciones_bloque` DISABLE KEYS */;
INSERT INTO `ponderaciones_bloque` VALUES (1,1,4,15,1.000,0.250),(2,1,3,25,1.000,0.250),(3,1,2,30,1.000,0.250),(4,1,1,30,1.000,0.250),(5,2,4,35,1.000,0.250),(6,2,3,15,1.000,0.250),(7,2,2,20,1.000,0.250),(8,2,1,30,1.000,0.250),(9,3,4,20,1.000,0.250),(10,3,3,35,1.000,0.250),(11,3,2,15,1.000,0.250),(12,3,1,30,1.000,0.250);
/*!40000 ALTER TABLE `ponderaciones_bloque` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `progreso_materiales`
--

DROP TABLE IF EXISTS `progreso_materiales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `progreso_materiales` (
  `id_progreso` int(11) NOT NULL AUTO_INCREMENT,
  `id_contenido` int(11) NOT NULL,
  `id_estudiante` int(11) NOT NULL,
  `fecha_visto` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_progreso`),
  UNIQUE KEY `uk_progreso_unico` (`id_contenido`,`id_estudiante`),
  KEY `fk_prog_estudiante` (`id_estudiante`),
  CONSTRAINT `fk_prog_contenido` FOREIGN KEY (`id_contenido`) REFERENCES `semanas_contenido` (`id_contenido`) ON DELETE CASCADE,
  CONSTRAINT `fk_prog_estudiante` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `progreso_materiales`
--

LOCK TABLES `progreso_materiales` WRITE;
/*!40000 ALTER TABLE `progreso_materiales` DISABLE KEYS */;
INSERT INTO `progreso_materiales` VALUES (1,1,3,'2026-12-04 19:24:11');
/*!40000 ALTER TABLE `progreso_materiales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `registros_asistencia`
--

DROP TABLE IF EXISTS `registros_asistencia`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `registros_asistencia` (
  `id_registro` int(11) NOT NULL AUTO_INCREMENT,
  `id_sesion` int(11) NOT NULL,
  `id_estudiante` int(11) NOT NULL,
  `fecha_marcado` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_registro`),
  UNIQUE KEY `uk_asistencia_unica` (`id_sesion`,`id_estudiante`),
  KEY `fk_reg_estudiante` (`id_estudiante`),
  CONSTRAINT `fk_reg_estudiante` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE,
  CONSTRAINT `fk_reg_sesion` FOREIGN KEY (`id_sesion`) REFERENCES `sesiones_asistencia` (`id_sesion`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `registros_asistencia`
--

LOCK TABLES `registros_asistencia` WRITE;
/*!40000 ALTER TABLE `registros_asistencia` DISABLE KEYS */;
/*!40000 ALTER TABLE `registros_asistencia` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `repositorio_examenes`
--

DROP TABLE IF EXISTS `repositorio_examenes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `repositorio_examenes` (
  `id_repo` int(11) NOT NULL AUTO_INCREMENT,
  `titulo` varchar(150) NOT NULL,
  `anio` int(11) NOT NULL,
  `proceso` varchar(60) NOT NULL,
  `id_bloque` int(11) DEFAULT NULL,
  `archivo_pdf` varchar(255) NOT NULL,
  `tiene_solucionario` tinyint(1) NOT NULL DEFAULT 0,
  `subido_en` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_repo`),
  KEY `fk_repo_bloque` (`id_bloque`),
  CONSTRAINT `fk_repo_bloque` FOREIGN KEY (`id_bloque`) REFERENCES `bloques_academicos` (`id_bloque`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `repositorio_examenes`
--

LOCK TABLES `repositorio_examenes` WRITE;
/*!40000 ALTER TABLE `repositorio_examenes` DISABLE KEYS */;
INSERT INTO `repositorio_examenes` VALUES (1,'Examen General 2026-1',2026,'Admisión General',1,'uploads/repositorio/1796434191_ba8aaff9f065e249844c.pdf',0,'2026-12-04 20:29:51');
/*!40000 ALTER TABLE `repositorio_examenes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `resultados_examenes`
--

DROP TABLE IF EXISTS `resultados_examenes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `resultados_examenes` (
  `id_resultado` int(11) NOT NULL AUTO_INCREMENT,
  `id_examen` int(11) NOT NULL,
  `id_estudiante` int(11) NOT NULL,
  `puntaje_obtenido` decimal(6,2) NOT NULL,
  `total_correctas` int(11) NOT NULL DEFAULT 0,
  `total_incorrectas` int(11) NOT NULL DEFAULT 0,
  `total_blanco` int(11) NOT NULL DEFAULT 0,
  `fecha_intento` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_resultado`),
  KEY `fk_res_examen` (`id_examen`),
  KEY `fk_res_estudiante` (`id_estudiante`),
  CONSTRAINT `fk_res_estudiante` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE,
  CONSTRAINT `fk_res_examen` FOREIGN KEY (`id_examen`) REFERENCES `examenes` (`id_examen`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `resultados_examenes`
--

LOCK TABLES `resultados_examenes` WRITE;
/*!40000 ALTER TABLE `resultados_examenes` DISABLE KEYS */;
/*!40000 ALTER TABLE `resultados_examenes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id_rol` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(30) NOT NULL,
  PRIMARY KEY (`id_rol`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'admin'),(2,'docente'),(3,'estudiante');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sedes`
--

DROP TABLE IF EXISTS `sedes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sedes` (
  `id_sede` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `latitud` decimal(10,7) DEFAULT NULL,
  `longitud` decimal(10,7) DEFAULT NULL,
  `radio_metros` int(11) NOT NULL DEFAULT 300,
  `tarifa_regular` decimal(8,2) NOT NULL DEFAULT 1200.00,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_sede`),
  UNIQUE KEY `uq_sede_nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sedes`
--

LOCK TABLES `sedes` WRITE;
/*!40000 ALTER TABLE `sedes` DISABLE KEYS */;
INSERT INTO `sedes` VALUES (1,'Sede Central Bellavista','Av. Juan Pablo II N° 310, Bellavista, Callao',-12.0616000,-77.1180000,300,1200.00,1),(2,'Sede San Mateo','Convenio Municipalidad / Sede San Mateo',NULL,NULL,300,900.00,1);
/*!40000 ALTER TABLE `sedes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `semanas_archivos`
--

DROP TABLE IF EXISTS `semanas_archivos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `semanas_archivos` (
  `id_archivo` int(11) NOT NULL AUTO_INCREMENT,
  `id_contenido` int(11) NOT NULL,
  `nombre_original` varchar(255) NOT NULL,
  `ruta` varchar(255) NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_archivo`),
  KEY `idx_sa_contenido` (`id_contenido`),
  CONSTRAINT `fk_semanas_archivos_contenido` FOREIGN KEY (`id_contenido`) REFERENCES `semanas_contenido` (`id_contenido`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `semanas_archivos`
--

LOCK TABLES `semanas_archivos` WRITE;
/*!40000 ALTER TABLE `semanas_archivos` DISABLE KEYS */;
INSERT INTO `semanas_archivos` VALUES (1,1,'semana 01- fisica.pdf','uploads/materiales/1796430181_89c2d8cf2574a1b54b1c.pdf','2026-12-06 21:51:03');
/*!40000 ALTER TABLE `semanas_archivos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `semanas_contenido`
--

DROP TABLE IF EXISTS `semanas_contenido`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `semanas_contenido` (
  `id_contenido` int(11) NOT NULL AUTO_INCREMENT,
  `id_asignacion` int(11) NOT NULL,
  `numero_semana` tinyint(4) NOT NULL,
  `titulo_tema` varchar(150) NOT NULL,
  `mensaje_docente` text DEFAULT NULL,
  `archivo_nombre_original` varchar(255) DEFAULT NULL,
  `archivo_ruta` varchar(255) DEFAULT NULL,
  `enlace_video` varchar(255) DEFAULT NULL,
  `fecha_publicacion` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_contenido`),
  UNIQUE KEY `uk_asignacion_semana` (`id_asignacion`,`numero_semana`),
  CONSTRAINT `fk_sem_asignacion` FOREIGN KEY (`id_asignacion`) REFERENCES `asignaciones` (`id_asignacion`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `semanas_contenido`
--

LOCK TABLES `semanas_contenido` WRITE;
/*!40000 ALTER TABLE `semanas_contenido` DISABLE KEYS */;
INSERT INTO `semanas_contenido` VALUES (1,9,1,'Unidades y Vectores','Estudiantes por favor repasar y practicar los ejercicios propuestos.','semana 01- fisica.pdf','uploads/materiales/1796430181_89c2d8cf2574a1b54b1c.pdf','https://www.youtube.com/watch?v=IrTeyyzerjI&list=PLeySRPnY35dEaZT3iJUNdDkgLEZE5x-Jd','2026-12-04 19:23:01');
/*!40000 ALTER TABLE `semanas_contenido` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sesiones_asistencia`
--

DROP TABLE IF EXISTS `sesiones_asistencia`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sesiones_asistencia` (
  `id_sesion` int(11) NOT NULL AUTO_INCREMENT,
  `id_asignacion` int(11) NOT NULL,
  `numero_semana` tinyint(4) NOT NULL,
  `codigo_pin` varchar(6) NOT NULL,
  `expira_en` datetime NOT NULL,
  `creado_en` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id_sesion`),
  KEY `fk_asis_asignacion` (`id_asignacion`),
  CONSTRAINT `fk_asis_asignacion` FOREIGN KEY (`id_asignacion`) REFERENCES `asignaciones` (`id_asignacion`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sesiones_asistencia`
--

LOCK TABLES `sesiones_asistencia` WRITE;
/*!40000 ALTER TABLE `sesiones_asistencia` DISABLE KEYS */;
INSERT INTO `sesiones_asistencia` VALUES (1,9,1,'249842','2026-12-05 00:25:38','2026-12-04 19:20:38');
/*!40000 ALTER TABLE `sesiones_asistencia` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `dni` varchar(8) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nombres` varchar(100) NOT NULL,
  `apellidos` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `telefono` varchar(15) DEFAULT NULL,
  `id_rol` int(11) NOT NULL,
  `session_token` varchar(128) DEFAULT NULL,
  `ultimo_acceso` datetime DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `dni` (`dni`),
  KEY `fk_usuarios_rol` (`id_rol`),
  CONSTRAINT `fk_usuarios_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,'11111111','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','CARLOS','ADMIN UNAC','admin@unac.edu.pe',NULL,1,NULL,'2026-12-12 02:33:22',1,'2026-12-04 19:08:43','2026-12-11 21:33:54'),(2,'22222222','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','LUIS','DOCENTE FISICA','docente@unac.edu.pe',NULL,2,NULL,'2026-12-12 02:25:33',1,'2026-12-04 19:08:43','2026-12-11 21:31:12'),(3,'33333333','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','ANA','POSTULANTE SISTEMAS','estudiante@unac.edu.pe',NULL,3,'3d1cb78fc4b1452baecf4b2e1ce1c70c9964393e18cae3f62538e58bc90f45f8','2026-12-12 02:34:31',1,'2026-12-04 19:08:43','2026-12-11 21:34:31'),(4,'30000031','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','ELENA','CAMPOS RIVERA','postulante31@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-04 19:58:21','2026-12-04 19:58:21'),(5,'30000032','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','BRUNO','SALAZAR MENDEZ','postulante32@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-04 19:58:21','2026-12-04 19:58:21'),(6,'20000001','$2y$10$mx/4WAIB5BCj/PR7DLkWruJpAJ6gy/ARPmKKoGbWgLtI9zHXx9ITy','RICARDO','MENDOZA VARGAS','rmendoza@cepre.unac.edu.pe',NULL,2,NULL,'2026-12-12 02:33:03',1,'2026-12-06 21:04:22','2026-12-11 21:33:16'),(7,'20000002','$2y$10$ycO3BBTxHlhi.NB8Y5/sYuTXI3so1sxze5OjybzeANiKTX4ONE/4e','PATRICIA','SALAZAR TORRES','psalazar@cepre.unac.edu.pe',NULL,2,NULL,NULL,1,'2026-12-06 21:04:22','2026-12-06 21:04:22'),(8,'20000003','$2y$10$cwyN.9tfsHtSIW8g7PScFuJzkmknKCBMMebrolmLJ5dcISfsyeoX6','JORGE LUIS','CASTILLO RIOS','jcastillo@cepre.unac.edu.pe',NULL,2,NULL,NULL,1,'2026-12-06 21:04:22','2026-12-06 21:04:22'),(9,'20000004','$2y$10$4S7YB/SGXGPPyqLJZVN2NehRwz8XOg0b9BqJjuOpJ4J.qDJCphq92','ELENA','PAREDES HUAMAN','eparedes@cepre.unac.edu.pe',NULL,2,NULL,NULL,1,'2026-12-06 21:04:23','2026-12-06 21:04:23'),(10,'20000005','$2y$10$NPhUv.Gm.3GwBresxnwVz.yyVu2V7AL/99G9NQVy4Lc7xeueh47Xe','MARCO ANTONIO','FLORES QUISPE','mflores@cepre.unac.edu.pe',NULL,2,NULL,NULL,1,'2026-12-06 21:04:23','2026-12-06 21:04:23'),(11,'20000006','$2y$10$dsOsQrRHqfzAxIbMSyA6COLtoY9xhJzqvY7irbyW.JMuO5sG2eXUO','CLAUDIA','RAMIREZ SOTO','cramirez@cepre.unac.edu.pe',NULL,2,NULL,NULL,1,'2026-12-06 21:04:23','2026-12-06 21:04:23'),(12,'20000007','$2y$10$8sXd0eoQNZZUlZU9QgHmy.mGjRiwozVIK7dUbVWGdhJxneHOwn0xm','FERNANDO','GUTIERREZ DIAZ','fgutierrez@cepre.unac.edu.pe',NULL,2,NULL,NULL,1,'2026-12-06 21:04:23','2026-12-06 21:04:23'),(13,'20000008','$2y$10$eDPcxKhdZpyLI0h7j7aC0Ott7HeQdlvnI.8EEuSGN3oRhnhjwPJFu','VERONICA','NAVARRO CRUZ','vnavarro@cepre.unac.edu.pe',NULL,2,NULL,NULL,1,'2026-12-06 21:04:23','2026-12-06 21:04:23'),(14,'20000010','$2y$10$9TGwNDg9nQh9xnwMzrIrDeYxPAdPfFIDC2/XkwWIirtatiNYhysRG','SANDRA','MORALES VEGA','smorales@cepre.unac.edu.pe',NULL,2,NULL,NULL,1,'2026-12-06 21:04:23','2026-12-06 21:04:23'),(15,'20000011','$2y$10$bNjSroztz.DC1.RaLqLQt.f.Tdhpuuw/dqinM5IeoSGAmGtjraRru','HECTOR','SILVA ROJAS','hsilva@cepre.unac.edu.pe',NULL,2,NULL,NULL,1,'2026-12-06 21:04:23','2026-12-06 21:04:23'),(16,'20000012','$2y$10$bP9FIrhUrUaQB5iyXQA1J..9AWWn8OtisdEM9NJztS9m7nJkWykxK','GABRIELA','CAMPOS LEON','gcampos@cepre.unac.edu.pe',NULL,2,NULL,NULL,1,'2026-12-06 21:04:23','2026-12-06 21:04:23'),(17,'20000013','$2y$10$MyBbtkrlwYiSbvpea5tECOPqHTsEgPOl8/Od8NG.Vd2Zqh6LEQpca','OSCAR','DELGADO NUNEZ','odelgado@cepre.unac.edu.pe',NULL,2,NULL,NULL,1,'2026-12-06 21:04:23','2026-12-06 21:04:23'),(18,'20000014','$2y$10$77AS9asQI1PI2bhmLDMuB.1uXDNrFaxD.2fHR79gkBGxG5ufoCTk6','MONICA','REYES ALVAREZ','mreyes@cepre.unac.edu.pe',NULL,2,NULL,NULL,1,'2026-12-06 21:04:23','2026-12-06 21:04:23'),(19,'30000001','$2y$10$hicc2XbyZS1Tussf27/I1ehlt7HEtUHCWtOb2UsROM.e0mtZmoGAW','MARIA','TORRES MENDOZA','postulante1@unac.edu.pe',NULL,3,'3ad0386f5ba163714bd10073a04a8d71e7ea5a7bffe7460f0f9b5d03b0da6813','2026-12-07 05:22:21',1,'2026-12-06 21:04:24','2026-12-07 00:22:21'),(20,'30000002','$2y$10$xFEnBZIRbfJ.xDcdSJqSdOKa/TCfF8x.cQ1/1BGnwzVNkvjno0tNy','JOSE','GOMEZ PEREZ','postulante2@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(21,'30000003','$2y$10$eypi1Njl7I3iheHZ6UgJLuCAs/thwX1XsNQnPSAba8xSMyvy/bfb6','LUCIA','ROJAS CASTRO','postulante3@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(22,'30000004','$2y$10$JBLbpjL71kHjZJkJgmLsR.Lot1sUZnZU8Vcr.trDSjUVdXmUF6p4S','DIEGO','VARGAS DIAZ','postulante4@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(23,'30000005','$2y$10$8oGBbezuuvBk1tEnysm7hOQPfusDDq1Aw30YuE5fG34dsj6gp7zI.','VALERIA','FLORES SILVA','postulante5@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(24,'30000006','$2y$10$opab6pzpoWUmGLK.4wXqWOVakkjKLKDqbvp9gWaJAB4fmUjuXhLyG','ANDRES','QUISPE LOPEZ','postulante6@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(25,'30000007','$2y$10$jljGU1bjqmkUUk7qzaXB6ubbTaVMr86YMaY3g8mutGZAY/3u7GVNa','CAMILA','TORRES MENDOZA','postulante7@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(26,'30000008','$2y$10$zl2RKVvVIX2GFbxno25GK.FNxSwzCoawoRWeev3Gu8O.Qxdus3UN2','MATEO','GOMEZ PEREZ','postulante8@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(27,'30000009','$2y$10$2YYuA9vV2fwMsKztX/2Auef30uYCv7jEG6dhYPDWPqDJqbQDWQFSG','SOFIA','ROJAS CASTRO','postulante9@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(28,'30000010','$2y$10$XSdJzolO3ke.mJUHHs4vqemR66k2Y0aa/aelRvFG8.fhjH4EA0qaW','CARLOS','VARGAS DIAZ','postulante10@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(29,'30000011','$2y$10$E4AxhEmPCbNkfQAYsLfydOj0oRGoGIKH82e7iZPJMSvwHFiOiGe9y','MARIA','FLORES SILVA','postulante11@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(30,'30000012','$2y$10$odZBb6M6EETWuIM4TKWFu.tm0pdL68zH876QjYU7npCWagn.PNhbO','JOSE','QUISPE LOPEZ','postulante12@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(31,'30000013','$2y$10$jcuFNMfDz2/3kEigjKqFTO6XM0FsCMiyljVfco2pHOVTlR470zy9e','LUCIA','TORRES MENDOZA','postulante13@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(32,'30000014','$2y$10$rYvGQFMAkowc79Q/tWRzgeOih2m6qyjc6zDWUF5CfNQ3.Mms6ml86','DIEGO','GOMEZ PEREZ','postulante14@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(33,'30000015','$2y$10$tdueHRp248IAUOxaGaFXbu4DYn8HzySAsfFuRcboZcWA4ygxsinj6','VALERIA','ROJAS CASTRO','postulante15@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(34,'30000016','$2y$10$qSZvOKZIEd6/w/cpoy0ENeTOQhRh69RvGJ4dvxw4HrxRkQqXAW14W','ANDRES','VARGAS DIAZ','postulante16@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(35,'30000017','$2y$10$L8eNuNC/tYZ02EN.5PaJPOvqkc1pk2e.WGGBEc1bnz96luyW4UcN2','CAMILA','FLORES SILVA','postulante17@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:24','2026-12-06 21:04:24'),(36,'30000018','$2y$10$HOEWmf.Y68JNnTVe.ZKNh.U5A308BbMZidrDlWc0WNi8BW0gBWPZO','MATEO','QUISPE LOPEZ','postulante18@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:25','2026-12-06 21:04:25'),(37,'30000019','$2y$10$FvW7N3kvMJ/Ct0BCxCcLvut7Ys.GW57azIbz1HcRJ1n6K3b2MZ/yq','SOFIA','TORRES MENDOZA','postulante19@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:25','2026-12-06 21:04:25'),(38,'30000020','$2y$10$/plyc6X7xpIi0cd9RNWAWu8RJPEwU8KxradI6J/tddOv11vYvX6VO','CARLOS','GOMEZ PEREZ','postulante20@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:25','2026-12-06 21:04:25'),(39,'30000021','$2y$10$yRx6r8U4pJVWKuaAkD/YOuoece0zV4lbH4oQkU.dzJTdY1dIuNm1y','MARIA','ROJAS CASTRO','postulante21@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:25','2026-12-06 21:04:25'),(40,'30000022','$2y$10$1s0bJ/6Mg5nd/0aC5FGbT.CieJKsemMnRC/JlltXbc5nF5NjYuKry','JOSE','VARGAS DIAZ','postulante22@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:25','2026-12-06 21:04:25'),(41,'30000023','$2y$10$UiWb.F0Fs1fzfJ/7AWrp0.n5mpM4mpfoatrCAAUrhKZci6La810gy','LUCIA','FLORES SILVA','postulante23@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:25','2026-12-06 21:04:25'),(42,'30000024','$2y$10$52YARs8sK1ZnTVCASj7fFekPaHjX6TCzY2BKWX2uYUuRW8ZqxLIaq','DIEGO','QUISPE LOPEZ','postulante24@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:25','2026-12-06 21:04:25'),(43,'30000025','$2y$10$1bsnUc8goojAMsiwnysxPelm1sGeu8lF/QZ6u5NV7J64RvH4ygj7G','VALERIA','TORRES MENDOZA','postulante25@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:25','2026-12-06 21:04:25'),(44,'30000026','$2y$10$aq1RzhZjuh1X3PNBjC7EAOAvwqXVFnIIFHqDyDBt2JrBbLX6RacaK','ANDRES','GOMEZ PEREZ','postulante26@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:25','2026-12-06 21:04:25'),(45,'30000027','$2y$10$fi3D7398C3Kpdfsdpz.OMOLPI/1rdKW/MbCgAOa724rkRqqCOEF.6','CAMILA','ROJAS CASTRO','postulante27@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:25','2026-12-06 21:04:25'),(46,'30000028','$2y$10$G4FS1Ix2jS3ieJ0Bji6LTeiCz4vMC7r3tZL0bkBcRE4yftjWBvogm','MATEO','VARGAS DIAZ','postulante28@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:25','2026-12-06 21:04:25'),(47,'30000029','$2y$10$ZAFuO9ChMJTU1HtiRGzQv.8mztpMUeHZZggqjdhSDplm93dT8Fo1C','SOFIA','FLORES SILVA','postulante29@unac.edu.pe',NULL,3,NULL,NULL,1,'2026-12-06 21:04:25','2026-12-06 21:04:25'),(48,'30000030','$2y$10$2zBNYlriZNniRh.fYUnx3uZqUrKb6/UgLsKmWjqbzZrqRohpTxtOu','CARLOS','QUISPE LOPEZ','postulante30@unac.edu.pe',NULL,3,NULL,'2026-12-12 01:48:21',1,'2026-12-06 21:04:25','2026-12-11 20:48:23');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vacantes_ciclo`
--

DROP TABLE IF EXISTS `vacantes_ciclo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vacantes_ciclo` (
  `id_vacante` int(11) NOT NULL AUTO_INCREMENT,
  `id_ciclo` int(11) NOT NULL,
  `id_carrera` int(11) NOT NULL,
  `cantidad_vacantes` int(11) NOT NULL DEFAULT 30,
  PRIMARY KEY (`id_vacante`),
  UNIQUE KEY `uq_vacante_ciclo_carrera` (`id_ciclo`,`id_carrera`),
  KEY `idx_vacantes_carrera` (`id_carrera`),
  CONSTRAINT `fk_vacantes_carrera` FOREIGN KEY (`id_carrera`) REFERENCES `carreras_referenciales` (`id_carrera`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_vacantes_ciclo` FOREIGN KEY (`id_ciclo`) REFERENCES `ciclos` (`id_ciclo`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vacantes_ciclo`
--

LOCK TABLES `vacantes_ciclo` WRITE;
/*!40000 ALTER TABLE `vacantes_ciclo` DISABLE KEYS */;
INSERT INTO `vacantes_ciclo` VALUES (1,1,1,30),(2,3,1,30),(3,1,2,30),(4,3,2,30),(5,1,3,30),(6,3,3,30),(7,1,8,30),(8,3,8,30),(9,1,9,30),(10,3,9,30),(11,1,10,30),(12,3,10,30),(13,1,11,30),(14,3,11,30),(15,1,12,30),(16,3,12,30),(17,1,13,30),(18,3,13,30),(19,1,14,30),(20,3,14,30),(21,1,15,30),(22,3,15,30),(23,1,16,30),(24,3,16,30),(25,1,4,30),(26,3,4,30),(27,1,5,30),(28,3,5,30),(29,1,6,30),(30,3,6,30),(31,1,7,30),(32,3,7,30),(33,1,17,30),(34,3,17,30),(35,1,18,30),(36,3,18,30),(37,1,19,30),(38,3,19,30);
/*!40000 ALTER TABLE `vacantes_ciclo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'cepre_unac_virtual'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-11 22:17:08
