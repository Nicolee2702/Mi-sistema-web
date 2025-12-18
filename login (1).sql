-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3307
-- Tiempo de generación: 18-12-2025 a las 02:57:12
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `login`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `datos1`
--

CREATE TABLE `datos1` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nombre_completo` varchar(255) NOT NULL,
  `celular` varchar(9) NOT NULL,
  `cargo` varchar(50) NOT NULL,
  `grado_seccion` varchar(50) NOT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `datos1`
--

INSERT INTO `datos1` (`id`, `email`, `password`, `nombre_completo`, `celular`, `cargo`, `grado_seccion`, `fecha_registro`, `activo`) VALUES
(22, 'noech1895@gmail.com', '$2y$10$aw.UQ/Ou3sKKgxeQ2jxdpOGb0giC.kAVt0rO79uC6iI5V0rZu4jTC', 'Noelia Chaparro', '932617775', 'Psicóloga', 'Todos los estudiantes', '2025-11-17 13:19:43', 1),
(37, 'nicoleeraychellvillacorta@gmail.com', '$2y$10$ysWbXK9CRmjjNMUkZ9jnXuzeQ1.lDATdEAmy8XHtDfE/Soi2qUWBS', 'Rosalia Cutipa Ramos', '948736473', 'Administrador(a)', '1A', '2025-12-08 23:17:31', 1),
(38, 'nicoleevillacorta419@gmail.com', '$2y$10$5Ozitr1Xz1KMG/kXOMz2r.YZz/yWviiVO8H97Sv5x97R3oSJbKyIO', 'Davida Gutierrez', '987654321', 'Tutor', '2C', '2025-12-08 23:36:39', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `descargas_fichas`
--

CREATE TABLE `descargas_fichas` (
  `id` int(11) NOT NULL,
  `id_estudiante` int(11) DEFAULT NULL,
  `nombre_estudiante` varchar(255) DEFAULT NULL,
  `fecha_descarga` datetime DEFAULT current_timestamp(),
  `usuario_descarga` varchar(255) DEFAULT NULL,
  `tipo_archivo` varchar(50) DEFAULT NULL,
  `email_usuario` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `descargas_fichas`
--

INSERT INTO `descargas_fichas` (`id`, `id_estudiante`, `nombre_estudiante`, `fecha_descarga`, `usuario_descarga`, `tipo_archivo`, `email_usuario`) VALUES
(26, 10, 'Rodrigo Alexander Villacorta Aparicio ', '2025-11-09 21:17:10', 'Jesus tutor', 'PDF', 'nicoleevillacorta419@gmail.com'),
(27, 10, 'Rodrigo Alexander Villacorta Aparicio ', '2025-11-09 21:21:18', 'Jesus tutor', 'PDF', 'nicoleevillacorta419@gmail.com'),
(28, 10, 'Rodrigo Alexander Villacorta Aparicio ', '2025-11-09 21:24:34', 'Jesus tutor', 'PDF', 'nicoleevillacorta419@gmail.com'),
(30, 10, 'Rodrigo Alexander Villacorta Aparicio ', '2025-11-09 22:19:57', 'Jesus tutor', 'PDF', 'nicoleevillacorta419@gmail.com'),
(31, 10, 'Rodrigo Alexander Villacorta Aparicio ', '2025-11-09 22:21:59', 'Jesus tutor', 'PDF', 'nicoleevillacorta419@gmail.com'),
(32, 10, 'Rodrigo Alexander Villacorta Aparicio ', '2025-11-09 22:27:24', 'Jesus tutor', 'PDF', 'nicoleevillacorta419@gmail.com'),
(33, 7, 'Falla Ccama Messi Ronaldo', '2025-11-09 23:43:24', 'Jesus tutor', 'PDF', 'nicoleevillacorta419@gmail.com'),
(34, 5, 'Quispe Villacorta Juanita Paula ', '2025-11-10 08:40:21', 'Jesus tutor', 'PDF', 'nicoleevillacorta419@gmail.com'),
(35, 10, 'Rodrigo Alexander Villacorta Aparicio ', '2025-11-10 08:47:28', 'Jesus tutor', 'PDF', 'nicoleevillacorta419@gmail.com'),
(36, 10, 'Rodrigo Alexander Villacorta Aparicio ', '2025-11-10 17:22:01', 'Susana Subdirectora', NULL, 'nicoleeraychellvillacorta@gmail.com'),
(37, 10, 'Rodrigo Alexander Villacorta Aparicio ', '2025-11-10 17:22:22', 'Susana Subdirectora', NULL, 'nicoleeraychellvillacorta@gmail.com'),
(38, 10, 'Rodrigo Alexander Villacorta Aparicio ', '2025-11-10 17:23:48', 'Susana Subdirectora', NULL, 'nicoleeraychellvillacorta@gmail.com'),
(39, 10, 'Rodrigo Alexander Villacorta Aparicio ', '2025-11-10 17:23:52', 'Susana Subdirectora', NULL, 'nicoleeraychellvillacorta@gmail.com'),
(40, 9, 'Atahualpa Condorcanqui Manuel Victor', '2025-11-10 20:12:01', 'Ashly Psicologa', 'PDF', '1543486@senati.pe'),
(41, 12, 'Cespedes Tapia Walter', '2025-11-10 20:21:12', 'Ashly Psicologa', 'PDF', '1543486@senati.pe'),
(42, 16, 'Atahualpa Ccama', '2025-11-11 08:44:40', 'Susana Subdirectora', NULL, 'nicoleeraychellvillacorta@gmail.com'),
(43, 14, 'Gomez Esquiagola Ashly Gheder', '2025-11-11 08:53:22', 'Jesus tutor', 'PDF', 'nicoleevillacorta419@gmail.com'),
(44, 16, 'Atahualpa Ccama', '2025-11-13 18:56:25', 'Susana Subdirectora', NULL, 'nicoleeraychellvillacorta@gmail.com'),
(45, 14, 'Gomez Esquiagola Ashly Gheder', '2025-11-17 08:23:00', 'Susana Subdirectora', NULL, 'nicoleeraychellvillacorta@gmail.com'),
(46, 14, 'Gomez Esquiagola Ashly Gheder', '2025-11-17 08:23:15', 'Susana Subdirectora', NULL, 'nicoleeraychellvillacorta@gmail.com'),
(47, 14, 'Gomez Esquiagola Ashly Gheder', '2025-11-17 08:25:17', 'Susana Subdirectora', NULL, 'nicoleeraychellvillacorta@gmail.com'),
(48, 10, 'Rodrigo Alexander Villacorta Aparicio ', '2025-11-17 08:37:39', 'Noelia Chaparro', 'PDF', 'noech1895@gmail.com'),
(49, 13, 'Rodriquez Valencia Frederick Luis', '2025-11-18 19:12:46', 'Juan Mamani', 'PDF', 'tutorCom@gamil.com'),
(50, 13, 'Rodriquez Valencia Frederick Luis', '2025-11-18 19:12:47', 'Juan Mamani', 'PDF', 'tutorCom@gamil.com'),
(51, 10, 'Rodrigo Alexander Villacorta Aparicio ', '2025-11-18 21:37:53', 'Susana Subdirectora', NULL, 'nicoleeraychellvillacorta@gmail.com'),
(52, 10, 'Rodrigo Alexander Villacorta Aparicio ', '2025-11-18 21:38:04', 'Susana Subdirectora', NULL, 'nicoleeraychellvillacorta@gmail.com'),
(53, 10, 'Rodrigo Alexander Villacorta Aparicio ', '2025-11-18 21:38:50', 'Susana Subdirectora', NULL, 'nicoleeraychellvillacorta@gmail.com'),
(54, 42, 'Aguilar Mamani, Julissa Noemí', '2025-11-19 16:12:10', 'Jesus tutor', 'PDF', 'nicoleevillacorta419@gmail.com'),
(55, 42, 'Aguilar Mamani, Julissa Noemí', '2025-11-19 17:41:26', 'Jesus tutor', 'PDF', 'nicoleevillacorta419@gmail.com'),
(56, 20, 'Flores Huamán, Ana Lucía', '2025-11-21 19:18:36', 'Susana Subdirectora', NULL, 'nicoleeraychellvillacorta@gmail.com'),
(57, 20, 'Flores Huamán, Ana Lucía', '2025-11-27 12:52:42', 'Noelia Chaparro', 'PDF', 'noech1895@gmail.com'),
(58, 20, 'Flores Huamán, Ana Lucía', '2025-12-08 18:58:49', 'Rosalia Cutipa Ramos', NULL, 'nicoleeraychellvillacorta@gmail.com'),
(59, 20, 'Flores Huamán, Ana Lucía', '2025-12-16 13:55:20', 'Rosalia Cutipa Ramos', NULL, 'nicoleeraychellvillacorta@gmail.com');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ficha_estudiante2`
--

CREATE TABLE `ficha_estudiante2` (
  `id` int(11) NOT NULL,
  `dni` varchar(8) NOT NULL,
  `nombre_completo` varchar(255) NOT NULL,
  `edad` int(11) NOT NULL,
  `grado` varchar(10) NOT NULL,
  `seccion` varchar(10) NOT NULL,
  `sexo` enum('Masculino','Femenino') NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `lugar_nacimiento` varchar(255) NOT NULL,
  `celular` varchar(9) DEFAULT NULL,
  `domicilio` text NOT NULL,
  `contacto_emergencia` varchar(255) NOT NULL,
  `padre_nombre` varchar(255) DEFAULT NULL,
  `padre_edad` int(11) DEFAULT NULL,
  `padre_instruccion` varchar(100) DEFAULT NULL,
  `padre_ocupacion` varchar(100) DEFAULT NULL,
  `padre_celular` varchar(9) DEFAULT NULL,
  `madre_nombre` varchar(255) DEFAULT NULL,
  `madre_edad` int(11) DEFAULT NULL,
  `madre_instruccion` varchar(100) DEFAULT NULL,
  `madre_ocupacion` varchar(100) DEFAULT NULL,
  `madre_celular` varchar(9) DEFAULT NULL,
  `convivencia` varchar(100) DEFAULT NULL,
  `situacion_entorno_familiar` text DEFAULT NULL,
  `problemas` text DEFAULT NULL,
  `deficiencia_comunicacion_hogar` text DEFAULT NULL,
  `apoyo_tareas` text DEFAULT NULL,
  `comentario_psicologa` text DEFAULT NULL,
  `diagnostico` text DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `total_reportes` int(11) DEFAULT 0,
  `estado_alerta` varchar(20) DEFAULT 'normal',
  `estado` varchar(20) DEFAULT 'activo',
  `fecha_solucionado` datetime DEFAULT NULL,
  `solucionado_por` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `ficha_estudiante2`
--

INSERT INTO `ficha_estudiante2` (`id`, `dni`, `nombre_completo`, `edad`, `grado`, `seccion`, `sexo`, `fecha_nacimiento`, `lugar_nacimiento`, `celular`, `domicilio`, `contacto_emergencia`, `padre_nombre`, `padre_edad`, `padre_instruccion`, `padre_ocupacion`, `padre_celular`, `madre_nombre`, `madre_edad`, `madre_instruccion`, `madre_ocupacion`, `madre_celular`, `convivencia`, `situacion_entorno_familiar`, `problemas`, `deficiencia_comunicacion_hogar`, `apoyo_tareas`, `comentario_psicologa`, `diagnostico`, `fecha_registro`, `fecha_actualizacion`, `total_reportes`, `estado_alerta`, `estado`, `fecha_solucionado`, `solucionado_por`) VALUES
(2, '29753580', 'Samira Ashly Lucero Gutierrez Luna', 16, '\"3\"', 'A', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-06 01:21:57', '2025-11-06 01:21:57', 0, 'normal', 'activo', NULL, NULL),
(3, '12345667', 'Carolina Solange Tapia Abril', 12, '\"1\"', 'A', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-06 16:55:32', '2025-11-06 16:55:32', 0, 'normal', 'activo', NULL, NULL),
(4, '7564528', 'Mamani Mamani Juan Alex', 17, '5', 'A', 'Masculino', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-06 17:04:59', '2025-11-06 17:04:59', 0, 'normal', 'activo', NULL, NULL),
(5, '65267919', 'Quispe Villacorta Juanita Paula ', 15, '4', 'C', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-07 02:56:21', '2025-12-08 20:51:22', 1, 'normal', 'activo', NULL, NULL),
(7, '3422522', 'Falla Ccama Messi Ronaldo', 12, '2', 'E', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-07 03:06:18', '2025-11-07 03:06:18', 0, 'normal', 'activo', NULL, NULL),
(11, '0647263', 'Cruz Hurtado Hilmer Edwin', 14, '3', 'D', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-07 21:53:11', '2025-11-07 21:53:11', 0, 'normal', 'activo', NULL, NULL),
(13, '1234567', 'Rodriquez Valencia Frederick Luis', 15, '4', 'E', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-10 17:05:11', '2025-12-08 20:51:22', 0, 'normal', 'activo', NULL, NULL),
(14, '9736256', 'Gomez Esquiagola Ashly Gheder', 13, '2', 'C', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-11 13:39:15', '2025-12-08 20:51:22', 8, 'critico', 'solucionado', NULL, NULL),
(16, '5625384', 'Atahualpa Ccama', 13, '2', 'C', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-11 13:41:34', '2025-12-08 20:51:22', 1, 'normal', 'activo', NULL, NULL),
(18, '76363292', 'Tapia Villacorta Jorde Eduardo', 12, '1', 'A', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:21:41', '2025-11-19 05:21:41', 0, 'normal', 'activo', NULL, NULL),
(19, '24783675', 'García López, Carlos Alberto', 12, '1', 'A', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:24:35', '2025-11-19 05:24:35', 0, 'normal', 'activo', NULL, NULL),
(20, '65427382', 'Flores Huamán, Ana Lucía', 12, '1', 'A', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:26:00', '2025-11-19 05:26:00', 0, 'normal', 'activo', NULL, NULL),
(21, '65479521', 'Pérez Quispe, José Manuel', 12, '1', 'B', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:26:29', '2025-11-19 05:26:29', 0, 'normal', 'activo', NULL, NULL),
(22, '63582936', 'Ramírez Soto, Daniela Alejandra', 12, '1', 'B', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:27:09', '2025-11-19 05:27:09', 0, 'normal', 'activo', NULL, NULL),
(23, '62864758', 'Torres Vargas, Luis Enrique', 12, '1', 'B', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:27:44', '2025-11-19 05:27:44', 0, 'normal', 'activo', NULL, NULL),
(24, '64789323', 'Sánchez Rojas, María Fernanda', 12, '1', 'B', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:28:10', '2025-11-19 05:28:10', 0, 'normal', 'activo', NULL, NULL),
(25, '63729492', 'Castro Mamani, Juan Diego', 12, '1', 'B', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:28:34', '2025-11-19 05:28:34', 0, 'normal', 'activo', NULL, NULL),
(26, '63728239', 'Ramos Chávez, Sofía Valentina', 12, '1', 'A', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:29:10', '2025-11-19 05:29:10', 0, 'normal', 'activo', NULL, NULL),
(27, '63748233', 'Vásquez Ccayo, Miguel Ángel', 12, '1', 'C', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:33:33', '2025-11-19 05:33:33', 0, 'normal', 'activo', NULL, NULL),
(28, '76253243', 'Ruiz Cárdenas, Karla Nicol', 12, '1', 'C', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:36:37', '2025-11-19 05:36:37', 0, 'normal', 'activo', NULL, NULL),
(29, '62749234', 'Fernández Poma, Diego Armando', 12, '1', 'C', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:37:12', '2025-11-19 05:37:12', 0, 'normal', 'activo', NULL, NULL),
(30, '76492723', 'Morales Yupanqui, Andrea Paola', 12, '1', 'C', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:37:46', '2025-11-19 05:37:46', 0, 'normal', 'activo', NULL, NULL),
(31, '7369233', 'Chávez Gutiérrez, Bruno Sebastián', 12, '1', 'C', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:38:07', '2025-11-19 05:38:07', 0, 'normal', 'activo', NULL, NULL),
(32, '7328242', 'Gonzales Huayta, Fiorella Milagros', 12, '1', 'D', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:38:39', '2025-11-19 05:38:39', 0, 'normal', 'activo', NULL, NULL),
(33, '72923741', 'Rojas Paredes, Pedro Antonio', 12, '1', 'D', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:39:14', '2025-11-19 05:39:14', 0, 'normal', 'activo', NULL, NULL),
(34, '7283244', 'Mendoza Allcca, Camila Ariana', 12, '1', 'D', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:39:56', '2025-11-19 05:39:56', 0, 'normal', 'activo', NULL, NULL),
(35, '73827462', 'Aquino Luján, Adrián Jesús', 12, '1', 'D', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:40:32', '2025-11-19 05:40:32', 0, 'normal', 'activo', NULL, NULL),
(36, '62532833', 'Córdoba Huanca, Thalía Alexandra', 12, '1', 'D', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:41:13', '2025-11-19 05:41:13', 0, 'normal', 'activo', NULL, NULL),
(37, '7236233', 'Valverde Valenzuela, Rodrigo Esteban', 13, '2', 'A', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:41:38', '2025-11-19 05:41:38', 0, 'normal', 'activo', NULL, NULL),
(38, '62781312', 'Salazar Ccapa, Milagros Camila', 13, '2', 'A', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:42:03', '2025-11-19 05:42:03', 0, 'normal', 'activo', NULL, NULL),
(39, '72325264', 'Bravo Oré, Cristian Eduardo', 13, '2', 'A', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:42:42', '2025-11-19 05:42:42', 0, 'normal', 'activo', NULL, NULL),
(40, '76721572', 'Peña Cutipa, Natalia Kiara', 13, '2', 'A', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:43:12', '2025-11-19 05:43:12', 0, 'normal', 'activo', NULL, NULL),
(41, '6372632', 'Villanueva Coaquira, Diego Alejandro', 13, '2', 'C', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:43:40', '2025-11-19 05:43:40', 0, 'normal', 'activo', NULL, NULL),
(42, '7263274', 'Aguilar Mamani, Julissa Noemí', 13, '2', 'C', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:44:03', '2025-12-16 19:03:37', 2, 'normal', 'activo', NULL, NULL),
(43, '5673824', 'Cruz Ponce, Juan Pablo', 13, '2', 'B', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:44:25', '2025-11-19 05:44:25', 0, 'normal', 'activo', NULL, NULL),
(44, '67273131', 'Huamán Quispe, Lisseth Carolina', 13, '2', 'B', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:45:39', '2025-11-19 05:45:39', 0, 'normal', 'activo', NULL, NULL),
(45, '7632742', 'Cáceres Huerta, Ian Mauricio', 13, '2', 'B', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:46:07', '2025-11-19 05:46:07', 0, 'normal', 'activo', NULL, NULL),
(46, '6573237', 'Bautista Ccallo, Alessandra Sofía', 13, '2', 'B', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:46:40', '2025-11-19 05:46:40', 0, 'normal', 'activo', NULL, NULL),
(47, '8236482', 'Soto Chura, Martín Alexis', 13, '2', 'C', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:47:21', '2025-11-19 05:47:21', 0, 'normal', 'activo', NULL, NULL),
(48, '82736483', 'López Hancco, Briana Fátima', 13, '2', 'C', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:47:57', '2025-11-19 05:47:57', 0, 'normal', 'activo', NULL, NULL),
(49, '7162843', 'Arias Sullca, Kevin Andrés', 13, '2', 'E', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:48:46', '2025-11-19 05:48:46', 0, 'normal', 'activo', NULL, NULL),
(50, '76272742', 'Medina Quenta, Valery Antonella', 13, '1', 'E', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:49:25', '2025-11-19 05:49:25', 0, 'normal', 'activo', NULL, NULL),
(51, '27346873', 'Salinas Chambi, José Carlos', 13, '2', 'E', '', '0000-00-00', '', '', '', '', '', 0, '0', '', '', '', 0, '', '', '', '', '', '', '', '', '', '', '2025-11-19 05:50:07', '2025-11-19 05:50:07', 0, 'normal', 'activo', NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial_estudiantes`
--

CREATE TABLE `historial_estudiantes` (
  `id` int(11) NOT NULL,
  `estudiante_id` int(11) DEFAULT NULL,
  `dni` varchar(20) DEFAULT NULL,
  `nombre_completo` varchar(255) DEFAULT NULL,
  `grado` varchar(10) DEFAULT NULL,
  `seccion` varchar(10) DEFAULT NULL,
  `total_reportes` int(11) DEFAULT NULL,
  `estado_alerta` varchar(50) DEFAULT NULL,
  `fecha_eliminacion` datetime DEFAULT current_timestamp(),
  `eliminado_por` varchar(100) DEFAULT NULL,
  `motivo` varchar(255) DEFAULT 'Solucionado'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notificaciones2`
--

CREATE TABLE `notificaciones2` (
  `id` int(11) NOT NULL,
  `nombre_tutor` varchar(255) NOT NULL,
  `cargo` varchar(50) NOT NULL,
  `gradoSeccion` varchar(50) NOT NULL,
  `email_tutor` varchar(255) NOT NULL,
  `estado` varchar(20) DEFAULT 'pendiente',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reportes_tutores1`
--

CREATE TABLE `reportes_tutores1` (
  `id` int(11) NOT NULL,
  `nombre_tutor` varchar(255) NOT NULL,
  `gradoSeccion` varchar(50) NOT NULL,
  `fecha` date NOT NULL,
  `hora` time DEFAULT NULL,
  `descripcion` text NOT NULL,
  `nombre_estudiante` varchar(255) NOT NULL,
  `dni_estudiante` varchar(20) DEFAULT NULL,
  `grado_seccion_estudiante` varchar(50) NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `estado` enum('pendiente','revisado','atendido') DEFAULT 'pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `reportes_tutores1`
--

INSERT INTO `reportes_tutores1` (`id`, `nombre_tutor`, `gradoSeccion`, `fecha`, `hora`, `descripcion`, `nombre_estudiante`, `dni_estudiante`, `grado_seccion_estudiante`, `fecha_creacion`, `estado`) VALUES
(12, 'Jesus tutor', '2C', '2025-11-13', '18:48:00', 'Dijo una mala palabra', 'Atahualpa Ccama', '5625384', '2C', '2025-11-13 23:50:55', 'pendiente'),
(15, 'Jesus tutor', '2C', '2025-11-17', '09:12:00', 'falto al respeto', 'Rodrigo Alexander Villacorta Aparicio ', '74651760', '1A', '2025-11-17 14:13:11', 'pendiente'),
(16, 'Juan Mamani', '4E', '2025-11-18', '19:13:00', 'Le grito a una compañera', 'Gomez Esquiagola Ashly Gheder', '9736256', '2C', '2025-11-19 00:14:27', 'pendiente'),
(17, 'Jesus tutor', '2C', '2025-11-19', '00:03:00', 'pego a una compañera', 'Gomez Esquiagola Ashly Gheder', '9736256', '2C', '2025-11-19 05:04:01', 'pendiente'),
(18, 'Jesus tutor', '2C', '2025-11-19', '00:04:00', 'Le falto al respeto a su profesora', 'Gomez Esquiagola Ashly Gheder', '9736256', '2C', '2025-11-19 05:04:25', 'pendiente'),
(19, 'Jesus tutor', '2C', '2025-11-19', '00:50:00', 'pego a un compañero', 'Gomez Esquiagola Ashly Gheder', '9736256', '2C', '2025-11-19 05:51:19', 'pendiente'),
(20, 'Jesus tutor', '2C', '2025-11-19', '00:51:00', 'estuvo fumando en el colegio', 'Gomez Esquiagola Ashly Gheder', '9736256', '2C', '2025-11-19 05:51:38', 'pendiente'),
(21, 'Jesus tutor', '2C', '2025-11-19', '00:51:00', 'estuvo planchandose el cabello en hora de clase', 'Gomez Esquiagola Ashly Gheder', '9736256', '2C', '2025-11-19 05:52:16', 'pendiente'),
(22, 'Jesus tutor', '2C', '2025-11-19', '11:08:00', 'Le pego a un compañero', 'Gomez Esquiagola Ashly Gheder', '9736256', '2C', '2025-11-19 16:08:22', 'pendiente'),
(23, 'Jesus tutor', '2C', '2025-11-19', '11:08:00', 'le grito a la profesora', 'Gomez Esquiagola Ashly Gheder', '9736256', '2C', '2025-11-19 16:08:45', 'pendiente'),
(24, 'Jesus tutor', '2C', '2025-11-19', '11:19:00', 'Insulto a una compañera', 'Aguilar Mamani, Julissa Noemí', '7263274', '2C', '2025-11-19 16:20:14', 'pendiente'),
(25, 'Jesus tutor', '2C', '2025-11-19', '11:20:00', 'le pego a su compañera', 'Aguilar Mamani, Julissa Noemí', '7263274', '2C', '2025-11-19 16:20:34', 'pendiente'),
(26, 'Jesus tutor', '2C', '2025-11-19', '13:23:00', 'Le pego a su compañera ', 'Quispe Villacorta Juanita Paula ', '65267919', '4C', '2025-11-19 18:24:16', 'pendiente');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reuniones1`
--

CREATE TABLE `reuniones1` (
  `id` int(11) NOT NULL,
  `fecha` datetime NOT NULL,
  `nota` text NOT NULL,
  `vista` enum('si','no') DEFAULT 'no',
  `tipo_reunion` enum('padres','docentes','administrativa','general') DEFAULT 'general',
  `grado_seccion` varchar(50) DEFAULT NULL,
  `responsable` varchar(255) DEFAULT NULL,
  `duracion_minutos` int(11) DEFAULT NULL,
  `ubicacion` varchar(255) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `reuniones1`
--

INSERT INTO `reuniones1` (`id`, `fecha`, `nota`, `vista`, `tipo_reunion`, `grado_seccion`, `responsable`, `duracion_minutos`, `ubicacion`, `fecha_creacion`, `fecha_actualizacion`) VALUES
(3, '2025-11-05 11:58:00', 'reunion con sebas', '', 'general', NULL, NULL, NULL, NULL, '2025-11-05 16:56:00', '2025-11-05 16:56:00'),
(6, '2025-12-09 12:07:00', 'Hablar con la madre de un estudiante', '', 'general', NULL, NULL, NULL, NULL, '2025-12-09 00:08:21', '2025-12-09 00:08:21');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitudes1`
--

CREATE TABLE `solicitudes1` (
  `id` int(11) NOT NULL,
  `solicitud_id` int(11) DEFAULT NULL,
  `estado_anterior` varchar(50) DEFAULT NULL,
  `estado_nuevo` varchar(50) DEFAULT NULL,
  `usuario` varchar(255) DEFAULT NULL,
  `fecha_cambio` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `datos1`
--
ALTER TABLE `datos1`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indices de la tabla `descargas_fichas`
--
ALTER TABLE `descargas_fichas`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `ficha_estudiante2`
--
ALTER TABLE `ficha_estudiante2`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `dni` (`dni`);

--
-- Indices de la tabla `historial_estudiantes`
--
ALTER TABLE `historial_estudiantes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `estudiante_id` (`estudiante_id`),
  ADD KEY `dni` (`dni`),
  ADD KEY `fecha_eliminacion` (`fecha_eliminacion`);

--
-- Indices de la tabla `notificaciones2`
--
ALTER TABLE `notificaciones2`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `reportes_tutores1`
--
ALTER TABLE `reportes_tutores1`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `reuniones1`
--
ALTER TABLE `reuniones1`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `solicitudes1`
--
ALTER TABLE `solicitudes1`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `datos1`
--
ALTER TABLE `datos1`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT de la tabla `descargas_fichas`
--
ALTER TABLE `descargas_fichas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT de la tabla `ficha_estudiante2`
--
ALTER TABLE `ficha_estudiante2`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT de la tabla `historial_estudiantes`
--
ALTER TABLE `historial_estudiantes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `notificaciones2`
--
ALTER TABLE `notificaciones2`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reportes_tutores1`
--
ALTER TABLE `reportes_tutores1`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT de la tabla `reuniones1`
--
ALTER TABLE `reuniones1`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `solicitudes1`
--
ALTER TABLE `solicitudes1`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
