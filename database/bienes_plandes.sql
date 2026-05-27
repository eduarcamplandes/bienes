-- ============================================================
-- Bienes PLANDES - Esquema de Base de Datos
-- Compatible con Aiven MySQL (defaultdb)
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- NOTA: En Aiven, la base de datos predeterminada es `defaultdb`.
-- Si ya existe el esquema, este script recrea las tablas.
-- Cambiar `defaultdb` por el nombre que uses en tu servicio.

-- ============================================================
-- Tabla: departamentos
-- ============================================================
DROP TABLE IF EXISTS `departamentos`;
CREATE TABLE `departamentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ============================================================
-- Tabla: responsables
-- ============================================================
DROP TABLE IF EXISTS `responsables`;
CREATE TABLE `responsables` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cedula` varchar(11) CHARACTER SET utf8 COLLATE utf8_spanish_ci NOT NULL,
  `nombre` varchar(200) NOT NULL,
  `cargo` varchar(200) DEFAULT NULL,
  `id_departamento` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_departamento` (`id_departamento`),
  CONSTRAINT `responsables_ibfk_1` FOREIGN KEY (`id_departamento`) REFERENCES `departamentos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ============================================================
-- Tabla: bienes
-- ============================================================
DROP TABLE IF EXISTS `bienes`;
CREATE TABLE `bienes` (
  `id` int(200) NOT NULL AUTO_INCREMENT,
  `codigo_bien` varchar(13) CHARACTER SET utf8 COLLATE utf8_spanish_ci NOT NULL,
  `descrip_gen` varchar(50) NOT NULL,
  `descripcion` varchar(100) NOT NULL,
  `marca` varchar(100) NOT NULL,
  `modelo` varchar(100) NOT NULL,
  `serial_fab` varchar(100) NOT NULL,
  `fecha_ad` varchar(10) NOT NULL,
  `cedula` varchar(11) CHARACTER SET utf8 COLLATE utf8_spanish_ci NOT NULL,
  `departamento` varchar(100) NOT NULL,
  `estado_actual` varchar(100) NOT NULL,
  `detalle_deterioro` varchar(500) DEFAULT NULL,
  `porcentaje_deterioro` int(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ============================================================
-- Tabla: traslados
-- ============================================================
DROP TABLE IF EXISTS `traslados`;
CREATE TABLE `traslados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo_bien` varchar(13) NOT NULL,
  `cedula_resp_anterior` varchar(11) DEFAULT NULL,
  `dep_anterior` varchar(200) DEFAULT NULL,
  `cedula_nuevo_resp` varchar(11) DEFAULT NULL,
  `nuevo_dep` varchar(200) DEFAULT NULL,
  `fecha_traslado` varchar(10) DEFAULT NULL,
  `archivo_autorizacion` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ============================================================
-- Tabla: usuarios
-- ============================================================
DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ============================================================
-- Usuario por defecto (password: admin123)
-- ============================================================
INSERT INTO `usuarios` (`name`, `password`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET CHARACTER_SET_CONNECTION=@OLD_COLLATION_CONNECTION */;
