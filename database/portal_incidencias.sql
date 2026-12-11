-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 11-12-2026 a las 13:43:54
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
-- Base de datos: `portal_incidencias`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias`
--

CREATE TABLE `categorias` (
  `id_categoria` smallint(5) UNSIGNED NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `categorias`
--

INSERT INTO `categorias` (`id_categoria`, `nombre`, `descripcion`) VALUES
(1, 'Equipos', 'Ordenadores y periféricos'),
(2, 'Redes', 'Conectividad y Wi-Fi'),
(3, 'Software', 'Aplicaciones instaladas'),
(4, 'Accesos', 'Cuentas y credenciales');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `comentarios`
--

CREATE TABLE `comentarios` (
  `id_comentario` int(10) UNSIGNED NOT NULL,
  `id_incidencia` int(10) UNSIGNED NOT NULL,
  `id_usuario` int(10) UNSIGNED NOT NULL,
  `contenido` text NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `comentarios`
--

INSERT INTO `comentarios` (`id_comentario`, `id_incidencia`, `id_usuario`, `contenido`, `fecha`) VALUES
(1, 2, 2, 'Se está revisando el punto de acceso.', '2026-11-03 11:20:00'),
(2, 2, 4, 'El problema continúa en la sala.', '2026-11-03 12:05:00'),
(3, 3, 2, 'Se ha actualizado la aplicación.', '2026-11-04 13:40:00'),
(4, 4, 4, 'Confirmo que puedo acceder.', '2026-11-06 13:05:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estados`
--

CREATE TABLE `estados` (
  `id_estado` smallint(5) UNSIGNED NOT NULL,
  `nombre` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `estados`
--

INSERT INTO `estados` (`id_estado`, `nombre`) VALUES
(1, 'Abierta'),
(4, 'Cerrada'),
(2, 'En curso'),
(3, 'Resuelta');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historial_estados`
--

CREATE TABLE `historial_estados` (
  `id_cambio` int(10) UNSIGNED NOT NULL,
  `id_incidencia` int(10) UNSIGNED NOT NULL,
  `id_estado_anterior` smallint(5) UNSIGNED DEFAULT NULL,
  `id_estado_nuevo` smallint(5) UNSIGNED NOT NULL,
  `id_usuario` int(10) UNSIGNED NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `observacion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `historial_estados`
--

INSERT INTO `historial_estados` (`id_cambio`, `id_incidencia`, `id_estado_anterior`, `id_estado_nuevo`, `id_usuario`, `fecha`, `observacion`) VALUES
(1, 2, 1, 2, 2, '2026-11-03 11:00:00', 'Asignada al técnico'),
(2, 3, 1, 2, 2, '2026-11-04 12:00:00', 'Inicio de revisión'),
(3, 3, 2, 3, 2, '2026-11-04 13:35:00', 'Solución aplicada'),
(4, 4, 1, 2, 2, '2026-11-05 09:00:00', 'Revisión de la cuenta'),
(5, 4, 2, 3, 2, '2026-11-06 12:40:00', 'Acceso recuperado'),
(6, 4, 3, 4, 1, '2026-11-06 13:10:00', 'Cierre confirmado'),
(7, 6, 1, 2, 2, '2026-11-08 09:30:00', 'Solicitud aceptada'),
(8, 7, NULL, 1, 3, '2026-11-27 15:48:44', 'Incidencia creada'),
(9, 8, NULL, 1, 4, '2026-11-30 13:33:51', 'Incidencia creada'),
(10, 9, NULL, 1, 4, '2026-11-30 14:09:23', 'Incidencia creada');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `incidencias`
--

CREATE TABLE `incidencias` (
  `id_incidencia` int(10) UNSIGNED NOT NULL,
  `titulo` varchar(150) NOT NULL,
  `descripcion` text NOT NULL,
  `id_categoria` smallint(5) UNSIGNED NOT NULL,
  `id_estado` smallint(5) UNSIGNED NOT NULL,
  `id_creador` int(10) UNSIGNED NOT NULL,
  `id_tecnico` int(10) UNSIGNED DEFAULT NULL,
  `prioridad` enum('baja','media','alta') NOT NULL DEFAULT 'media',
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_cierre` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `incidencias`
--

INSERT INTO `incidencias` (`id_incidencia`, `titulo`, `descripcion`, `id_categoria`, `id_estado`, `id_creador`, `id_tecnico`, `prioridad`, `fecha_creacion`, `fecha_cierre`) VALUES
(1, 'Impresora no responde', 'La impresora del aula 2 no imprime.', 1, 1, 3, NULL, 'media', '2026-11-02 09:15:00', NULL),
(2, 'Sin conexión Wi-Fi', 'No hay conectividad en la sala de reuniones.', 2, 2, 4, 2, 'alta', '2026-11-03 10:00:00', NULL),
(3, 'Error al abrir hojas de cálculo', 'La aplicación muestra un aviso al abrir ficheros.', 3, 3, 3, 2, 'media', '2026-11-04 11:30:00', NULL),
(4, 'Restablecer acceso', 'No es posible entrar a la intranet.', 4, 4, 4, 2, 'baja', '2026-11-05 08:45:00', '2026-11-06 13:10:00'),
(5, 'Ratón defectuoso', 'El botón izquierdo funciona de forma intermitente.', 1, 1, 4, NULL, 'baja', '2026-11-07 12:00:00', NULL),
(6, 'Instalación de software', 'Solicito instalación de una herramienta autorizada.', 3, 2, 3, 2, 'media', '2026-11-08 09:00:00', NULL),
(7, 'NuevaIncidencia', 'Esta es nueva por mí.', 4, 1, 3, NULL, '', '2026-11-27 15:48:44', NULL),
(8, 'NuevaIncidenciaPablo', 'POST con CSRF', 1, 1, 4, NULL, 'baja', '2026-11-30 13:33:51', NULL),
(9, 'PruEba HTML', '<h1>Hola, bienvenido a mi página web.</h1>', 4, 1, 4, NULL, 'alta', '2026-11-30 14:09:23', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id_rol` smallint(5) UNSIGNED NOT NULL,
  `nombre` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id_rol`, `nombre`) VALUES
(1, 'administrador'),
(3, 'empleado'),
(2, 'tecnico');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `id_rol` smallint(5) UNSIGNED NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `fecha_alta` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre`, `email`, `password_hash`, `id_rol`, `activo`, `fecha_alta`) VALUES
(1, 'Laura Administración', 'admin@ejemplo.test', '$2y$12$u0apJ.Kw6o67hr0/TbmOUeBTDCRNIv9C64C3ajAqS8z1cBb8E6N/i', 1, 1, '2026-11-25 14:37:19'),
(2, 'Mario Técnico', 'tecnico@ejemplo.test', '$2y$12$u0apJ.Kw6o67hr0/TbmOUeBTDCRNIv9C64C3ajAqS8z1cBb8E6N/i', 2, 1, '2026-11-25 14:37:19'),
(3, 'Elena Empleada', 'elena@ejemplo.test', '$2y$12$u0apJ.Kw6o67hr0/TbmOUeBTDCRNIv9C64C3ajAqS8z1cBb8E6N/i', 3, 1, '2026-11-25 14:37:19'),
(4, 'Pablo Empleado', 'pablo@ejemplo.test', '$2y$12$u0apJ.Kw6o67hr0/TbmOUeBTDCRNIv9C64C3ajAqS8z1cBb8E6N/i', 3, 1, '2026-11-25 14:37:19'),
(5, 'Usuario Inactivo', 'inactivo@ejemplo.test', '$2y$12$u0apJ.Kw6o67hr0/TbmOUeBTDCRNIv9C64C3ajAqS8z1cBb8E6N/i', 3, 0, '2026-11-25 14:37:19'),
(6, 'adkfskfarg amdfgrwgia', 'm@gmail.com', '$2y$10$Pwx1mtrSFz0WkxZpP50YV.RbtJu86X4Wsc2U4mobo8yoAC304mufy', 3, 1, '2026-11-27 15:02:04');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `categorias`
--
ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id_categoria`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `comentarios`
--
ALTER TABLE `comentarios`
  ADD PRIMARY KEY (`id_comentario`),
  ADD KEY `fk_com_inc` (`id_incidencia`),
  ADD KEY `fk_com_usuario` (`id_usuario`);

--
-- Indices de la tabla `estados`
--
ALTER TABLE `estados`
  ADD PRIMARY KEY (`id_estado`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `historial_estados`
--
ALTER TABLE `historial_estados`
  ADD PRIMARY KEY (`id_cambio`),
  ADD KEY `fk_hist_inc` (`id_incidencia`),
  ADD KEY `fk_hist_ant` (`id_estado_anterior`),
  ADD KEY `fk_hist_nuevo` (`id_estado_nuevo`),
  ADD KEY `fk_hist_usuario` (`id_usuario`);

--
-- Indices de la tabla `incidencias`
--
ALTER TABLE `incidencias`
  ADD PRIMARY KEY (`id_incidencia`),
  ADD KEY `fk_inc_cat` (`id_categoria`),
  ADD KEY `ix_inc_estado` (`id_estado`),
  ADD KEY `ix_inc_creador` (`id_creador`),
  ADD KEY `ix_inc_tecnico` (`id_tecnico`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_usuarios_roles` (`id_rol`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id_categoria` smallint(5) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `comentarios`
--
ALTER TABLE `comentarios`
  MODIFY `id_comentario` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `estados`
--
ALTER TABLE `estados`
  MODIFY `id_estado` smallint(5) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `historial_estados`
--
ALTER TABLE `historial_estados`
  MODIFY `id_cambio` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `incidencias`
--
ALTER TABLE `incidencias`
  MODIFY `id_incidencia` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id_rol` smallint(5) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `comentarios`
--
ALTER TABLE `comentarios`
  ADD CONSTRAINT `fk_com_inc` FOREIGN KEY (`id_incidencia`) REFERENCES `incidencias` (`id_incidencia`),
  ADD CONSTRAINT `fk_com_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `historial_estados`
--
ALTER TABLE `historial_estados`
  ADD CONSTRAINT `fk_hist_ant` FOREIGN KEY (`id_estado_anterior`) REFERENCES `estados` (`id_estado`),
  ADD CONSTRAINT `fk_hist_inc` FOREIGN KEY (`id_incidencia`) REFERENCES `incidencias` (`id_incidencia`),
  ADD CONSTRAINT `fk_hist_nuevo` FOREIGN KEY (`id_estado_nuevo`) REFERENCES `estados` (`id_estado`),
  ADD CONSTRAINT `fk_hist_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `incidencias`
--
ALTER TABLE `incidencias`
  ADD CONSTRAINT `fk_inc_cat` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id_categoria`),
  ADD CONSTRAINT `fk_inc_creador` FOREIGN KEY (`id_creador`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `fk_inc_estado` FOREIGN KEY (`id_estado`) REFERENCES `estados` (`id_estado`),
  ADD CONSTRAINT `fk_inc_tecnico` FOREIGN KEY (`id_tecnico`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuarios_roles` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
