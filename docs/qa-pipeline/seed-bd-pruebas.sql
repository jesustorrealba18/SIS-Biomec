-- =====================================================================
-- SEMILLA DE PRUEBAS v2 — SIS-BIOMEC QA
-- =====================================================================
-- Idempotente. Prepara los datos mínimos que asumen los tests de los
-- módulos Asistencia, Marcas, CargaBienestar, Lesiones y Antropometría.
--
-- Aplicar a AMBAS bases (los modelos escriben en *_test bajo APP_ENV=testing
-- y en desarrollo bajo el config phpunit-modulos-real.xml):
--   mysql -u root sis_natacion_test < docs/qa-pipeline/seed-bd-pruebas.sql
--   mysql -u root sis_natacion      < docs/qa-pipeline/seed-bd-pruebas.sql
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Entrenadores de QA (id 2 lo usan los tests de Asistencia como
--    id_usuario / propietario de sesión; 1/5/7 los usa Grupo/Sesiones)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO entrenador (id_entrenador, cedula, nombres, apellidos, genero, correo, telefono, estado) VALUES
    (1, 'V-10000001', 'QA', 'Entrenador Uno',  'M', 'qa.entrenador1@test.local', '0000000000', 'Activo'),
    (2, 'V-10000002', 'QA', 'Entrenador Dos',  'M', 'qa.entrenador2@test.local', '0000000000', 'Activo'),
    (5, 'V-10000005', 'QA', 'Entrenador Cinco','M', 'qa.entrenador5@test.local', '0000000000', 'Activo'),
    (7, 'V-10000007', 'QA', 'Entrenador Siete','M', 'qa.entrenador7@test.local', '0000000000', 'Activo');

-- El ownership de Asistencia resuelve entrenador por id_usuario (e.id_usuario)
UPDATE entrenador SET id_usuario = id_entrenador
WHERE id_entrenador IN (1, 2, 5, 7) AND (id_usuario IS NULL OR id_usuario = 0);

-- ---------------------------------------------------------------------
-- 2. Atletas de QA (9 = CargaBienestar/Lesiones/Marcas-Smoke,
--    13 = Asistencia/Marcas PB, 16 = Antropometría-Integration)
--    INSERT IGNORE: si el id ya existe, se conserva el registro original.
--    id_categoria es NOT NULL: se resuelve con la categoría activa mayor.
--    (Subconsulta sobre atletas envuelta en tabla derivada: evita 1093.)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO atletas
    (id_atleta, cedula, nombres, apellidos, fecha_nacimiento, sexo, direccion, telefono,
     correo, fecha_registro_club, estado, token_asistencia, id_categoria)
SELECT a.id_atleta, a.cedula, a.nombres, a.apellidos, a.fecha_nacimiento, a.sexo, a.direccion, a.telefono,
       a.correo, a.fecha_registro_club, a.estado, a.token_asistencia,
       (SELECT MAX(id_categoria) FROM categorias_feveda WHERE activa = 1)
FROM (
    SELECT 5  AS id_atleta, 'V-20000005' AS cedula, 'QA' AS nombres, 'Atleta Cinco'  AS apellidos,
           '2005-04-04' AS fecha_nacimiento, 'M' AS sexo, 'Av QA 5'  AS direccion, '05000000005' AS telefono,
           'qa.atleta5@test.local'  AS correo, '2020-01-01' AS fecha_registro_club, 'Activo' AS estado,
           'qa5tokentokenqa5tokentokenqa5' AS token_asistencia
    UNION ALL
    SELECT 9,  'V-20000009', 'QA', 'Atleta Nueve',  '2005-09-09', 'M', 'Av QA 9',  '05000000009',
           'qa.atleta9@test.local',  '2020-01-01', 'Activo', 'qa9tokentokenqa9tokentokenqa9'
    UNION ALL
    SELECT 13, 'V-20000013', 'QA', 'Atleta Trece',  '2005-01-13', 'M', 'Av QA 13', '05000000013',
           'qa.atleta13@test.local', '2020-01-01', 'Activo', 'qa13tokentokenqa13tokentokenqa'
) AS a;

-- Asegurar estado/token/categoría coherentes si los atletas ya existían
UPDATE atletas SET estado = 'Activo'
WHERE id_atleta IN (5, 9, 13) AND estado <> 'Activo';

UPDATE atletas SET token_asistencia = MD5(CONCAT('qa-token-', id_atleta, '-', RAND()))
WHERE id_atleta IN (5, 9, 13) AND (token_asistencia IS NULL OR token_asistencia = '');

UPDATE atletas
SET id_categoria = (SELECT id_categoria FROM (SELECT MAX(id_categoria) AS id_categoria
                     FROM categorias_feveda WHERE activa = 1) AS cat)
WHERE id_atleta IN (5, 9, 13)
  AND (id_categoria IS NULL
       OR id_categoria NOT IN (SELECT id_categoria FROM (SELECT id_categoria FROM categorias_feveda) AS cat2));

-- ---------------------------------------------------------------------
-- 3. Grupo de QA y vinculación de los atletas (pertenencia para QR)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO grupos_entrenamiento (id_grupo, nombre, descripcion, id_entrenador, activo)
VALUES (1, 'Grupo QA', 'Grupo de pruebas automatizadas', 1, 1);

INSERT IGNORE INTO grupo_atleta (id_grupo, id_atleta, fecha_asignacion) VALUES
    (1, 5,  CURDATE()),
    (1, 9,  CURDATE()),
    (1, 13, CURDATE());

-- ---------------------------------------------------------------------
-- 4. Sesiones de QA
--    Sesión 8: fecha histórica (los payloads de Marcas usan 2026-11-09)
--    Sesión 9: sesión del día (flujo QR de Asistencia)
--    id_entrenador = 2: propiedad exigida por la validación de ownership
-- ---------------------------------------------------------------------
INSERT IGNORE INTO sesiones (id_sesion, id_grupo, fecha, tipo_sesion, id_entrenador, estado)
VALUES (8, 1, '2026-11-09', 'Tecnica', 2, 'Completada');

INSERT IGNORE INTO sesiones (id_sesion, id_grupo, fecha, tipo_sesion, id_entrenador, estado)
VALUES (9, 1, CURDATE(), 'Tecnica', 2, 'Programada');

-- En desarrollo, la sesión 9 puede existir con otro dueño: alinear para QA
UPDATE sesiones SET id_entrenador = 2 WHERE id_sesion IN (8, 9) AND id_entrenador <> 2;

-- Las sesiones 8 y 9 deben pertenecer al grupo QA para que la verificación
-- de pertenencia del flujo QR / anti-fraude resuelva a favor
UPDATE sesiones SET id_grupo = 1 WHERE id_sesion IN (8, 9) AND id_grupo <> 1;

-- La fecha de la sesión 8 debe coincidir con la fecha canónica de los
-- payloads de Marcas (regla de cronología del modelo)
UPDATE sesiones SET fecha = '2026-11-09' WHERE id_sesion = 8 AND fecha <> '2026-11-09';

-- ---------------------------------------------------------------------
-- 5. Asistencia 'Presente' (regla anti-fraude del módulo de Marcas)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO asistencia (id_atleta, id_sesion, id_usuario, fecha, tipo, estado)
VALUES (9,  8, 2, '2026-11-09', 'Manual', 'Presente');

INSERT IGNORE INTO asistencia (id_atleta, id_sesion, id_usuario, fecha, tipo, estado)
VALUES (13, 9, 2, CURDATE(), 'Manual', 'Presente');

-- El contexto PB de Marcas (atleta 13 en sesión 8) también exige presencia
INSERT IGNORE INTO asistencia (id_atleta, id_sesion, id_usuario, fecha, tipo, estado)
VALUES (13, 8, 2, '2026-11-09', 'Manual', 'Presente');

-- ---------------------------------------------------------------------
-- 6. Marcas del contexto PB del atleta 13 (Libre / 100m / 50m)
--    Dos marcas activas: la de 60.00 debe quedar como PB (es_pb = 1)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO marcas (id_marca, id_atleta, id_sesion, estilo, distancia_m, tipo_piscina,
                           tiempo_final_seg, nivel_evento, es_pb, fecha, estado)
VALUES (900001, 13, 8, 'Libre', 100, '50m', 60.00, 'Control', 1, '2026-11-09', 'Activo');

INSERT IGNORE INTO marcas (id_marca, id_atleta, id_sesion, estilo, distancia_m, tipo_piscina,
                           tiempo_final_seg, nivel_evento, es_pb, fecha, estado)
VALUES (900002, 13, 8, 'Libre', 100, '50m', 62.50, 'Control', 0, '2026-11-09', 'Activo');
