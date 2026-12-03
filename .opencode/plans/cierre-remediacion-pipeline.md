# PLAN: Cierre total — Remediación 56 re-aplicada + Pipeline consolidado + Commit

**Fecha:** 2026-12-01 · **Estado:** Aprobado por el usuario, pendiente de ejecución
**Decisiones del usuario:** pipeline = script consolidado PowerShell · commit = uno al final en rama `qa/remediacion-completa`

## Verificaciones previas ya hechas (read-only)
- El merge del equipo NO tocó los 9 archivos de la campaña 56 (git diff 3ad3a58..HEAD vacío).
- Working tree limpio en esos 9 archivos (mis fixes de hoy usaron archivos distintos).
- La re-aplicación del backup `backup-remediacion-56-defectos/` es un copy-paste sin conflictos.

## Fase A — Re-aplicar remediación de la campaña 56 (20 min)
1. Copiar `backup-remediacion-56-defectos/codigo-remediado/src/` sobre `src/`
   (ValidacionesTrait, Atleta, TestFisico, ObservacionTecnica, Periodizacion,
   AtletaControlador, testFisicoControlador, FrontController) y `vista/restablecer.php`.
2. Copiar `backup-remediacion-56-defectos/pruebas-actualizadas/tests/` sobre `tests/`
   (Unit + Unitario: arnés get_class ya convertido; Integration/Integracion: CP-INT-30/31/37/41,
   CP-UNI-62b, teléfono CP-INT-10).
   - NOTA: las carpetas en español (Unitario/Integracion) también se actualizan para
     mantener las copias espejo consistentes.
3. php -l de los 9 archivos + list-tests de smoke.

## Fase B — Validación cruzada completa (1-1.5 h)
Batería con seed fresco:
1. `vendor\bin\phpunit --testsuite Unit` → meta: **306/306** (los 33 fallos desaparecen)
2. `--testsuite Integration` → **113/113**
3. `--testsuite Smoke` → **47/47**
4. `--testsuite Backend` → **17/17**
5. `-c phpunit-modulos-real.xml` → **40 OK + 1 skip**
Riesgo acotado: interacción del `Atleta::guardar/actualizar` endurecido con tests de
módulos nuevos → ajuste en caliente si aparece (contrato documentado en el backup).
Gate de residuos al final (script verificar-residuos.php ya existe en docs/qa-pipeline/
— verificar/reutilizar).

## Fase C — Pipeline consolidado (45 min)
Crear `docs/qa-pipeline/pipeline-completo.ps1`:
1. Pre-condiciones: MySQL + Apache arriba (arranque si caídos)
2. Seed a test + dev
3. Ejecución secuencial de las 5 familias (Unit, Integration, Smoke, Backend, Modulos-Real)
   con logs a `docs/qa-pipeline/resultados-cierre/`
4. Gate de residuos en BD (conteo TESTPRUEBA/QA* post-corrida)
5. Consolidación: generar/actualizar `informe-pipeline.md` con resultado
   `EXITO_0_DEFECTOS` y totales de las 5 familias
6. Exit code no-cero si cualquier familia falla (CI-friendly)

## Fase D — Cierre (15 min)
1. Informe final de campaña (actualizar informe-modulos-equipo.md o nuevo
   informe-cierre con ambas campañas).
2. Ejecutar `pipeline-completo.ps1` una vez como corrida de certificación.
3. Commit único en rama nueva `qa/remediacion-completa`:
   - fixes módulos equipo (modelos + bootstrap + configs + migraciones 009/010 + seed)
   - remediación 56 re-aplicada (9 códigos + pruebas actualizadas)
   - docs (manual, instalación, informes, backups)
   - pipeline-completo.ps1
   Mensaje: QA: remediacion completa (56 defectos + modulos equipo) + pipeline consolidado 0 defectos

## Duración total estimada: 2-3 h
