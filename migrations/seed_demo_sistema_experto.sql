-- =============================================================
-- SEED DEMO: Sistema Experto (datos controlados para el comite)
-- Ejecutar sobre sis_natacion. Idempotente (guardas NOT EXISTS).
--
-- Crea 4 atletas demo (id 900001..900004) con 8 semanas de datos
-- disenadas para que las reglas disparen de forma garantizada:
--   900001 Sobreentrenado -> R-001 (alerta) + R-003 (aviso)
--   900002 Re-lesion      -> R-001 + R-002 + R-015 (alertas) + R-013
--   900003 Sano           -> R-008 (readiness optimo)
--   900004 Crecimiento    -> R-008 + R-007 (estiron, Infantil B)
--
-- Para revertir la demo:
--   DELETE FROM atletas WHERE id_atleta BETWEEN 900001 AND 900004;  (cascada)
--   DELETE FROM evaluaciones_experto WHERE id_atleta BETWEEN 900001 AND 900004;
--   DELETE FROM reglas_log WHERE id_atleta BETWEEN 900001 AND 900004;
--   DELETE FROM evento_inscripcion WHERE id_atleta BETWEEN 900001 AND 900004;
--   DELETE FROM eventos WHERE id_evento = 900001;
-- =============================================================

-- --------------------------------------------------------
-- Atletas demo (categorias: 3=Infantil B, 4=Juvenil A)
-- --------------------------------------------------------
INSERT INTO `atletas` (`id_atleta`, `cedula`, `nombres`, `apellidos`, `fecha_nacimiento`, `sexo`, `direccion`, `estado`, `id_categoria`)
SELECT 900001, '99990001', 'Demian', 'Sobreentrenado', DATE_SUB(CURDATE(), INTERVAL 16 YEAR), 'M', 'Demo', 'Activo', 4
WHERE NOT EXISTS (SELECT 1 FROM `atletas` WHERE `id_atleta` = 900001);

INSERT INTO `atletas` (`id_atleta`, `cedula`, `nombres`, `apellidos`, `fecha_nacimiento`, `sexo`, `direccion`, `estado`, `id_categoria`)
SELECT 900002, '99990002', 'Ruben', 'Relesion', DATE_SUB(CURDATE(), INTERVAL 16 YEAR), 'M', 'Demo', 'Activo', 4
WHERE NOT EXISTS (SELECT 1 FROM `atletas` WHERE `id_atleta` = 900002);

INSERT INTO `atletas` (`id_atleta`, `cedula`, `nombres`, `apellidos`, `fecha_nacimiento`, `sexo`, `direccion`, `estado`, `id_categoria`)
SELECT 900003, '99990003', 'Sofia', 'Sana', DATE_SUB(CURDATE(), INTERVAL 17 YEAR), 'F', 'Demo', 'Activo', 4
WHERE NOT EXISTS (SELECT 1 FROM `atletas` WHERE `id_atleta` = 900003);

INSERT INTO `atletas` (`id_atleta`, `cedula`, `nombres`, `apellidos`, `fecha_nacimiento`, `sexo`, `direccion`, `estado`, `id_categoria`)
SELECT 900004, '99990004', 'Camila', 'Crecimiento', DATE_SUB(CURDATE(), INTERVAL 14 YEAR), 'F', 'Demo', 'Activo', 3
WHERE NOT EXISTS (SELECT 1 FROM `atletas` WHERE `id_atleta` = 900004);

-- --------------------------------------------------------
-- registro_rpe: 8 semanas (56 dias) por atleta
-- Patron 900001/900002 (rampa de sobrecarga):
--   dias 28..55: rpe 4, dur 50, srpe 200  | sueno 7.5
--   dias 21..27: rpe 5, dur 60, srpe 300  | sueno 7.0
--   dias 14..20: rpe 6, dur 70, srpe 420  | sueno 7.0
--   dias  7..13: rpe 7, dur 80, srpe 560  | sueno 6.5
--   dias  3..6 : rpe 9, dur 90, srpe 810  | sueno 5.5
--   dias  0..2 : rpe 9/9/8, srpe 810/810/720 | sueno 5.0/5.5/5.1
--   -> rpe_promedio_3 = 8.67 (>8) ; ACWR = 797/519 = 1.53 (>1.5)
-- --------------------------------------------------------
INSERT INTO `registro_rpe` (`id_atleta`, `fecha`, `rpe`, `horas_sueno`, `calidad_sueno`, `sensacion_muscular`, `estres_percibido`, `duracion_minutos`, `srpe`)
SELECT 900001,
       DATE_SUB(CURDATE(), INTERVAL n.dia DAY),
       CASE WHEN n.dia <= 2 THEN (CASE n.dia WHEN 2 THEN 8 ELSE 9 END)
            WHEN n.dia <= 6 THEN 9
            WHEN n.dia <= 13 THEN 7
            WHEN n.dia <= 20 THEN 6
            WHEN n.dia <= 27 THEN 5
            ELSE 4 END,
       CASE WHEN n.dia = 0 THEN 5.0 WHEN n.dia = 1 THEN 5.5 WHEN n.dia = 2 THEN 5.1
            WHEN n.dia <= 6 THEN 5.5
            WHEN n.dia <= 13 THEN 6.5
            WHEN n.dia <= 27 THEN 7.0
            ELSE 7.5 END,
       CASE WHEN n.dia <= 6 THEN 4 WHEN n.dia <= 13 THEN 6 ELSE 7 END,
       CASE WHEN n.dia <= 6 THEN 7 WHEN n.dia <= 13 THEN 6 ELSE 5 END,
       CASE WHEN n.dia <= 6 THEN 7 WHEN n.dia <= 13 THEN 6 ELSE 4 END,
       CASE WHEN n.dia <= 6 THEN 90 WHEN n.dia <= 13 THEN 80 WHEN n.dia <= 20 THEN 70 WHEN n.dia <= 27 THEN 60 ELSE 50 END,
       CASE WHEN n.dia = 2 THEN 720 WHEN n.dia <= 6 THEN 810 WHEN n.dia <= 13 THEN 560 WHEN n.dia <= 20 THEN 420 WHEN n.dia <= 27 THEN 300 ELSE 200 END
FROM (
    SELECT 0 AS dia UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
    UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13
    UNION ALL SELECT 14 UNION ALL SELECT 15 UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20
    UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25 UNION ALL SELECT 26 UNION ALL SELECT 27
    UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30 UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34
    UNION ALL SELECT 35 UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40 UNION ALL SELECT 41
    UNION ALL SELECT 42 UNION ALL SELECT 43 UNION ALL SELECT 44 UNION ALL SELECT 45 UNION ALL SELECT 46 UNION ALL SELECT 47 UNION ALL SELECT 48
    UNION ALL SELECT 49 UNION ALL SELECT 50 UNION ALL SELECT 51 UNION ALL SELECT 52 UNION ALL SELECT 53 UNION ALL SELECT 54 UNION ALL SELECT 55
) AS n
WHERE NOT EXISTS (
    SELECT 1 FROM `registro_rpe` r
    WHERE r.id_atleta = 900001 AND r.deleted_at IS NULL
      AND r.fecha > DATE_SUB(CURDATE(), INTERVAL 60 DAY)
);

INSERT INTO `registro_rpe` (`id_atleta`, `fecha`, `rpe`, `horas_sueno`, `calidad_sueno`, `sensacion_muscular`, `estres_percibido`, `duracion_minutos`, `srpe`)
SELECT 900002,
       DATE_SUB(CURDATE(), INTERVAL n.dia DAY),
       CASE WHEN n.dia <= 2 THEN (CASE n.dia WHEN 2 THEN 8 ELSE 9 END)
            WHEN n.dia <= 6 THEN 9
            WHEN n.dia <= 13 THEN 7
            WHEN n.dia <= 20 THEN 6
            WHEN n.dia <= 27 THEN 5
            ELSE 4 END,
       CASE WHEN n.dia = 0 THEN 5.0 WHEN n.dia = 1 THEN 5.5 WHEN n.dia = 2 THEN 5.1
            WHEN n.dia <= 6 THEN 5.5
            WHEN n.dia <= 13 THEN 6.5
            WHEN n.dia <= 27 THEN 7.0
            ELSE 7.5 END,
       CASE WHEN n.dia <= 6 THEN 4 WHEN n.dia <= 13 THEN 6 ELSE 7 END,
       CASE WHEN n.dia <= 6 THEN 7 WHEN n.dia <= 13 THEN 6 ELSE 5 END,
       CASE WHEN n.dia <= 6 THEN 7 WHEN n.dia <= 13 THEN 6 ELSE 4 END,
       CASE WHEN n.dia <= 6 THEN 90 WHEN n.dia <= 13 THEN 80 WHEN n.dia <= 20 THEN 70 WHEN n.dia <= 27 THEN 60 ELSE 50 END,
       CASE WHEN n.dia = 2 THEN 720 WHEN n.dia <= 6 THEN 810 WHEN n.dia <= 13 THEN 560 WHEN n.dia <= 20 THEN 420 WHEN n.dia <= 27 THEN 300 ELSE 200 END
FROM (
    SELECT 0 AS dia UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
    UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13
    UNION ALL SELECT 14 UNION ALL SELECT 15 UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20
    UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25 UNION ALL SELECT 26 UNION ALL SELECT 27
    UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30 UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34
    UNION ALL SELECT 35 UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40 UNION ALL SELECT 41
    UNION ALL SELECT 42 UNION ALL SELECT 43 UNION ALL SELECT 44 UNION ALL SELECT 45 UNION ALL SELECT 46 UNION ALL SELECT 47 UNION ALL SELECT 48
    UNION ALL SELECT 49 UNION ALL SELECT 50 UNION ALL SELECT 51 UNION ALL SELECT 52 UNION ALL SELECT 53 UNION ALL SELECT 54 UNION ALL SELECT 55
) AS n
WHERE NOT EXISTS (
    SELECT 1 FROM `registro_rpe` r
    WHERE r.id_atleta = 900002 AND r.deleted_at IS NULL
      AND r.fecha > DATE_SUB(CURDATE(), INTERVAL 60 DAY)
);

-- 900003 sano: carga estable (rpe 6, 80 min, srpe 480, sueno 7.5)
INSERT INTO `registro_rpe` (`id_atleta`, `fecha`, `rpe`, `horas_sueno`, `calidad_sueno`, `sensacion_muscular`, `estres_percibido`, `duracion_minutos`, `srpe`)
SELECT 900003, DATE_SUB(CURDATE(), INTERVAL n.dia DAY), 6, 7.5, 8, 5, 3, 80, 480
FROM (
    SELECT 0 AS dia UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
    UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13
    UNION ALL SELECT 14 UNION ALL SELECT 15 UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20
    UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25 UNION ALL SELECT 26 UNION ALL SELECT 27
    UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30 UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34
    UNION ALL SELECT 35 UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40 UNION ALL SELECT 41
    UNION ALL SELECT 42 UNION ALL SELECT 43 UNION ALL SELECT 44 UNION ALL SELECT 45 UNION ALL SELECT 46 UNION ALL SELECT 47 UNION ALL SELECT 48
    UNION ALL SELECT 49 UNION ALL SELECT 50 UNION ALL SELECT 51 UNION ALL SELECT 52 UNION ALL SELECT 53 UNION ALL SELECT 54 UNION ALL SELECT 55
) AS n
WHERE NOT EXISTS (
    SELECT 1 FROM `registro_rpe` r
    WHERE r.id_atleta = 900003 AND r.deleted_at IS NULL
      AND r.fecha > DATE_SUB(CURDATE(), INTERVAL 60 DAY)
);

-- 900004 crecimiento: carga moderada (rpe 5, 75 min, srpe 375, sueno 8.0)
INSERT INTO `registro_rpe` (`id_atleta`, `fecha`, `rpe`, `horas_sueno`, `calidad_sueno`, `sensacion_muscular`, `estres_percibido`, `duracion_minutos`, `srpe`)
SELECT 900004, DATE_SUB(CURDATE(), INTERVAL n.dia DAY), 5, 8.0, 8, 4, 3, 75, 375
FROM (
    SELECT 0 AS dia UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6
    UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13
    UNION ALL SELECT 14 UNION ALL SELECT 15 UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20
    UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25 UNION ALL SELECT 26 UNION ALL SELECT 27
    UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30 UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34
    UNION ALL SELECT 35 UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40 UNION ALL SELECT 41
    UNION ALL SELECT 42 UNION ALL SELECT 43 UNION ALL SELECT 44 UNION ALL SELECT 45 UNION ALL SELECT 46 UNION ALL SELECT 47 UNION ALL SELECT 48
    UNION ALL SELECT 49 UNION ALL SELECT 50 UNION ALL SELECT 51 UNION ALL SELECT 52 UNION ALL SELECT 53 UNION ALL SELECT 54 UNION ALL SELECT 55
) AS n
WHERE NOT EXISTS (
    SELECT 1 FROM `registro_rpe` r
    WHERE r.id_atleta = 900004 AND r.deleted_at IS NULL
      AND r.fecha > DATE_SUB(CURDATE(), INTERVAL 60 DAY)
);

-- --------------------------------------------------------
-- Lesion activa para 900002 (dispara R-002 y R-015)
-- --------------------------------------------------------
INSERT INTO `lesiones` (`id_atleta`, `zona_anatomica`, `lado`, `tipo`, `nivel_molestia`, `diagnostico`, `tratamiento`, `fecha_inicio`, `estado`, `profesional`, `activo`)
SELECT 900002, 'Hombro', 'Derecho', 'Sobreuso', 7, 'Tendinopatia del manguito rotador (demo)', 'Fisioterapia 3x/semana (demo)', DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'EnRehabilitacion', 'Dr. Demo', 1
WHERE NOT EXISTS (SELECT 1 FROM `lesiones` WHERE `id_atleta` = 900002 AND `activo` = 1);

-- --------------------------------------------------------
-- Inasistencias injustificadas para 900002 (dispara R-013)
-- --------------------------------------------------------
INSERT INTO `asistencia` (`id_atleta`, `fecha`, `tipo`, `estado`)
SELECT 900002, DATE_SUB(CURDATE(), INTERVAL n.dia DAY), 'Manual', 'Ausente'
FROM (SELECT 0 AS dia UNION ALL SELECT 1 UNION ALL SELECT 2) AS n
WHERE NOT EXISTS (
    SELECT 1 FROM `asistencia` a
    WHERE a.id_atleta = 900002 AND a.estado = 'Ausente'
      AND a.fecha > DATE_SUB(CURDATE(), INTERVAL 7 DAY)
);

-- --------------------------------------------------------
-- Antropometria de 900004: estiron de crecimiento (R-007)
-- talla 158 -> 163 (+5 cm en ~6 meses), peso estable
-- --------------------------------------------------------
INSERT INTO `mediciones_antropometricas` (`id_atleta`, `fecha`, `peso_kg`, `talla_cm`, `responsable`)
SELECT 900004, DATE_SUB(CURDATE(), INTERVAL 190 DAY), 51.00, 158.0, 'Demo'
WHERE NOT EXISTS (SELECT 1 FROM `mediciones_antropometricas` WHERE `id_atleta` = 900004 AND `fecha` < DATE_SUB(CURDATE(), INTERVAL 150 DAY));

INSERT INTO `mediciones_antropometricas` (`id_atleta`, `fecha`, `peso_kg`, `talla_cm`, `responsable`)
SELECT 900004, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 52.50, 163.0, 'Demo'
WHERE NOT EXISTS (SELECT 1 FROM `mediciones_antropometricas` WHERE `id_atleta` = 900004 AND `fecha` > DATE_SUB(CURDATE(), INTERVAL 7 DAY));

-- --------------------------------------------------------
-- Evento objetivo a 5 dias con inscripcion de 900002 (R-015)
-- --------------------------------------------------------
INSERT INTO `eventos` (`id_evento`, `nombre`, `fecha_inicio`, `fecha_fin`, `sede`, `tipo`, `estado`)
SELECT 900001, 'Selectivo Demo Copa SGRD', DATE_ADD(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 6 DAY), 'Piscina Demo', 'Selectivo', 'Inscrito'
WHERE NOT EXISTS (SELECT 1 FROM `eventos` WHERE `id_evento` = 900001);

INSERT INTO `evento_inscripcion` (`id_evento`, `id_atleta`)
SELECT 900001, 900002
WHERE NOT EXISTS (SELECT 1 FROM `evento_inscripcion` WHERE `id_evento` = 900001 AND `id_atleta` = 900002);
