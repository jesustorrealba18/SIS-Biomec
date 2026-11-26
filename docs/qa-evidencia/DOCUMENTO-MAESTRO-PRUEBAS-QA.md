# DOCUMENTO MAESTRO — CORPUS COMPLETO DE PRUEBAS QA
## SIS-Biomec (Sistema de Información para el Seguimiento Biomecánico y Deportivo — Natación)

> Documento único de consulta (preparado para ingesta por IA). Consolidad toda la campaña de
> pruebas ejecutada sobre 4 módulos del backend: **Atleta, TestFisico, ObservacionTecnica,
> Periodizacion**. Incluye: qué se probó, cómo se probó, con qué herramientas, qué se esperaba,
> qué se obtuvo, la evidencia textual de cada resultado y cómo reproducir todo.

---

## 1. IDENTIFICACIÓN DE LA CAMPAÑA

| Campo | Valor |
|---|---|
| Proyecto | SIS-Biomec — `C:\xampp\htdocs\SIS-Biomec` — GitHub `jesustorrealba18/SIS-Biomec` |
| Módulos bajo prueba | `src/modelo/Atleta.php` (637 líneas), `src/modelo/TestFisico.php` (911), `src/modelo/ObservacionTecnica.php` (302), `src/modelo/Periodizacion.php` (663) + sus controladores HTTP |
| Fechas de ejecución | 2026-11-09 a 2026-11-13 |
| Rol | Ingeniero de QA (enfoque adversarial/escéptico) |
| Enfoque | Asumir que el código falla y demostrarlo con evidencia reproducible |
| Niveles | Unitarias (PHPUnit) · Humo (HTTP real) · Integración (Postman/Newman) · Backend estricto (Postman/Newman) |
| Mocks usados | **Ninguno** — toda la cadena HTTP → sesión PHP → FrontController → controlador → modelo → MariaDB → RBAC (`sis_seguridad`) → bitácora/notificaciones fue real |

### Resultado global

| Campaña | Casos | Aserciones | Defectos confirmados |
|---|---|---|---|
| Unitarias adversariales (PHPUnit) | 39 pruebas | 51 | **34** (BUG-*, TF-*, OT-*, PER-*) |
| Humo HTTP (PHPUnit) | 8 pruebas | 83 | 0 (8/8 aprobadas) |
| Integración Postman/Newman | 48 requests | 50 | **12** (INT-01…INT-12) — 13 aserciones fallidas |
| Backend estricto Postman/Newman | 48 requests | 43 | **10** (BCK-01…BCK-12) — 13 aserciones fallidas |
| **TOTAL** | **143 casos** | **227 aserciones** | **56 registros de defecto** (algunos comparten causa raíz, documentado en §7) |

Severidad consolidada: **3 críticos** (XSS almacenado, borrado arbitrario de archivos remoto, HTTP
500 por entrada maliformada) · **8 altos** · resto medios/bajos.

---

## 2. ENTORNO Y HERRAMIENTAS (exactas)

| Componente | Detalle |
|---|---|
| Servidor web | Apache 2.4 (XAMPP) — `http://localhost/SIS-Biomec` |
| PHP | 8.0.30 (ZTS, XAMPP), extensiones: `pdo_mysql`, `gd`, `mbstring` |
| Base de datos | MariaDB (XAMPP) — `sis_natacion` (módulos) y `sis_seguridad` (usuarios/roles/permisos/bitácora) |
| PHPUnit | 9.6.38 (vía Composer, `vendor\bin\phpunit`) |
| Postman/Newman | Colección v2.1 ejecutada con `npx newman` (Node 22.14.0), `--timeout-request 20000` |
| Verificación BD/limpieza | Scripts PHP con PDO directo |
| Usuarios de prueba | `qa.pm.admin@qa.test` (rol Administrador), `qa.pm.noperm@qa.test` (sin roles), `qa.pm.lectura@qa.test` (rol QA SoloLectura con SOLO `atletas.ver`) — password `ClaveQA123*`, creados por `docs/qa-postman/setup-qa-usuarios.php` y `setup-qa-backend.php` |
| Fixtures | `fixtures/shell.png` (payload PHP disfrazado de PNG), `fixtures/valid.png` (PNG real 64×64), `victima-borrar.txt` (archivo víctima del PoC de borrado) |
| Datos de apoyo reales | atletas id 1-2, tipo test 1 (con variables 1-3), aspectos 1-3, temporadas 1-2, grupos 1-3, categorías FEVEDA activas |

Esquemas verificados antes de cada afirmación (`SHOW CREATE TABLE`) — hechos clave confirmados:
`atletas` (UNIQUE cedula, UNIQUE token, FK id_categoria), `registros_test`/`valores_test`/
`observaciones_tecnicas` **SIN FK** (permite huérfanos), `fecha NOT NULL` en registros_test,
`fases→mesociclos→microciclos` con `ON DELETE CASCADE` (desestimó una hipótesis de huérfanos).

---

## 3. METODOLOGÍA Y CRITERIOS

**Cómo se diseñó cada prueba:**
1. Análisis estático función por función de cada modelo, anotando casos esquina: nulos/indefinidos,
   arrays donde se esperan strings, desbordamientos (`(int)'99999999999999999999'` → `PHP_INT_MAX`),
   coerciones silenciosas de PHP (`(float)'abc' = 0.0`), claves inexistentes (`$archivo['error']`),
   semántica de `rowCount()` de MySQL (cuenta filas *cambiadas*), falsy de `empty('0')`,
   operaciones de archivos sin validación de ruta.
2. Verificación del esquema real de BD antes de afirmar defecto alguno.
3. Cada hipótesis se materializó en una prueba que **aserta el CONTRATO CORRECTO** — si la prueba
   falla, el defecto quedó reproducido. Nunca se "suavizó" una aserción para que pasara.
4. Prueba de control (camino feliz) en cada suite: si el control pasa, los fallos son defectos del
   código y no del entorno.
5. Marcadores de datos de prueba (`qaatleta`, `QATF`, `QAOT`, `QAPER`, `qapm`, `QABE`, `qabe`) y
   limpieza en `tearDown()`/scripts; **0 residuos verificados tras cada corrida**.

**Criterios de severidad:**
- **Crítica**: explotable de seguridad (XSS almacenado, borrado arbitrario remoto) o caída del
  servicio (HTTP 500 controlable por el cliente).
- **Alta**: persistencia de datos inválidos, crash no capturado (TypeError), fuga de datos.
- **Media**: falsos éxitos, fallos silenciosos sin diagnóstico, validaciones ausentes.
- **Baja**: desviaciones de contrato REST (200/null en vez de 404), inconsistencias de reglas.

---

## 4. CAMPAÑA 1 — PRUEBAS UNITARIAS ADVERSARIALES (PHPUnit)

**Suites:** `tests/Unit/AtletaCasosEsquinaQATest.php` (14 pruebas), `TestFisicoCasosEsquinaQATest.php`
(10), `ObservacionTecnicaCasosEsquinaQATest.php` (7), `PeriodizacionCasosEsquinaQATest.php` (8).
**Comando:** `vendor\bin\phpunit tests\Unit\<Suite>.php`

### 4.1 Módulo Atleta — 13 defectos

| ID | Sev. | Función (línea) | Entrada adversarial | Evidencia textual del fallo |
|---|---|---|---|---|
| BUG-01 | Media | `guardar()` :192 | `guardar()` sin `setDatos()` | `[Warning] Undefined array key "token_asistencia" en Atleta.php:192` |
| BUG-02 | Alta | `guardar()` :165-229 | teléfono 15 dígitos (validación lo rechaza, BD varchar(20) lo admite) | `guardar() retorno true con errores de validacion activos y persistio un telefono invalido` |
| BUG-03 | Crítica | `setCampo()` :31 + `guardar()` | `setCampo('telefono','<b>HACK</b>123')` | `XSS ALMACENADO — la BD guarda "<b>HACK</b>123"` |
| BUG-04 | Alta | `setDatos()/validar()` :76 | `cedula` como array | `[TypeError] requerido(): Argument #1 ($valor) must be of type string, array given` |
| BUG-05 | Media | `validar()` :152 | `id_categoria='abc'` | `id_categoria="abc" pasa la validacion sin ser numerico` (fallo FK silencioso) |
| BUG-06 | Media | `actualizar()` :232 | `id_atleta='99999999999999999999'` (overflow) | `fallo de actualizar() por id desbordado no deja ningun error registrado` |
| BUG-07 | Media | `eliminar()` :333 | id inexistente | `eliminar(999999999) retorno true sin haber desactivado ninguna fila` |
| BUG-08 | Media | `procesarFoto()` :557 | `procesarFoto([])` | `[Warning] Undefined array key "error"` |
| BUG-09 | Media | `procesarFoto()` :572 | upload sin clave `size` | `[Warning] Undefined array key "size"` |
| BUG-10 | Crítica | `procesarFoto()` :631-633 | `fotoActual` fuera del directorio de fotos | `procesarFoto() BORRO un archivo fuera de assets/uploads/fotos/` (PoC con víctima real) |
| BUG-11 | Media | `validar()` :110 | teléfono `'+++++++'` | `telefono="+++++++" (sin un solo digito) pasa la validacion` |
| BUG-12 | Media | `validar()` :92-95 | `fecha_nacimiento='1900-01-01'` | `fecha 1900-01-01 (126 anos) pasa la validacion; edadMaxima() existe pero jamas se invoca` |
| BUG-14 | Baja | `validar()` :118-121 | registro club 1901 < nacimiento 2010 | `registro en el club (1901) anterior al nacimiento (2010) pasa la validacion` |

Descartado con evidencia: QA-13 (correo 160+ chars) — `filter_var` de PHP 8.0 ya lo rechaza.

### 4.2 Módulo TestFisico — 9 defectos

| ID | Sev. | Función | Entrada | Evidencia |
|---|---|---|---|---|
| BUG-TF-01 | Alta | `validarAtributosInternos()` :53 | `estado[]` como array | `TypeError … enEnum(): Argument #1 ($valor) must be of type string, array given` |
| BUG-TF-02 | Media | :44-46 | sin fecha (columna NOT NULL) | fallo reportado solo como `{"bd":"Error interno…"}` |
| BUG-TF-03 | Alta | `registrarTestBD()` :122 | `valores[1]='no-es-un-numero'` | `la BD guardo la medicion "'0.00'" (coercion silenciosa (float)… = 0.0)` |
| BUG-TF-04 | Media | :39-42 | `id_atleta=99999999` | registro huérfano persistido (sin FK) |
| BUG-TF-05 | Media | `actualizarTestBD()` :185 | actualizar sin cambios | `rowCount()=0 se confunde con inexistencia` → "No se encontro el registro" |
| BUG-TF-06 | Media | `crearTipoPredefinido()` | min=100 > max=10 | tipo creado sin validación cruzada |
| BUG-TF-07 | Alta | :477 | `nombre_variable` array | `[TypeError] trim(): Argument #1 ($string) must be of type string, array given` |
| BUG-TF-08 | Media | `crearTestPersonalizado()` :724 | sin `id_usuario_creador` | `[Warning] Undefined array key "id_usuario_creador"` + inserta 0 |
| BUG-TF-09 | Media | :437-528 | nombre duplicado | duplicado exacto creado (sin UNIQUE ni `unico()`) |

### 4.3 Módulo ObservacionTecnica — 6 defectos

| ID | Sev. | Función | Entrada | Evidencia |
|---|---|---|---|---|
| BUG-OT-01 | Alta | `validarAtributosInternos()` :61 | `observacion_texto` array | `[TypeError] longitud(): Argument #1 ($valor) must be of type string, array given` |
| BUG-OT-02 | Crítica | `getRegistrarObservacion()` | texto `<b>HACK</b>` | `XSS ALMACENADO — la BD guarda "<b>HACK</b> QAOT-XSS…"` (HTML crudo sin saneamiento) |
| BUG-OT-03 | Media | :36-65 | sin `id_usuario` (NOT NULL) | error genérico `bd`, sin campo |
| BUG-OT-04 | Media | `actualizarObservacionBD()` :150 | actualizar sin cambios | rowCount=0 → "No se encontro la observacion" |
| BUG-OT-05 | Media | :39-42 | `id_atleta=99999999` | observación huérfana persistida |
| BUG-OT-06 | Alta | :49-54 | `calificacion='0'` | `calificacion 0 se persiste (el !empty('0') salta el enEnum)` — BD guarda 0 |

### 4.4 Módulo Periodizacion — 6 defectos

| ID | Sev. | Función | Entrada | Evidencia |
|---|---|---|---|---|
| BUG-PER-01 | Alta | `validarDatosMacrociclo()` :44 | `id_temporada` array | `[TypeError] requerido(): … must be of type string, array given` |
| BUG-PER-02 | Media | :57-69 | `fecha_fin=2999-12-31` | `un macrociclo 2026-01-01 a 2999-12-31 (973 anos) pasa la validacion` |
| BUG-PER-03 | Media | `registrarMacrociclo()` :141 | datos incompletos | `[Warning] Undefined array key "fecha_inicio"` + no invoca su propia validación |
| BUG-PER-04 | Media | `eliminarMesociclo()` :496-518 | id inexistente | `retorno true sin haber eliminado ninguna fila (falso exito)` |
| BUG-PER-05 | Alta | `generarPlanPeriodizacion()` :182-235 | `pct_realizacion=101` | plan generado con `realizacion 100%, acumulacion 7.7%` (184% de distribución) |
| BUG-PER-06 | Baja | validar vs generar | macrociclo de 21 días exactos | validar acepta (≥21 días) pero generar rechaza ("Minimo 4 semanas") |

**Totales PHPUnit por suite:** Atleta 14 pruebas/19 aserciones/13 fallos · TestFisico 10/12/9 ·
ObservacionTecnica 7/9/6 · Periodizacion 8/11/6. Controles (camino feliz) de cada suite: OK.
Logs: `docs/qa-evidencia/<Modulo>/phpunit-ejecucion-*.txt`.

---

## 5. CAMPAÑA 2 — PRUEBAS DE HUMO (HTTP real, PHPUnit)

**Suite:** `tests/Feature/SmokeModulosQATest.php` — **8/8 pruebas, 83/83 aserciones aprobadas.**
Log: `docs/qa-evidencia/Integracion-Postman/phpunit-smoke-modulos.txt`.

| CP | Verificación | Resultado |
|---|---|---|
| M1 | Login QA real contra `sis_seguridad` establece `PHPSESSID` (regenerado) | OK |
| M2 | Password incorrecto NO establece sesión | OK |
| M3 | `atleta&accion=listar` sin sesión → 302 login | OK |
| M4-M7 | Con sesión: endpoints JSON de los 4 módulos (`listar`, `categorias`, `listarTiposTests`, `listarAtletasSelect`, `listarAspectosTecnicos`, `listarObservaciones`, `obtenerTemporadas`, `obtenerGrupos`, `listarMacrociclos`) → 200 + JSON con datos; vistas HTML cargan | OK |
| M8 | Usuario autenticado sin permisos → **403** | OK |

---

## 6. CAMPAÑAS POSTMAN (integración y backend estricto)

### 6.1 Cómo se construyeron las colecciones

- **Colecciones:** `docs/qa-postman/SIS-Biomec-QA-Modulos.postman_collection.json` (integración,
  48 requests) y `SIS-Biomec-QA-Backend-Estricto.postman_collection.json` (backend, 48 requests).
- **Entornos:** `SIS-Biomec-QA.postman_environment.json` y `SIS-Biomec-QA-Backend.postman_environment.json`.
- **Técnicas usadas:** cookie jar automático (sesión PHP real), pre-request scripts (datos únicos
  por corrida: `ts=Date.now()`, cédulas/correos, `'X'.repeat(476)` para 500 chars exactos, fechas
  relativas), tests de contrato (`pm.test`), `pm.sendRequest` paralelo (concurrencia de 2 INSERT
  con misma cédula; 6 logins fallidos + 1 correcto; 2 GET paralelos con la misma cookie),
  `pm.cookies.get('PHPSESSID')` para inyectar la cookie en `sendRequest`, cuerpos `urlencoded`
  con claves array PHP (`cedula[]=`, `estado[]=`, `valores[abc]`), `formdata` con archivos reales,
  cuerpo `raw` JSON para probar Content-Type, cadenas de requests con variables (guardar → listar
  → capturar id → editar), métodos PUT/HEAD.
- **Ejecución:** `npx newman run <colección> -e <entorno> --timeout-request 20000 --reporters cli`.
- **Verificaciones que el sandbox de Newman no puede hacer** (existencia de archivos en disco,
  contenido exacto de la BD) se hicieron con scripts PHP post-ejecución.

### 6.2 Campaña de integración — 48 requests / 50 aserciones / 13 fallos → 12 defectos

Defectos INT (endpoint + evidencia):

| ID | Sev. | Endpoint | Esperaba | Obtuvo (evidencia) |
|---|---|---|---|---|
| INT-01 | Media | `POST ?p=atleta` `cedula[]` | warning validación | `{"status":"error","message":"Error interno del servidor."}` |
| INT-02 | Media | `POST ?p=atleta` eliminar id 999999999 | error | `success` "Atleta desactivado correctamente." |
| INT-03 | Baja | `GET ?p=atleta&accion=obtener&id=…` | 404 | `200` con cuerpo `null` |
| INT-04 | Alta | `POST ?p=testFisico` valores no numérico | rechazo | `success` — guarda 0.00 |
| INT-05 | **Crítica** | `POST ?p=testFisico` `estado[]` | sin 5xx | `el servidor reviento con 500: <!DOCTYPE html>…` (la rama registrar del controlador no tiene try/catch) |
| INT-06 | Baja | `GET ?p=testFisico&accion=obtenerDetalle&id=…` | 404 | `200 null` |
| INT-07 | Baja | `POST ?p=testFisico` acción desconocida | 4xx | `200` "Accion no soportada" |
| INT-08 | Alta | `POST ?p=observacionesTecnicas` `calificacion=0` | warning | `success` (0 persistido) |
| INT-09 | **Crítica** | `POST …observacionesTecnicas` + readback listar | rechazo/saneamiento | `success` y el listado sirve `"<b>HACK</b> QAPM-XSS…"` crudo |
| INT-10 | Media | `POST ?p=periodizacion` `fecha_fin=2999-12-31` | warning | `success` (macro de 973 años persistido) |
| INT-11 | Alta | `generarPeriodizacion` `pct_realizacion=101` | error | `success` con `realizacion 100% / acumulacion 7.7%` |
| INT-12 | Media | `eliminarMesociclo` 999999999 | error | `{"status":"success"}` |

**Verificaciones superadas en esta campaña:** login válido/inválido · cédula duplicada rechazada ·
**concurrencia: 2 INSERT simultáneos con misma cédula → exactamente 1 éxito** (UNIQUE + rollback) ·
sexo inválido rechazado · **payload SQL (`V-' OR '1'='1'; --`) rechazado por validación** ·
**upload de "PNG" con código PHP rechazado** (errores.foto; payload ni ejecutado ni reflejado) ·
RBAC 403 (página y escritura, 0 filas creadas) · transición de estado inválida rechazada ·
jerarquía ATR consistente (1 mesociclo/fase, microciclos completos) · tiempos 14-130 ms sin timeouts.

### 6.3 Campaña backend estricto — 48 requests / 43 aserciones / 13 fallos → 10 defectos

Defectos BCK (endpoint + evidencia):

| ID | Sev. | Endpoint | Esperaba | Obtuvo (evidencia) |
|---|---|---|---|---|
| BCK-01 | **Crítica** | `POST ?p=atleta` guardar+editar encadenados | rechazo de ruta en `foto` | **Cadena remota completa:** (a) `guardar` con `foto="docs/…/victima-borrar.txt"` (texto) → `success`, ruta almacenada en BD; (b) `editar` subiendo PNG real → `unlink` ejecuta la ruta → **verificación post-run: "VICTIMA: BORRADA por la cadena"** |
| BCK-02 | Alta | `GET ?p=atleta&accion=obtener&id=1` con rol de SOLO `atletas.ver` | detalle limitado | devuelve `token_asistencia` (suplantación de QR) + `grupo_sanguineo`/`alergias` |
| BCK-03 | Media | `POST ?p=testFisico` `valores[abc]=5` | warning | `success`; BD: `{"id_variable":"0","valor":"5.00","unidad_medida":""}` |
| BCK-04 | Media | `valores[1]=99999999999` | error del campo `valores` | warning genérico `bd` sin campo |
| BCK-05 | Media | `POST ?p=periodizacion` editar 999999999 | error | `success` |
| BCK-06 | Media | `guardarMesociclo` semanas `abc`/`xyz` | warning | `success`; BD: `{"semana_inicio":"0","semana_fin":"0"}` |
| BCK-07 | Baja | body JSON a endpoints form (Atleta y TestFisico) | 400/415 | `200` "acción no reconocida" |
| BCK-08 | Baja | `PUT` al endpoint | 405 | `200 OK` (renderiza la vista) |
| BCK-11 | Media | `observacionesTecnicas` `id_sesion=999999` | warning | `success`; BD: `{"id_sesion":"999999"}` huérfana |
| BCK-12 | Media | `observacion_texto` con byte nulo `%00` | saneamiento/rechazo | `success`; BD: HEX del texto `…78 00 79` persistido |

**Verificaciones superadas en esta campaña:** RBAC granular por acción (ver=200, crear/eliminar=403,
módulo ajeno=403) · boundaries exactos (cédula 6 y 9 dígitos, nombres 101, teléfono 12, dirección
201, observaciones 501 rechazadas y 500 exactas aceptadas, calificación `3.7` rechazada, macrociclo
20 días rechazado, estado `X` rechazado) · **anti-fuerza bruta: 6 logins fallidos → cuenta
BLOQUEADA** · concurrencia de sesión (2 GET paralelos, ambos < 5 s) · HEAD sin cuerpo · cabeceras
de seguridad presentes · cookie HttpOnly.

---

## 7. CAUSA RAÍZ TRANSVERSAL Y SOLAPAMIENTOS

- **`guardar()/actualizar()` nunca consultan `hayErrores()` antes de escribir en BD** → origen de
  BUG-02, BUG-03, BUG-05 y de la mitad silenciosa de INT-04/08/10/11.
- **Controladores sin manejo homogéneo de errores** → la rama `registrar` de testFisicoControlador
  no tiene `try/catch` (INT-05: HTTP 500); Atleta sí lo tiene pero devuelve "error interno" sin
  detalle (INT-01).
- **Castings silenciosos de PHP sin validación previa** (`(int)`, `(float)`) → BCK-03, BCK-06,
  BUG-TF-03.
- **`rowCount()===0` interpretado como inexistencia** (MySQL cuenta filas cambiadas) → BUG-TF-05,
  BUG-OT-04.
- **`empty()` con falsy** (`'0'`) que salta validaciones → BUG-OT-06/INT-08.
- **Sin saneamiento HTML server-side** → BUG-OT-02/INT-09 (XSS almacenado).
- **Operaciones de archivos con rutas no validadas** → BUG-10 = BCK-01 (misma causa raíz; BCK-01
  demostró la explotación REMOTA completa en 3 pasos HTTP).
- **Sin códigos HTTP de error** (404/405/415) en el API → INT-03/06/07, BCK-07, BCK-08.
- **Sin FK ni validación de existencia en referencias** → BUG-TF-04, BUG-OT-05, BCK-11.

---

## 8. EVIDENCIA DE QUE SE EJECUTARON (inventario y contenido)

| Evidencia | Ruta | Contenido verificable |
|---|---|---|
| Log PHPUnit Atleta | `docs/qa-evidencia/Atleta/phpunit-ejecucion-AtletaCasosEsquina.txt` | `Tests: 14, Assertions: 19, Failures: 13` + mensajes BUG- |
| Log PHPUnit TestFisico | `docs/qa-evidencia/TestFisico/phpunit-ejecucion-TestFisico.txt` | `Tests: 10, Assertions: 12, Failures: 9` |
| Log PHPUnit ObservacionTecnica | `docs/qa-evidencia/ObservacionTecnica/phpunit-ejecucion-ObservacionTecnica.txt` | `Tests: 7, Assertions: 9, Failures: 6` |
| Log PHPUnit Periodizacion | `docs/qa-evidencia/Periodizacion/phpunit-ejecucion-Periodizacion.txt` | `Tests: 8, Assertions: 11, Failures: 6` |
| Log smoke | `docs/qa-evidencia/Integracion-Postman/phpunit-smoke-modulos.txt` | `OK (8 tests, 83 assertions)` |
| Log Newman integración | `docs/qa-evidencia/Integracion-Postman/newman-ejecucion.txt` | `requests 48 / assertions 50 / failures 13` |
| Log Newman backend | `docs/qa-evidencia/Backend-Postman/newman-backend-estricto.txt` | `requests 48 / assertions 43 / failures 13` |
| Informes formales | `docs/qa-evidencia/*/informe-errores-*.md`, `informe-integracion-postman.md`, `informe-backend-estricto.md` | Análisis por defecto con severidad/líneas |
| Guía de replicación | `docs/Guia-Replicacion-Pruebas-Postman.md` | Paso a paso Postman GUI y Newman |
| Resumen ejecutivo | `docs/Resumen-Ejecucion-Pruebas-QA.md` | Síntesis de toda la campaña |
| BD verificaciones | consultas PDO documentadas en los informes | `mesociclo semana 0`, `id_variable=0`, HEX `78 00 79`, `id_sesion=999999`, fila XSS |
| Estado final BD | 0 filas `qaatleta%`/`QATF`/`QAOT`/`QAPER`/`qapm`/`QABE`, 0 huérfanos, víctima restaurada | Verificado tras cada corrida |
| Plan Maestro (Word) | `docs/PLAN MAESTRO DE PRUEBAS 2026 (2).docx` | Sección 5 llenada con estos resultados (v1.1, 2026-11-12) |

---

## 9. ERRORES DEL PROPIO ARNES CORREGIDOS DURANTE LAS CAMPAÑAS (transparencia)

| Problema | Síntoma | Corrección aplicada |
|---|---|---|
| Cookie de sesión regenerada (login emite 2 Set-Cookie) | smoke fallaba: JSON endpoints devolvían HTML | capturar la ÚLTIMA cookie |
| Control usaba `hayErrores()` inexistente en TestFisico | Error de método | eliminar la llamada |
| `php -r` con interpolación de PowerShell | parse errors | scripts PHP en archivos |
| Ruta `../` mal calculada en la cadena BA3 | unlink apuntaba fuera del proyecto | ruta interna `docs/…` |
| `require('fs')` no existe en sandbox Newman | request "Error" | verificación de archivo vía PHP post-run |
| Texto "de 500" con 504 chars | BO2 fallaba por exceso real | `'X'.repeat(476)` + prefijo |
| Login con sesión activa corto-circuita (`loginControlador.php:7-10`) | pruebas negativas de sesión daban 200 | requests `?p=salir` antes de cada bloque |
| Apache/MySQL detenidos entre sesiones | `ECONNREFUSED :80/:3306` masivo | servicios reiniciados y corrida completa re-ejecutada |

---

## 10. REPRODUCCIÓN COMPLETA (comandos exactos)

```powershell
# Setup (usuarios QA, fixtures, víctima)
php docs\qa-postman\setup-qa-usuarios.php
php docs\qa-postman\setup-qa-backend.php

# Unitarias adversariales
vendor\bin\phpunit tests\Unit\AtletaCasosEsquinaQATest.php
vendor\bin\phpunit tests\Unit\TestFisicoCasosEsquinaQATest.php
vendor\bin\phpunit tests\Unit\ObservacionTecnicaCasosEsquinaQATest.php
vendor\bin\phpunit tests\Unit\PeriodizacionCasosEsquinaQATest.php

# Humo
vendor\bin\phpunit tests\Feature\SmokeModulosQATest.php

# Integración (Postman/Newman)
npx newman run docs\qa-postman\SIS-Biomec-QA-Modulos.postman_collection.json -e docs\qa-postman\SIS-Biomec-QA.postman_environment.json --timeout-request 20000

# Backend estricto (Postman/Newman)
npx newman run docs\qa-postman\SIS-Biomec-QA-Backend-Estricto.postman_collection.json -e docs\qa-postman\SIS-Biomec-QA-Backend.postman_environment.json --timeout-request 20000

# Limpieza (deja la BD sin residuos y restaura la víctima)
php docs\qa-postman\limpieza-qa.php
php docs\qa-postman\limpieza-qa-backend.php
```

**Interpretación esperada al re-ejecutar:** los fallos deben coincidir con las tablas de §4, §6.2
y §6.3 (mismos mensajes). Si un fallo desaparece → el defecto fue corregido; si aparecen fallos
nuevos → regresión. Fallos masivos de conexión → Apache/MySQL caídos.

---

## 11. LO QUE NO ESTÁ CUBIERTO (límites de la campaña)

Módulos 3-7 restantes del sistema (Antropometría, Sesiones/Asistencia, Marcas/Telemetría,
Carga/Bienestar, Lesiones) · envío SMTP real (PHPMailer) · pruebas de carga masiva/estrés (solo
tiempos individuales < 5 s y concurrencia de 2) · navegación de vistas JS (solo contratos HTTP de
backend y humo de páginas) · captcha (desactivado temporalmente por el equipo: `if (false && …)`).

---

## 12. FUENTES PRIMARIAS DE ESTE DOCUMENTO

1. Logs de ejecución citados en §8 (archivos del repositorio).
2. Verificaciones directas de BD (scripts PDO, resultados JSON embebidos en §6.3 y §4).
3. Informes formales por módulo y por campaña (`docs/qa-evidencia/**`).
4. Historial de ejecución de la campaña (2026-11-09 a 2026-11-13), incluyendo las re-ejecuciones
   completas tras corregir el arnés (§9).
