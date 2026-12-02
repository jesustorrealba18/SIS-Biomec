-- =====================================================================
-- 009: ALINEACION DE ESQUEMA PARA LOS MODULOS DEL EQUIPO
-- (CargaBienestar, Lesiones, Representantes, Entrenador, Asignacion,
--  Horarios, Marcas, Grupos). Generada comparando el codigo en src/
--  contra migrations/sis_natacion_vacia.sql, el backup SGRD y
--  dump_natacion_estructura.sql. Idempotente (IF NOT EXISTS).
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `recomendaciones_carga` (
  `id_recomendacion` int(11) NOT NULL,
  `id_atleta` int(11) NOT NULL,
  `fecha` datetime DEFAULT current_timestamp(),
  `tipo` varchar(50) NOT NULL COMMENT 'Ej. SOBRECARGA, RECUPERACION, FATIGA',
  `mensaje` text NOT NULL,
  `leida` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `telemetria_live` (
  `id_live` int(11) NOT NULL AUTO_INCREMENT,
  `id_atleta` int(11) NOT NULL,
  `distancia_total` int(11) NOT NULL,
  `tipo_piscina` enum('25m','50m') NOT NULL,
  `estilo` enum('Libre','Espalda','Braza','Mariposa','Combinado') NOT NULL,
  `estado_carrera` enum('esperando','en_curso','finalizado') NOT NULL DEFAULT 'esperando',
  `inicio_timestamp_ms` double DEFAULT NULL,
  `ultima_distancia_recorrida_m` int(11) DEFAULT 0,
  `ultimo_tiempo_parcial_ms` double DEFAULT NULL,
  `ultima_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_live`),
  KEY `idx_atleta_live` (`id_atleta`)
) ENGINE=MEMORY DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `alertas_biologicas` (
  `id_alerta` int(11) NOT NULL,
  `id_atleta` int(11) NOT NULL,
  `modulo_origen` varchar(50) NOT NULL,
  `id_registro_origen` int(11) NOT NULL,
  `tipo_alerta` varchar(50) NOT NULL,
  `gravedad` int(11) NOT NULL COMMENT '1=Baja, 2=Media, 3=Alta',
  `mensaje` text NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `leida` tinyint(1) DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `lesiones` ADD COLUMN IF NOT EXISTS `gravedad_clinica` ENUM('Leve','Moderada','Grave') NULL DEFAULT NULL;
ALTER TABLE `representantes` ADD COLUMN IF NOT EXISTS `fecha_nacimiento` DATE NULL DEFAULT NULL;
ALTER TABLE `representantes` ADD COLUMN IF NOT EXISTS `foto` VARCHAR(255) NULL DEFAULT NULL;
ALTER TABLE `entrenador` ADD COLUMN IF NOT EXISTS `curriculum_pdf` LONGBLOB NULL DEFAULT NULL;
ALTER TABLE `entrenador` ADD COLUMN IF NOT EXISTS `curriculum_nombre_original` VARCHAR(255) NULL DEFAULT NULL;
ALTER TABLE `asignacion_carril` ADD COLUMN IF NOT EXISTS `fecha_completacion` DATETIME NULL DEFAULT NULL;
ALTER TABLE `asignacion_carril` ADD COLUMN IF NOT EXISTS `estado` VARCHAR(30) NULL DEFAULT 'Activa';
ALTER TABLE `bloques_horarios` ADD COLUMN IF NOT EXISTS `estado` VARCHAR(30) NULL DEFAULT 'Activa';
ALTER TABLE `grupos_entrenamiento` ADD COLUMN IF NOT EXISTS `id_usuario` INT(11) NULL DEFAULT NULL;
ALTER TABLE `marcas_splits` ADD COLUMN IF NOT EXISTS `tiempo_viraje_seg` DECIMAL(6,2) NULL DEFAULT NULL;

SET FOREIGN_KEY_CHECKS = 1;
