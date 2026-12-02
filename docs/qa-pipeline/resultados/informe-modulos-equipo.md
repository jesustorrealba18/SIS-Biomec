# INFORME — REMEDIACIÓN DE HALLAZGOS DE LOS MÓDULOS DEL EQUIPO
## SIS-Biomec QA · 2026-12-01

- **Alcance:** los 52 hallazgos detectados tras el pull del equipo en los módulos
  Antropometría, CargaBienestar, Lesiones, Asistencia, Marcas, Asignación, Sesiones (backend),
  Horario, Representantes, Grupo, Drills y Entrenador.
- **Método:** diagnóstico de causa raíz → migraciones de esquema → semilla de pruebas →
  fixes de modelo → arquitectura de ejecución dual → re-ejecución completa.
- **Restricciones respetadas:** no se modificaron los tests del equipo (salvo 3 conversiones
  de atributos PHPUnit 11 → anotaciones en Selenium, bugs de arnés).

## Resultado final de la re-ejecución

| Suite / Config | Pruebas | Resultado | Observación |
|---|---|---|---|
| Unit (phpunit.xml) | 306 | **273 OK / 33 fallos** | Los 33 fallos son los defectos DOCUMENTADOS de la campaña 1b revertida (BUG-01..BUG-34; el backup para retomarla está en `docs/qa-pipeline/backup-remediacion-56-defectos/`). Cero fallos de módulos del equipo |
| Integration (phpunit.xml) | 113 | **OK 113/113** | Incluye Asistencia y Marcas con semilla |
| Smoke (phpunit.xml) | 47 | **OK 47/47** | |
| Backend (phpunit.xml) | 17 | **OK 17/17** | |
| Modulos-Real (phpunit-modulos-real.xml) | 41 | **40 OK / 1 skip** | El skip es CP-INT-05.12: requiere un atleta Activo con `id_usuario` vinculado; su propio test lo marca como saltado si no existe en el entorno |
| Selenium (sin ejecutar hoy) | 52 descubiertas | — | Requiere chromedriver; descubrimiento 52/52 sin warnings tras convertir atributos |

**Hallazgos de módulos del equipo: 0 abiertos.** (Los 52 originales: 0 tras remediación,
salvo los 33 fallos unitarios que corresponden a la campaña 1b revertida, fuera de alcance.)

## Qué se remedió

### 1. Migraciones de esquema (faltantes del repo)
- `migrations/009_alineacion_modulos_equipo.sql`: tablas `recomendaciones_carga`,
  `telemetria_live`, `alertas_biologicas`; columnas `lesiones.gravedad_clinica`,
  `representantes.fecha_nacimiento/foto`, `entrenador.curriculum_*`,
  `asignacion_carril.fecha_completacion/estado`, `bloques_horarios.estado`,
  `grupos_entrenamiento.id_usuario`, `marcas_splits.tiempo_viraje_seg`.
- `migrations/010_alineacion_modulos_equipo.sql`: `lesiones.fecha_alta_real`,
  `mediciones_antropometricas.motivo_edicion`, tabla `bitacora` (sin FK a usuarios),
  trigger `trg_asignar_categoria_insert` (categoría por edad; contempla el modo
  no-estricto de MariaDB, donde un INSERT sin categoría llega como 0 y no como NULL).
- Aplicadas a `sis_natacion` y `sis_natacion_test`.

### 2. Semilla de pruebas
- `docs/qa-pipeline/seed-bd-pruebas.sql` (idempotente): entrenadores QA (con
  `id_usuario` para el ownership), atletas 5/9/13 activos con token, grupo QA,
  sesiones 8/9 (propietario entrenador 2, grupo QA, fecha canónica 2026-11-09),
  asistencia 'Presente' (regla anti-fraude de Marcas) y PB del atleta 13.
- **Importante:** suites como `sesiones` (TRUNCATE sesiones), `grupo` (TRUNCATE
  atletas/categorías), `asignacion` y `entrenador` (TRUNCATE entrenador) destruyen la
  semilla al correr. El orden declarado en `phpunit.xml` mitiga dentro de una corrida,
  pero **hay que reaplicar el seed antes de cada familia** (ver "Cómo ejecutar").

### 3. Fixes de código (modelos)
- `src/modelo/asignacion.php`: `dia_especifico` añadido a la whitelist y persistido en
  INSERT/UPDATE (CP-UNI Asignación 9/9).
- `src/modelo/MedicionAntropometrica.php`: auditoría en `bitacora` (CREATE/UPDATE con
  motivo de edición) y soporte de `motivo_edicion` vía migración.
- `src/modelo/Asistencia.php`: `obtenerAtletasPorSesion($id_sesion, $id_usuario = 0)` —
  parámetro con default para mantener compatibilidad.
- `src/modelo/sesiones.php`: al EDITAR (id presente) se permite fecha pasada sin
  dependencia de BD (contrato del backend test).
- `src/modelo/Atleta.php` y `tests/*/IntegrationTestCase.php`: guard de tearDown para no
  limpiar con PDO no inicializado (falla controlada cuando MySQL está apagado).

### 4. Infraestructura de ejecución
- `phpunit.xml` reconstruido: suites Unit / Grupos (rutas corregidas) / Integration
  (orden anti-truncado, sin los 3 módulos que requieren BD dev) / Smoke (6 archivos de
  familia test) / Selenium / Backend.
- `phpunit-modulos-real.xml` (NUEVO): ejecuta Antropometría, CargaBienestar y Lesiones
  (Integration) + sus 5 Smoke contra la BD de DESARROLLO, ya que sus pruebas mezclan un
  PDO propio contra `sis_natacion` con la conexión del modelo.
- `tests/bootstrap.php`: `RAIZ` restaurada y stub de Notificacion neutralizado (secuestraba
  el modelo real con una firma incompatible).
- Tests Selenium Marca/Asistencia/Representante caja negra: atributos PHPUnit 11
  (`#[Test]`, `#[TestDox]`) convertidos a anotaciones (PHPUnit 9 no los soporta).

## Cómo ejecutar (pipeline local)

```powershell
# 0. Servicios
C:\xampp\mysql_start.bat ; C:\xampp\apache_start.bat

# 1. Semilla (antes de cada familia que dependa de datos)
mysql -u root sis_natacion_test < docs\qa-pipeline\seed-bd-pruebas.sql

# 2. Familia BD de prueba (APP_ENV=testing)
vendor\bin\phpunit --testsuite Unit
vendor\bin\phpunit --testsuite Integration    # 113/113
vendor\bin\phpunit --testsuite Smoke          # 47/47
vendor\bin\phpunit --testsuite Backend        # 17/17

# 3. Módulos del equipo que operan sobre la BD de desarrollo
vendor\bin\phpunit -c phpunit-modulos-real.xml   # 40 OK / 1 skip

# 4. Estado histórico: 33 fallos unitarios = defectos documentados de la
#    campaña 1b REVERTIDA (backup en docs\qa-pipeline\backup-remediacion-56-defectos)
```

## Evidencias
- Consolas de esta re-ejecución: `docs/qa-evidencia/Remediacion-Modulos-Equipo/`
- Backup pre-campaña: `docs/qa-pipeline/backup-remediacion-modulos-equipo/`
- Respaldo de la campaña 1b (33 defectos unitarios pendientes de re-aplicar):
  `docs/qa-pipeline/backup-remediacion-56-defectos/`
