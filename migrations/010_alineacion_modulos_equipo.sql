-- =====================================================================
-- 010: ALINEACIÓN DE ESQUEMA PARA LOS MÓDULOS DEL EQUIPO (FASE 2)
-- =====================================================================
-- Detectada comparando el SQL de los modelos contra las BD reales:
--   * lesiones.fecha_alta_real: usada por src/modelo/Lesion.php (INSERT y
--     UPDATE) y exigida por las pruebas CP-INT-10.08.
--   * mediciones_antropometricas.motivo_edicion: usada por el UPDATE de
--     MedicionAntropometrica y exigida por CP-INT-05.17 (auditoría).
--   * bitacora: la auditoría del módulo Antropometría (CP-INT-05.16/17)
--     escribe y consulta bitacora en sis_natacion; la tabla venía del
--     backup sin haberse importado (su FK original apuntaba a usuarios,
--     que vive en sis_seguridad; aquí se crea sin FK).
--   * trigger trg_asignar_categoria_insert: asigna categoría por edad al
--     insertar un atleta sin categoría (CP-INT-05.13; 'Infantil A' = 11-12).
-- Idempotente (ADD COLUMN IF NOT EXISTS / CREATE TABLE IF NOT EXISTS).
-- Aplicar a: sis_natacion y sis_natacion_test.
-- =====================================================================

ALTER TABLE `lesiones`
    ADD COLUMN IF NOT EXISTS `fecha_alta_real` DATE NULL DEFAULT NULL
    COMMENT 'Fecha real del alta médica; se preserva en actualizaciones posteriores';

ALTER TABLE `mediciones_antropometricas`
    ADD COLUMN IF NOT EXISTS `motivo_edicion` VARCHAR(255) NULL DEFAULT NULL
    COMMENT 'Justificación registrada al editar la medición';

-- ---------------------------------------------------------------------
-- Bitácora de auditoría (sin FK a usuarios: esa tabla vive en sis_seguridad)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bitacora` (
  `id_bitacora` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL DEFAULT 0,
  `modulo_afectado` varchar(80) NOT NULL,
  `tipo_operacion` enum('CREATE','RESTORE','INSERT','UPDATE','DELETE','LOGIN','LOGOUT','EXPORT') NOT NULL,
  `id_registro_afectado` int(11) DEFAULT NULL,
  `campo_modificado` varchar(100) DEFAULT NULL,
  `valor_anterior` text DEFAULT NULL,
  `valor_nuevo` text DEFAULT NULL,
  `ip_origen` varchar(45) DEFAULT NULL,
  `navegador` varchar(255) DEFAULT NULL,
  `fecha_operacion` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_bitacora`),
  KEY `idx_bit_modulo` (`modulo_afectado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Trigger de asignación de categoría por edad (solo si el insert no trae
-- categoría; mapea la edad contra categorias_feveda activas)
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_asignar_categoria_insert;
DELIMITER //
CREATE TRIGGER trg_asignar_categoria_insert BEFORE INSERT ON atletas
FOR EACH ROW
BEGIN
    DECLARE v_cat INT DEFAULT NULL;
    -- OJO: sin STRICT_TRANS_TABLES, un INSERT sin id_categoria llega como 0
    -- (no como NULL); por eso la guarda contempla ambos casos.
    IF NEW.id_categoria IS NULL OR NEW.id_categoria = 0 THEN
        SET v_cat = (
            SELECT id_categoria FROM categorias_feveda
            WHERE TIMESTAMPDIFF(YEAR, NEW.fecha_nacimiento, CURDATE()) BETWEEN edad_minima AND edad_maxima
              AND activa = 1
            ORDER BY edad_minima
            LIMIT 1
        );
        -- Si la edad no encaja en ninguna categoría, usar la adulta genérica
        IF v_cat IS NULL THEN
            SET v_cat = (SELECT MAX(id_categoria) FROM categorias_feveda WHERE activa = 1);
        END IF;
        SET NEW.id_categoria = v_cat;
    END IF;
END//
DELIMITER ;
