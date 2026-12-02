-- =============================================================
-- MIGRACION 007: Sistema Experto (componente inteligente)
-- Ejecutar sobre la base de datos sis_natacion
-- Idempotente: CREATE TABLE IF NOT EXISTS
-- =============================================================

-- 1. Historico de evaluaciones del motor de inferencia.
--    Cada fila es el resultado de una ejecucion del microservicio
--    (reglas disparadas + traza completa en respuesta JSON).
--    Alimenta el feed de recomendaciones y la grafica de indice
--    de riesgo, y acumula el dataset para el futuro motor hibrido.
CREATE TABLE IF NOT EXISTS `evaluaciones_experto` (
  `id_evaluacion` INT(11) NOT NULL AUTO_INCREMENT,
  `id_atleta` INT(11) NOT NULL,
  `fecha_evaluacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `indice_riesgo` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `motor` VARCHAR(20) NOT NULL DEFAULT 'simbolico',
  `respuesta` TEXT COMMENT 'JSON completo devuelto por el microservicio',
  PRIMARY KEY (`id_evaluacion`),
  KEY `idx_eval_atleta_fecha` (`id_atleta`, `fecha_evaluacion`),
  CONSTRAINT `fk_eval_experto_atleta` FOREIGN KEY (`id_atleta`)
      REFERENCES `atletas` (`id_atleta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
