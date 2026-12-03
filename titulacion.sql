-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost
-- Tiempo de generación: 30-11-2026 a las 17:12:04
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
-- Base de datos: `titulacion`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `condicional`
--

CREATE TABLE `condicional` (
  `id` int(11) NOT NULL,
  `flujo` varchar(3) DEFAULT NULL,
  `proceso` varchar(3) DEFAULT NULL,
  `si` varchar(3) DEFAULT NULL,
  `no` varchar(3) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `condicional`
--

INSERT INTO `condicional` (`id`, `flujo`, `proceso`, `si`, `no`) VALUES
(1, 'f1', 'p3', 'p5', 'p4'),
(2, 'f1', 'p6', 'p7', 'p4'),
(3, 'f1', 'p9', 'p11', 'p10');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `documento`
--

CREATE TABLE `documento` (
  `id_documento` int(11) NOT NULL,
  `id_proyecto` int(11) NOT NULL,
  `etapa` enum('PERFIL','SUBSANACION','BORRADOR','CORREGIDO') NOT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `ruta_pdf` varchar(255) NOT NULL,
  `fecha_subida` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `flujo_proceso`
--

CREATE TABLE `flujo_proceso` (
  `id` int(11) NOT NULL,
  `flujo` varchar(3) DEFAULT NULL,
  `proceso` varchar(3) DEFAULT NULL,
  `proceso_siguiente` varchar(3) DEFAULT NULL,
  `tipo` varchar(1) DEFAULT NULL,
  `rol_id` int(11) DEFAULT NULL,
  `pantalla` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `flujo_proceso`
--

INSERT INTO `flujo_proceso` (`id`, `flujo`, `proceso`, `proceso_siguiente`, `tipo`, `rol_id`, `pantalla`) VALUES
(1, 'f1', 'p1', 'p2', 'i', 1, 'registro'),
(2, 'f1', 'p2', 'p3', 'p', 2, 'verificacion'),
(3, 'f1', 'p3', NULL, 'c', 2, 'cumple_requisitos'),
(4, 'f1', 'p4', 'p2', 'p', 1, 'subsanacion'),
(5, 'f1', 'p5', 'p6', 'p', 3, 'revision'),
(6, 'f1', 'p6', NULL, 'c', 3, 'otorga_aval'),
(7, 'f1', 'p7', 'p8', 'p', 4, 'designacion'),
(8, 'f1', 'p8', 'p9', 'p', 5, 'evaluacion'),
(9, 'f1', 'p9', NULL, 'c', 5, 'aprobar_proyecto'),
(10, 'f1', 'p10', 'p8', 'p', 1, 'correccion'),
(11, 'f1', 'p11', NULL, 'f', 4, 'aprobacion_final');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial`
--

CREATE TABLE `historial` (
  `id` int(11) NOT NULL,
  `nro_tramite` int(11) NOT NULL,
  `flujo` varchar(3) DEFAULT NULL,
  `proceso` varchar(3) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha_ini` datetime DEFAULT NULL,
  `fecha_fin` datetime DEFAULT NULL,
  `observacion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `postulante`
--

CREATE TABLE `postulante` (
  `matricula` varchar(10) NOT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `carrera` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `postulante`
--

INSERT INTO `postulante` (`matricula`, `usuario_id`, `carrera`) VALUES
('2021001', 1, 'informatica'),
('2021002', 2, 'estadistica');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proyecto`
--

CREATE TABLE `proyecto` (
  `id_proyecto` int(11) NOT NULL,
  `nro_tramite` int(11) NOT NULL,
  `id_postulante` varchar(10) DEFAULT NULL,
  `tutor_id` int(11) DEFAULT NULL,
  `tutor` varchar(100) DEFAULT NULL,
  `titulo` varchar(200) DEFAULT NULL,
  `modalidad` enum('TESIS','PROYECTO','TRABAJO DIRIGIDO') NOT NULL,
  `estado_academico` varchar(30) NOT NULL DEFAULT 'EN_PROCESO'
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rol`
--

CREATE TABLE `rol` (
  `id` int(11) NOT NULL,
  `nombre` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `rol`
--

INSERT INTO `rol` (`id`, `nombre`) VALUES
(4, 'direccion'),
(2, 'kardex'),
(1, 'postulante'),
(5, 'tribunal'),
(3, 'tutor');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tribunal`
--

CREATE TABLE `tribunal` (
  `id_tribunal` int(11) NOT NULL,
  `id_proyecto` int(11) NOT NULL,
  `docente_id` int(11) NOT NULL,
  `cargo` enum('PRESIDENTE','SECRETARIO','VOCAL') NOT NULL,
  `dictamen` enum('PENDIENTE','APROBADO','OBSERVADO') NOT NULL DEFAULT 'PENDIENTE',
  `observacion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `apellido` varchar(100) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `contrasena` varchar(20) NOT NULL,
  `rol_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`id`, `nombre`, `apellido`, `correo`, `contrasena`, `rol_id`) VALUES
(1, 'Juan', 'Perez', 'juan.perez@example.com', '12345', 1),
(2, 'Luisa', 'Fernandez', 'luisa.fernandez@example.com', '12345', 1),
(3, 'Maria', 'Gomez', 'maria.gomez@example.com', '12345', 2),
(4, 'Carlos', 'Lopez', 'carlos.lopez@example.com', '12345', 3),
(5, 'Ana', 'Martinez', 'ana.martinez@example.com', '12345', 4),
(6, 'Luis', 'Ramirez', 'luis.ramirez@example.com', '12345', 5);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `condicional`
--
ALTER TABLE `condicional`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `documento`
--
ALTER TABLE `documento`
  ADD PRIMARY KEY (`id_documento`),
  ADD KEY `id_proyecto` (`id_proyecto`);

--
-- Indices de la tabla `flujo_proceso`
--
ALTER TABLE `flujo_proceso`
  ADD PRIMARY KEY (`id`),
  ADD KEY `rol_id` (`rol_id`);

--
-- Indices de la tabla `historial`
--
ALTER TABLE `historial`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `idx_historial_tramite` (`nro_tramite`,`fecha_fin`);

--
-- Indices de la tabla `postulante`
--
ALTER TABLE `postulante`
  ADD PRIMARY KEY (`matricula`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `proyecto`
--
ALTER TABLE `proyecto`
  ADD PRIMARY KEY (`id_proyecto`),
  ADD UNIQUE KEY `nro_tramite` (`nro_tramite`),
  ADD KEY `id_postulante` (`id_postulante`),
  ADD KEY `fk_proyecto_tutor` (`tutor_id`);

--
-- Indices de la tabla `rol`
--
ALTER TABLE `rol`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `tribunal`
--
ALTER TABLE `tribunal`
  ADD PRIMARY KEY (`id_tribunal`),
  ADD KEY `id_proyecto` (`id_proyecto`),
  ADD KEY `docente_id` (`docente_id`);

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `correo` (`correo`),
  ADD KEY `rol_id` (`rol_id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `condicional`
--
ALTER TABLE `condicional`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `documento`
--
ALTER TABLE `documento`
  MODIFY `id_documento` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `flujo_proceso`
--
ALTER TABLE `flujo_proceso`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT de la tabla `historial`
--
ALTER TABLE `historial`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `proyecto`
--
ALTER TABLE `proyecto`
  MODIFY `id_proyecto` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `rol`
--
ALTER TABLE `rol`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `tribunal`
--
ALTER TABLE `tribunal`
  MODIFY `id_tribunal` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuario`
--
ALTER TABLE `usuario`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `documento`
--
ALTER TABLE `documento`
  ADD CONSTRAINT `documento_ibfk_1` FOREIGN KEY (`id_proyecto`) REFERENCES `proyecto` (`id_proyecto`);

--
-- Filtros para la tabla `flujo_proceso`
--
ALTER TABLE `flujo_proceso`
  ADD CONSTRAINT `flujo_proceso_ibfk_1` FOREIGN KEY (`rol_id`) REFERENCES `rol` (`id`);

--
-- Filtros para la tabla `historial`
--
ALTER TABLE `historial`
  ADD CONSTRAINT `historial_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuario` (`id`);

--
-- Filtros para la tabla `postulante`
--
ALTER TABLE `postulante`
  ADD CONSTRAINT `postulante_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuario` (`id`);

--
-- Filtros para la tabla `proyecto`
--
ALTER TABLE `proyecto`
  ADD CONSTRAINT `fk_proyecto_tutor` FOREIGN KEY (`tutor_id`) REFERENCES `usuario` (`id`),
  ADD CONSTRAINT `proyecto_ibfk_1` FOREIGN KEY (`id_postulante`) REFERENCES `postulante` (`matricula`);

--
-- Filtros para la tabla `tribunal`
--
ALTER TABLE `tribunal`
  ADD CONSTRAINT `tribunal_ibfk_1` FOREIGN KEY (`id_proyecto`) REFERENCES `proyecto` (`id_proyecto`),
  ADD CONSTRAINT `tribunal_ibfk_2` FOREIGN KEY (`docente_id`) REFERENCES `usuario` (`id`);

--
-- Filtros para la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD CONSTRAINT `usuario_ibfk_1` FOREIGN KEY (`rol_id`) REFERENCES `rol` (`id`);

-- ACTUALIZACION PARTE 4: PROCESOS P5 A P11


UPDATE condicional
SET si = 'p7', no = 'p4'
WHERE flujo = 'f1' AND proceso = 'p6';

INSERT INTO usuario (nombre, apellido, correo, contrasena, rol_id)
SELECT 'Pedro', 'Quispe', 'pedro.quispe@example.com', '12345', 5
WHERE NOT EXISTS (
    SELECT 1 FROM usuario
    WHERE correo = 'pedro.quispe@example.com'
);

INSERT INTO usuario (nombre, apellido, correo, contrasena, rol_id)
SELECT 'Rosa', 'Mamani', 'rosa.mamani@example.com', '12345', 5
WHERE NOT EXISTS (
    SELECT 1 FROM usuario
    WHERE correo = 'rosa.mamani@example.com'
);

INSERT INTO usuario (nombre, apellido, correo, contrasena, rol_id)
SELECT 'Diego', 'Condori', 'diego.condori@example.com', '12345', 5
WHERE NOT EXISTS (
    SELECT 1 FROM usuario
    WHERE correo = 'diego.condori@example.com'
);

-- --------------------------------------------------------

--
-- Borradores de las pantallas de proceso (datos al retroceder con "Anterior")
--

CREATE TABLE IF NOT EXISTS `proceso_datos` (
  `nro_tramite` int(11) NOT NULL,
  `flujo` varchar(3) NOT NULL,
  `proceso` varchar(3) NOT NULL,
  `datos` text NOT NULL,
  `fecha_actualizacion` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`nro_tramite`,`flujo`,`proceso`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

COMMIT;




/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
