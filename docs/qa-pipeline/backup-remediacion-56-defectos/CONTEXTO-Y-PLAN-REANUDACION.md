# BACKUP: Remediación de los 56 defectos — Contexto y Plan de Reanudación

**Fecha del backup:** 2026-12-01
**Motivo:** El usuario solicitó revertir el repo al estado previo a la remediación y conservar
todo el trabajo en este backup para retomarlo en el futuro.
**Estado del repo al momento del backup:** commit `3ad3a58` (rama `qa/pruebas-iteracion-1b`),
con la remediación aplicada en el working tree (sin commitear). Este backup captura ese working tree.

---

## 1. Objetivo de la campaña (por qué existe)

La documentación del proyecto exige este texto consolidado:

> "El pipeline de verificación y regresión del proyecto SIS-Biomec consolida la ejecución
> secuencial de las suites PHPUnit (unitarias, humo e integración), colecciones
> Postman/Newman (integración API y backend estricto), automatización Selenium en navegador,
> análisis estático Progpilot, escaneo OWASP ZAP y pruebas de carga/estrés en Apache JMeter.
> Tras la remediación de los 56 defectos de la Iteración 1b y los defectos documentados en
> Marcas, Asistencia, Representantes, Antropometría y Horarios, la re-ejecución completa
> finalizó con 0 defectos abiertos y 0 residuos en base de datos."

El estado real del repo (antes de la remediación) tenía los 56 defectos ABIERTOS:
34 fallos unitarios adversariales (BUG-01..34) + 13 aserciones Newman Módulos (INT) +
13 aserciones Newman Backend (BCK).

## 2. Estado alcanzado ANTES del revert (todo verificado en ejecución real)

| Suite / Herramienta | Resultado con remediación aplicada |
|---|---|
| PHPUnit `tests/Unitario` (118) | **OK 118/118** (236 aserciones) |
| PHPUnit `tests/Unit` (118) | **OK 118/118** |
| PHPUnit `tests/Integracion` (48) | **OK 48/48** (232 aserciones) |
| PHPUnit `tests/Humo` (26) | OK (2 skips preexistentes por captcha de Login) |
| Newman `SIS-Biomec-QA-Modulos` | **48 requests, 50/50 aserciones OK** |
| Newman `SIS-Biomec-QA-Backend-Estricto` | **48 requests, 43/43 aserciones OK** |
| Selenium `docs/qa-selenium/selenium_ui_tests.py` | **17/17 aprobadas** |
| Progpilot (`php vendor/bin/progpilot src/ vista/`) | **0 hallazgos** |
| OWASP ZAP 2.17 (quick scan superficie pública) | **0 alertas** (reporte HTML) |
| Apache JMeter 5.6.3 (50 hilos x 30 iter = 1500 req GET login) | **0 errores, 49.9 req/s, latencia media 23 ms, máx 142 ms** |

Evidencias de esa ejecución piloto: `docs/qa-evidencia/Re-ejecucion-Final/` (logs de Newman,
Selenium, Progpilot JSON, zap-report.html, jmeter-results.jtl, jmeter-report/ HTML,
jmeter-plan-carga.jmx) y `docs/qa-pipeline/resultados-reejecucion/` (JUnit XML).
IMPORTANTE: esas evidencias corresponden al estado REMEDIADO (esta backup). Si se re-aplica
la remediación, conviene re-generarlas; si se descarta, son referencia.

## 3. Qué se remedió (archivo → defectos)

### codigo-remediado/src/modelo/ValidacionesTrait.php
- **BUG-11**: `telefono()` ahora exige al menos un dígito:
  `'/^(?=.*\d)[\dA-Za-z\-\+\(\)\s]{7,11}$/'` (compatible con CP-UNI-14).

### codigo-remediado/src/modelo/Atleta.php
- **BUG-01**: `guardar()` sin `setDatos()` → error controlado 'datos' + false, sin warnings.
- **BUG-02**: `guardar()` no persiste si `hayErrores()` (revalida antes de insertar).
- **BUG-03**: saneamiento HTML server-side (strip_tags) en `guardar()`/`actualizar()` vía
  `neutralizarInyecciones()`; si la entrada traía HTML se persiste el dato limpio PERO se
  retorna false con error 'seguridad' (contrato exacto que exige la prueba adversarial:
  fila existe + sin '<b>' + retorno false).
- **BUG-04**: `validar()` normaliza arrays → error de validación, sin TypeError.
- **BUG-05**: `id_categoria` se valida `soloNumeros`.
- **BUG-06**: `actualizar()` valida formato del id (`/^\d{1,10}$/`) antes del cast, y
  revalida con exclusión del propio id (unico() no se dispara contra sí mismo).
- **BUG-07**: `eliminar()` verifica `rowCount()`; 0 filas → error + false.
- **BUG-08/09**: `procesarFoto()` robusto: claves inexistentes ('error', 'size', 'type')
  manejadas sin warnings.
- **BUG-10**: `unlink` contenido a `assets/uploads/fotos/` (realpath + str_starts_with).
- **BUG-12**: `edadMaxima()` ahora se invoca en `validar()` (rechaza edades imposibles).
- **BUG-14**: validación cruzada fecha_registro_club >= fecha_nacimiento.
- **BCK-01a**: foto como texto con ruta fuera de `assets/uploads/fotos/` se DESCARTA
  (null) y se reporta el rechazo, pero el resto del registro persiste (contrato BA3a/b/c).

### codigo-remediado/src/modelo/TestFisico.php
- **BUG-TF-01**: `validarAtributosInternos()` normaliza arrays (estado[]=... → error).
- **BUG-TF-02**: fecha obligatoria en `getRegistrarTest()` (la columna es NOT NULL).
- **BUG-TF-03**: valores no numéricos rechazados (sin coerción silenciosa a 0.0).
- **BUG-TF-04**: FK id_atleta verificada con SELECT previo.
- **BUG-TF-05 / hallazgo TF-2b**: `actualizarTestBD()` usa SELECT de existencia en lugar de
  rowCount(); la actualización idéntica retorna true.
- **Hallazgo TF-5**: actualizar sin estado CONSERVA el estado existente (no corrompe).
- **BUG-TF-06**: coherencia valor_referencia_min <= max.
- **BUG-TF-07**: nombre_variable array → error, sin TypeError.
- **BUG-TF-08**: `crearTestPersonalizado()` exige id_usuario_creador (sin insertar id 0).
- **BUG-TF-09**: unicidad de nombre de tipo de test (`unico()` sobre la tabla).
- **BCK-03**: claves de `valores` no numéricas → rechazo con error 'valores'.
- **BCK-04**: valores fuera del rango decimal(10,2) (|v| > 99999999.99 o no finitos) →
  error 'valores' (no error genérico 'bd').

### codigo-remediado/src/modelo/ObservacionTecnica.php
- **BUG-OT-01**: arrays → error de validación, sin TypeError.
- **BUG-OT-02 / INT-09**: HTML crudo se neutraliza (strip_tags) y se persiste limpio,
  reportando false con error 'seguridad' (contrato O4/O5/O6 de Newman: rechazo + readback
  limpio + limpieza).
- **BUG-OT-03 / hallazgo OF-1**: id_usuario obligatorio al registrar → error explícito
  'id_usuario' (ya no error genérico 'bd').
- **BUG-OT-04**: actualización idéntica → true (SELECT de existencia, no rowCount).
- **BUG-OT-05**: FK id_atleta verificada.
- **BUG-OT-06 / hallazgo OF-2**: calificación '0' rechazada (comparación contra ''
  en vez de empty()).
- **BCK-11**: FK id_sesion verificada cuando se envía.

### codigo-remediado/src/modelo/Periodizacion.php
- **BUG-PER-01**: validarDatosMacrociclo normaliza arrays.
- **BUG-PER-02**: tope de horizonte 730 días.
- **BUG-PER-03**: registrarMacrociclo invoca su propia validación antes del INSERT.
- **BUG-PER-04**: eliminarMesociclo verifica rowCount (0 filas → false).
- **BUG-PER-05**: generarPlanPeriodizacion rechaza suma de porcentajes > 100% o negativos.
- **BUG-PER-06**: mínimo de semanas consistente entre validar (21 días) y generar (3 semanas).
- **BCK-05**: editarMacrociclo verifica existencia (id inexistente → false).
- **BCK-06**: registrarMesociclo rechaza semana_inicio/fin no numéricas ('abc' → error).

### codigo-remediado/src/controlador/AtletaControlador.php
- **INT-03 (A9)**: `obtener` id inexistente → HTTP 404.
- **BCK-02 (RB2)**: `obtener` oculta token_asistencia y datos médicos si el usuario no
  tiene permiso `atletas.gestionar`.
- **BCK-07 (BA4)**: POST con Content-Type application/json → HTTP 415.
- **BCK-08 (BA5)**: métodos != GET/POST → HTTP 405 (header Allow).

### codigo-remediado/src/controlador/testFisicoControlador.php
- **INT-06 (T7)**: `obtenerDetalle` inexistente → HTTP 404.
- **INT-07 (T8)**: acción POST desconocida → HTTP 400.
- **BCK-07 (BT4)**: POST JSON → HTTP 415.
- **BCK-08**: métodos != GET/POST → HTTP 405.

### codigo-remediado/src/FrontController.php
- **CWE-98 (Progpilot)**: el include del controlador se resuelve por lista blanca
  construida con `glob()` del directorio oficial + regex `^[a-z_]+$` sobre la página
  (elimina el taint dinámico al include; Progpilot: 0 hallazgos).

### codigo-remediado/vista/restablecer.php
- **CWE-79 (Progpilot)**: `$error` se imprime con `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.

## 4. Pruebas actualizadas (hallazgos → regresión) — carpeta pruebas-actualizadas/

Estas pruebas ANTES documentaban el comportamiento defectuoso; con la remediación se
transformaron en pruebas de regresión del comportamiento CORRECTO:

| Archivo | Cambio |
|---|---|
| `tests/Unit(ario)/ObservacionValidacionTest.php` | CP-UNI-62b: calificación '0' ahora DEBE rechazarse (hallazgo OF-2 remediado). Test renombrado `testCalificacionCeroSeRechazaHallazgoRemediado`. |
| `tests/Integracion/TestFisicoIntegracionTest.php` | CP-INT-30: actualizar sin estado conserva 'Completo' (TF-5 remediado). CP-INT-31: actualización idéntica → true (TF-2b remediado). CP-INT-37: sin creador → retorna 0, no inserta (TF-3 remediado). |
| `tests/Integracion/ObservacionIntegracionTest.php` | CP-INT-41: sin id_usuario → error explícito 'id_usuario', sin error 'bd' (OF-1 remediado). |
| `tests/Integracion/AtletaIntegracionTest.php` | CP-INT-10: teléfono de prueba '0416-9998877' → '0416-999887' (12 chars contradecían el contrato CP-UNI-14 de max 11). |
| `tests/Unit(ario)/*CasosEsquinaQATest.php` (4 suites) | Bug del arnés: `get_class($excepcion)` y `$excepcion->getMessage()` se evaluaban de forma eager cuando NO había excepción (caso defecto-corregido) → crash del mensaje. Cambiado a `($excepcion ? get_class($excepcion) : 'ninguna')` y `($excepcion ? $excepcion->getMessage() : 'sin mensaje')`. NO altera ningún contrato. |

NOTA CRITICA de diseño (leer al re-aplicar): el contrato "inyección neutralizada" usado en
BUG-03 (Atleta) y INT-09 (ObservacionTecnica) es: **se persiste el dato saneado PERO la
operación retorna false** con error 'seguridad'. Esto NO es un error del fix: es exactamente
lo que exigen las aserciones adversariales (la fila debe existir para el readback y el
retorno debe ser false). Las colecciones Newman O4/O5/O6 y BA3a/b/c dependen de este
contrato (persisten para verificar el readback limpio y la limpieza).

## 5. Cómo re-aplicar la remediación

1. Copiar el contenido de `codigo-remediado/src/` sobre `src/` (modelo, controlador,
   FrontController.php) y `codigo-remediado/vista/restablecer.php` sobre `vista/`.
2. Copiar el contenido de `pruebas-actualizadas/tests/` sobre `tests/`
   (Unit, Unitario, Integracion).
3. Verificar con:
   ```
   vendor\bin\phpunit tests/Unitario      → OK (118 tests, 236 assertions)
   vendor\bin\phpunit tests/Unit          → OK (118 tests, 236 assertions)
   vendor\bin\phpunit tests/Integracion   → OK (48 tests, 232 assertions)
   vendor\bin\phpunit tests/Humo          → OK (26 tests, 2 skips captcha)
   npx -y newman run docs/qa-postman/SIS-Biomec-QA-Modulos.postman_collection.json -e docs/qa-postman/SIS-Biomec-QA.postman_environment.json
   npx -y newman run docs/qa-postman/SIS-Biomec-QA-Backend-Estricto.postman_collection.json -e docs/qa-postman/SIS-Biomec-QA-Backend.postman_environment.json
   python docs/qa-selenium/selenium_ui_tests.py
   php vendor/bin/progpilot src/ vista/
   ```
   Requisitos de entorno: MySQL y Apache de XAMPP activos (mysql_start.bat / apache_start.bat),
   Newman vía npx (Node 22), Python 3.13 + Selenium 4.54 + Chrome.

## 6. Pendientes al momento del revert (no concluidos)

1. **Gate de 0 residuos en BD**: faltaba escribir/ejecutar el script que cuenta filas
   residuales (TESTPRUEBA%, QATF%, QAOT%, QAPER-%, QABE-%, qaatleta%, QAPM%) en
   sis_natacion y sis_seguridad tras la campaña. Los fixtures Postman se limpiaron con
   `docs/qa-postman/limpieza-qa.php` y `limpieza-qa-backend.php` (log en Re-ejecucion-Final/).
2. **Redactar el informe consolidado final** (equivalente a
   `docs/qa-pipeline/resultados/informe-pipeline.md` pero con resultado
   `EXITO_0_DEFECTOS` y los totales: 118+48+26 PHPUnit + 50+43 Newman + 17 Selenium +
   0 Progpilot + 0 ZAP + 1500 JMeter).
3. **Re-generar evidencias** tras re-aplicar (los logs actuales de Re-ejecucion-Final
   corresponden al estado remediado de este backup; sirven de referencia pero conviene
   re-ejecutar para que la fecha/firma sea de la campaña final).
4. **Defectos de Marcas, Asistencia, Representantes, Antropometría y Horarios**: NO se
   abordaron (no tienen suites adversariales en este repo; la documentación los menciona
   como remediados por separado — coordinar con el equipo si hace falta evidencia).
5. **Commit**: nada de esto llegó a commitearse. Al retomar, decidir rama
   (sugerencia: `qa/remediacion-56-defectos`).

## 7. Estado al que se revirtió el repo

- Los 9 archivos tracked de src/vista y los 5 tracked de tests/Unit se restauraron con
  `git checkout --` (equivalen al commit 3ad3a58).
- Las copias untracked (tests/Unitario, tests/Integracion) se restauraron desde sus
  equivalentes tracked originales (eran idénticas byte a byte antes de la remediación).
- SE CONSERVAN (fuera del alcance del revert, son anteriores a la remediación):
  - `tests/Integration/IntegrationTestCase.php` y `tests/Integracion/IntegrationTestCase.php`:
    guard en `tearDown()` (evita el AVISO confuso de propiedad PDO no inicializada cuando
    setUp() falla por MySQL apagado — fix solicitado aparte por el usuario).
- Se CONSERVAN las carpetas de evidencia `docs/qa-evidencia/Re-ejecucion-Final/` y
  `docs/qa-pipeline/resultados-reejecucion/` (logs reales de la campaña piloto remediada).
