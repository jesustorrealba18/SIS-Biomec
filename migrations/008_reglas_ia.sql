-- =============================================================
-- MIGRACION 008: Base de conocimiento del Sistema Experto
-- Ejecutar sobre sis_natacion. Idempotente.
-- Crea reglas_ia / reglas_log si no existen (estaban solo en el
-- esquema base) y siembra las 15 reglas simbolicas R-001..R-015.
-- =============================================================

-- 1. Base de conocimiento (antecedente JSON + consecuente + prioridad)
CREATE TABLE IF NOT EXISTS `reglas_ia` (
  `id_regla` INT(11) NOT NULL AUTO_INCREMENT,
  `codigo` VARCHAR(20) NOT NULL,
  `nombre` VARCHAR(200) NOT NULL,
  `antecedente` TEXT NOT NULL COMMENT 'JSON con condiciones',
  `consecuente` TEXT NOT NULL COMMENT 'Texto de recomendacion',
  `prioridad` INT(11) NOT NULL DEFAULT 1,
  `activa` TINYINT(1) NOT NULL DEFAULT 1,
  `id_usuario_creador` INT(11) DEFAULT NULL COMMENT 'En plan_seguridad',
  `descripcion_explicativa` TEXT DEFAULT NULL,
  `fecha_creacion` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `fecha_modificacion` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP(),
  PRIMARY KEY (`id_regla`),
  UNIQUE KEY `uq_reglas_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Log de disparos (dataset para el futuro motor hibrido)
CREATE TABLE IF NOT EXISTS `reglas_log` (
  `id_log` INT(11) NOT NULL AUTO_INCREMENT,
  `id_regla` INT(11) NOT NULL,
  `id_atleta` INT(11) NOT NULL,
  `id_sesion` INT(11) DEFAULT NULL,
  `fecha_disparo` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `valores_hechos` TEXT DEFAULT NULL,
  `recomendacion_generada` TEXT DEFAULT NULL,
  PRIMARY KEY (`id_log`),
  KEY `idx_rlog_regla` (`id_regla`),
  KEY `idx_rlog_atleta` (`id_atleta`),
  CONSTRAINT `fk_rlog_atleta` FOREIGN KEY (`id_atleta`)
      REFERENCES `atletas` (`id_atleta`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Siembra de las 15 reglas (INSERT IGNORE: no duplica ni sobreescribe)
INSERT IGNORE INTO `reglas_ia` (`id_regla`, `codigo`, `nombre`, `antecedente`, `consecuente`, `prioridad`, `activa`, `descripcion_explicativa`) VALUES
(1, 'R-001', 'Sobreentrenamiento por ACWR alto y RPE', '{\"condiciones\":[{\"campo\":\"acwr\",\"operador\":\">\",\"valor\":1.5},{\"campo\":\"rpe_promedio_3\",\"operador\":\">\",\"valor\":8}],\"logica\":\"AND\"}', 'Riesgo de sobreentrenamiento. Reducir volumen 30%. Evaluar descanso 24h.', 10, 1, 'ACWR mayor a 1.5 combinado con RPE promedio mayor a 8 en las ultimas 3 sesiones.'),
(2, 'R-002', 'Alto riesgo de re-lesion', '{\"condiciones\":[{\"campo\":\"acwr\",\"operador\":\">\",\"valor\":1.5},{\"campo\":\"lesion_activa\",\"operador\":\"=\",\"valor\":true}],\"logica\":\"AND\"}', 'Alto riesgo de re-lesion. Suspender carga completa. Derivar a medico.', 9, 1, 'ACWR elevado con lesion activa presente.'),
(3, 'R-003', 'Fatiga por privacion de sueno', '{\"condiciones\":[{\"campo\":\"rpe_promedio_3\",\"operador\":\">\",\"valor\":7},{\"campo\":\"horas_sueno_promedio\",\"operador\":\"<\",\"valor\":6},{\"campo\":\"sesiones_consecutivas\",\"operador\":\">=\",\"valor\":3}],\"logica\":\"AND\"}', 'Fatiga acumulada por privacion de sueno. Programar sesion de recuperacion activa.', 8, 1, 'RPE elevado con promedio de sueno menor a 6 horas en 3+ sesiones.'),
(4, 'R-004', 'Carga elevada en fase de Acumulacion', '{\"condiciones\":[{\"campo\":\"fase_actual\",\"operador\":\"=\",\"valor\":\"Acumulacion\"},{\"campo\":\"srpe_promedio_semanal\",\"operador\":\">\",\"valor\":600}],\"logica\":\"AND\"}', 'Carga subjetiva elevada para fase de acumulacion. Reducir intensidad de series principales.', 7, 1, 'En fase de acumulacion el sRPE semanal no deberia exceder el umbral.'),
(5, 'R-005', 'Exceso de volumen en Tapering', '{\"condiciones\":[{\"campo\":\"fase_actual\",\"operador\":\"=\",\"valor\":\"Realizacion\"},{\"campo\":\"desviacion_volumen\",\"operador\":\">\",\"valor\":10}],\"logica\":\"AND\"}', 'Exceso de volumen en taper. Ajustar a planificacion original de realizacion.', 8, 1, 'Volumen ejecutado no deberia superar el planificado en mas de 10% en taper.'),
(6, 'R-006', 'Transmutacion efectiva', '{\"condiciones\":[{\"campo\":\"fase_actual\",\"operador\":\"=\",\"valor\":\"Transmutacion\"},{\"campo\":\"mejora_marca_fase\",\"operador\":\">\",\"valor\":3}],\"logica\":\"AND\"}', 'Transmutacion efectiva. Mantener intensidad y progresion actual.', 5, 1, 'Mejora mayor al 3% en marcas de control durante transmutacion.'),
(7, 'R-007', 'Estiron de crecimiento', '{\"condiciones\":[{\"campo\":\"crecimiento_estatura_6m\",\"operador\":\">\",\"valor\":3},{\"campo\":\"categoria\",\"operador\":\"IN\",\"valor\":[\"Pre-Infantil\",\"Infantil A\",\"Infantil B\",\"Juvenil A\"]}],\"logica\":\"AND\"}', 'Estiron de crecimiento detectado. Monitorear tecnica y reducir carga en hombros.', 6, 1, 'Crecimiento mayor a 3cm en 6 meses en categorias infantil/juvenil.'),
(8, 'R-008', 'Readiness optimo', '{\"condiciones\":[{\"campo\":\"acwr\",\"operador\":\">=\",\"valor\":0.8},{\"campo\":\"acwr\",\"operador\":\"<=\",\"valor\":1.3},{\"campo\":\"rpe_promedio_3\",\"operador\":\">=\",\"valor\":5},{\"campo\":\"rpe_promedio_3\",\"operador\":\"<=\",\"valor\":7},{\"campo\":\"lesion_activa\",\"operador\":\"=\",\"valor\":false}],\"logica\":\"AND\"}', 'Readiness optimo. Mantener carga planificada.', 1, 1, 'ACWR en rango optimo (0.8-1.3), RPE moderado (5-7) y sin lesiones activas.'),
(9, 'R-009', 'Desviacion significativa del plan', '{\"condiciones\":[{\"campo\":\"sesiones_desviacion\",\"operador\":\">=\",\"valor\":3},{\"campo\":\"desviacion_volumen\",\"operador\":\"<\",\"valor\":-20}],\"logica\":\"AND\"}', 'Desviacion significativa del plan en 3+ sesiones. Evaluar causas y reajustar.', 6, 1, 'Volumen 20% o mas por debajo del planificado en 3+ sesiones consecutivas.'),
(10, 'R-010', 'Tapering efectivo', '{\"condiciones\":[{\"campo\":\"fase_actual\",\"operador\":\"=\",\"valor\":\"Realizacion\"},{\"campo\":\"desviacion_marca_control\",\"operador\":\"<=\",\"valor\":2}],\"logica\":\"AND\"}', 'Tapering efectivo. Mantener plan de competicion.', 4, 1, 'Marca en control dentro del 2% del PB en fase de realizacion.'),
(11, 'R-011', 'Tapering inefectivo', '{\"condiciones\":[{\"campo\":\"fase_actual\",\"operador\":\"=\",\"valor\":\"Realizacion\"},{\"campo\":\"desviacion_marca_control\",\"operador\":\">\",\"valor\":3}],\"logica\":\"AND\"}', 'Tapering inefectivo. Revisar volumen y distribucion de la semana de realizacion.', 7, 1, 'Marca en control peor en mas de 3% respecto al PB en taper.'),
(12, 'R-012', 'Desacondicionamiento por baja carga', '{\"condiciones\":[{\"campo\":\"acwr\",\"operador\":\"<\",\"valor\":0.8}],\"logica\":\"AND\"}', 'Atleta sub-entrenado. Incrementar progresivamente la carga.', 6, 1, 'ACWR menor a 0.8 indica carga aguda muy por debajo de la cronica.'),
(13, 'R-013', 'Alerta por asistencia irregular', '{\"condiciones\":[{\"campo\":\"inasistencias_consecutivas\",\"operador\":\">=\",\"valor\":3},{\"campo\":\"inasistencias_justificadas\",\"operador\":\"=\",\"valor\":false}],\"logica\":\"AND\"}', '3+ inasistencias consecutivas sin justificacion. Contactar al representante.', 5, 1, 'Atleta con 3 o mas inasistencias consecutivas sin justificar.'),
(14, 'R-014', 'Variacion de peso relevante', '{\"condiciones\":[{\"campo\":\"variacion_peso_30d\",\"operador\":\">\",\"valor\":5}],\"logica\":\"AND\"}', 'Variacion de peso mayor al 5% en 30 dias. Evaluar con medico.', 7, 1, 'Cambio significativo de peso corporal en periodo corto.'),
(15, 'R-015', 'Riesgo en competicion proxima', '{\"condiciones\":[{\"campo\":\"dias_para_competencia\",\"operador\":\"<=\",\"valor\":7},{\"campo\":\"acwr\",\"operador\":\">\",\"valor\":1.3},{\"campo\":\"lesion_activa\",\"operador\":\"=\",\"valor\":true}],\"logica\":\"AND\"}', 'Competencia proxima (<=7 dias) con carga elevada y lesion activa. Reevaluar participacion.', 10, 1, 'Condiciones de riesgo a menos de 7 dias de competencia.');
