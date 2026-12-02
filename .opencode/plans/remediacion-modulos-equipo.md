# PLAN: Remediación de hallazgos de módulos del equipo (52 hallazgos)

**Fecha:** 2026-12-01 · **Estado:** Plan aprobado pendiente de ejecución
**Alcance decidido:** Modelo + esquema + semilla (sin tocar sus tests salvo bugs de arnés evidentes)
**Semilla:** Reconstruida por nosotros (sin esperar al equipo)
**Seguridad:** Backup tipo campaña 56-defectos ANTES de tocar nada

## Contexto (diagnóstico ya realizado)

De 576 pruebas registradas en el repo tras el pull, quedan **52 hallazgos** concentrados en
6 módulos, con causas raíz ya identificadas:

| Cluster | Hallazgos | BD | Causa raíz |
|---|---|---|---|
| Antropometría | 15 Int + 1 Smoke | dev | `registrarMedicion()` falla silencioso (false con `Errores: []`); sospecha de columnas faltantes en `mediciones_antropometricas` o trigger |
| CargaBienestar | 8 Int + 1 Smoke | dev | `registro_rpe` vs modelo → error `'bd'` genérico |
| Lesiones | 8 Int + 1 Smoke | dev | `lesiones` vs modelo nuevo → error `'bd'` genérico |
| Asistencia | 7 Int + 1 Smoke | test | Semilla inexistente (atletas/sesiones/grupos) + columna `sesiones.token_qr` sin migrar en ninguna BD |
| Marcas | 6 Int + 1 Smoke | test | Misma semilla: PB del atleta 13 + regla anti-fraude (asistencia 'Presente') |
| Asignación | 2 Unit | SQLite | Defecto real: `registrar/editar` no persisten `dia_especifico` |
| Sesiones (Backend) | 1 | test | Contrato de `fecha` al editar |

NOTA: Horario, Asignación-Integration, Representantes, Grupo y Sesiones-Integration ya
quedaron verdes con la migración 009 + orden de suites + seed de entrenadores.

## Fases de ejecución

### Fase 0 — Backup y diagnóstico fino (2-3 h)
1. Backup en `docs/qa-pipeline/backup-remediacion-modulos-equipo/`:
   - `codigo-original/` (modelos afectados: Asignacion, MedicionAntropometrica,
     CargaBienestar, Lesion, Sesiones + los que surjan)
   - `CONTEXTO-Y-PLAN-REANUDACION.md` (mismo formato que el backup de la 56)
2. Script comparador modelo↔esquema: extraer columnas usadas en el SQL de cada modelo
   (Antropometria, CargaBienestar, Lesion, Asistencia/Sesion, Marca) contra dev y test.
   Salida: lista exacta de columnas/tablas faltantes por BD.
3. Identificar los puntos de fallo silencioso (frente-4) en cada modelo afectado.

### Fase 1 — Migración 010 (2-3 h)
- `migrations/010_alineacion_modulos_equipo_fase2.sql` (idempotente): `sesiones.token_qr`
  + columnas detectadas en Fase 0 (`mediciones_antropometricas`, `registro_rpe`, `lesiones`).
- Aplicar a `sis_natacion` y `sis_natacion_test` (misma mecánica que la 009).
- Criterio de salida: los errores de tipo "Unknown column" desaparecen de la corrida.

### Fase 2 — Semilla de pruebas (3-5 h) ← la más incierta
- `docs/qa-pipeline/seed-bd-pruebas.sql` v2 (idempotente, a test y donde aplique a dev):
  - Atletas 13 y 16 (Activos, con categoría válida y edad coherente).
  - Categorías FEVEDA mínimas (por los triggers de edad).
  - Entrenador propietario de sesión (los tests de Asistencia validan ownership).
  - Sesiones con `token_qr`, fechadas correctamente (no pasadas), con atletas convocados.
  - Asistencia 'Presente' del atleta 13 en su sesión (regla anti-fraude de Marcas).
  - Marcas activas/PB del atleta 13 (Libre, 100m, 50m) para el contexto PB.
- Derivar requisitos leyendo cada `setUp`/`payloadValido` de sus tests.
- Criterio de salida: los errores de FK/"BD semilla"/"Fraude Logístico" desaparecen.

### Fase 3 — Remediación de defectos de modelo (4-6 h)
- **Asignación** (1-2 h): `registrar/editar` persisten `dia_especifico` y campos de edición
  (test SQLite ya especifica el contrato).
- **Antropometría** (1-2 h): eliminar el fallo silencioso — si hay error de BD, debe
  registrarse en `obtenerErroresValidacion()`; corregir la causa raíz de la Fase 0.
- **CargaBienestar / Lesiones** (1-2 h): residual post-migración (si el `'bd'` era solo
  esquema, quedará verde; si hay defecto de modelo, corregir y documentar).
- **Sesiones Backend** (0.5 h): resolver contrato de fecha pasada al editar según el test.
- Regla: nunca tocar sus tests, salvo bug de arnés evidente (patrón `get_class($excepcion)`).

### Fase 4 — Re-ejecución completa + evidencia (1-2 h)
- Suites: Unit (306), Integration (149), Smoke (52), Backend (17), Selenium (52, con
  chromedriver si está disponible).
- Gate de residuos (verificar que la semilla y las pruebas no ensucian dev).
- Actualizar `informe-pipeline.md` con la nueva campaña y guardar consolas en
  `docs/qa-evidencia/Remediacion-Modulos-Equipo/`.
- Commit sugerido en rama nueva: `qa/remediacion-modulos-equipo`.

## Estimación total: 12-19 h efectivas (2-3 días laborales)

| Fase | H |
|---|---|
| 0 Backup + diagnóstico | 2-3 |
| 1 Migración 010 | 2-3 |
| 2 Semilla | 3-5 |
| 3 Modelos | 4-6 |
| 4 Re-ejecución + informe | 1-2 |

## Riesgos
1. **Semilla incompleta**: sus tests pueden depender de datos de SU máquina no documentados
   en los setUp (mitigación: iterar fallo a fallo; cada iteración ~10 min).
2. **Triggers de la BD semilla**: el backup SGRD trae triggers (ej. asignación de categoría
   por edad) que pueden interferir con la semilla (mitigación: sembrar datos coherentes con
   los triggers o desactivarlos puntualmente con FOREIGN_KEY_CHECKS).
3. **Defectos profundos de modelo** (Antropometría silencioso): si la raíz es lógica y no
   esquema, la fase 3 puede crecer (+2 h peor caso).
4. **Coordinación con el equipo**: si ellos tienen su migración/seed local, conviene pedirles
   el diff aunque decidimos no esperar (evitará duplicar esquema en 010).
