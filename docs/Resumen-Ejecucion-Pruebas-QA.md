# RESUMEN EJECUTIVO — CAMPAÑA DE PRUEBAS QA
## SIS-Biomec · Módulos: Atleta, TestFisico, ObservacionTecnica, Periodizacion

| Campo | Valor |
|---|---|
| **Fecha de ejecución** | 2026-11-09 a 2026-11-12 |
| **Ejecutor** | Ingeniero de QA (Piscinas Bolivarianas) |
| **Enfoque** | Adversarial: asumir que el código falla y demostrarlo con evidencia reproducible |
| **Niveles ejecutados** | Unitarias (PHPUnit) · Humo (HTTP real) · Integración (Postman/Newman) |
| **Mocks utilizados** | Ninguno — toda la cadena HTTP → sesión → controlador → modelo → MariaDB → RBAC fue real |

---

## 1. Cómo se hicieron las pruebas (metodología y herramientas)

### 1.1 Metodología general

1. **Análisis estático función por función** de cada modelo (`src/modelo/*.php`), anotando casos
   esquina potenciales: valores nulos/indefinidos, tipos incorrectos (arrays donde se esperan
   strings), desbordamientos de enteros, coerciones silenciosas de PHP (`(float)'abc' = 0`,
   `(int)'99999999999999999999' = PHP_INT_MAX`), claves de arrays inexistentes, `rowCount()` de
   MySQL (cuenta filas *cambiadas*, no encontradas), `empty()` con valores falsy (`'0'`), y
   operaciones de sistema de archivos sin validación de ruta.
2. **Verificación del esquema real de la BD** (`SHOW CREATE TABLE`) antes de afirmar nada: varias
   hipótesis se descartaron al comprobar el esquema (p. ej. el `ON DELETE CASCADE` de
   `fases_periodizacion` desestimó un supuesto bug de huérfanos; la ausencia de FK en
   `registros_test`/`observaciones_tecnicas` confirmó la de registros huérfanos).
3. **Cada hipótesis se materializó en una prueba que aserta el CONTRATO CORRECTO**: si la prueba
   falla, el defecto quedó reproducido con su salida real. Nunca se escribió una prueba que
   simplemente "documentara el comportamiento actual" para que pase.
4. **Limpieza garantizada**: todo dato de prueba se marcó con prefijos (`qaatleta`, `QATF`, `QAOT`,
   `QAPER`, `qapm`) y se eliminó en `tearDown()` o con scripts de limpieza; tras cada corrida se
   verificó **0 residuos** en la BD.

### 1.2 Herramientas y artefactos

| Herramienta | Uso | Artefactos |
|---|---|---|
| PHPUnit 9.6.38 | Pruebas unitarias adversariales + humo | `tests/Unit/*CasosEsquinaQATest.php`, `tests/Feature/SmokeModulosQATest.php` |
| Postman + Newman (CLI) | Integración HTTP sin mocks | `docs/qa-postman/SIS-Biomec-QA-Modulos.postman_collection.json` (48 requests, 50 aserciones) |
| PHP CLI + PDO | Verificación de esquema, readback de BD, limpieza | scripts en `docs/qa-postman/` |
| GD | Fixture malicioso (PNG con código PHP) | `docs/qa-postman/fixtures/shell.png` |
| Apache + MariaDB XAMPP reales | Entorno bajo prueba | `sis_natacion`, `sis_seguridad` |
| Usuarios QA | Login real + RBAC negativo | `qa.pm.admin@qa.test` (Administrador) y `qa.pm.noperm@qa.test` (sin permisos) |

### 1.3 Criterios de aprobación / rechazo usados

- **Aprobado**: el código cumple el contrato correcto (rechaza lo inválido con mensaje claro, no
  lanza excepciones no controladas, no emite warnings, reporta honestamente éxito/fallo).
- **Defecto confirmado**: la prueba que aserta el contrato correcto **falla**, y la salida queda
  registrada en el log como evidencia. Cada defecto recibió severidad:
  - **Crítica**: explotable de seguridad (XSS almacenado, borrado arbitrario de archivos) o caída
    del servicio (HTTP 500 por entrada maliformada del cliente).
  - **Alta**: persistencia de datos inválidos o crash no capturado (HTTP 500 interno, TypeError).
  - **Media**: falsos éxitos, fallos silenciosos sin diagnóstico, validaciones ausentes.
  - **Baja**: desviaciones de contrato REST (200/null en vez de 404) e inconsistencias de reglas.
- **Casos descartados con evidencia**: si el análisis predecía un fallo y el sistema lo resistía,
  se descartaba explícitamente y se dejaba la razón por escrito (p. ej. correos largos: ya
  bloqueados por `filter_var` en PHP 8.0).
- **Prueba de control incluida en cada suite** (camino feliz válido): si el control pasa, los
  fallos restantes son defectos del código y no del entorno.

---

## 2. Resultados globales

| Nivel | Volumen | Resultado |
|---|---|---|
| **Unitarias adversariales** | 39 pruebas / 51 aserciones | **34 defectos confirmados** · 5 controles OK |
| **Humo (HTTP real)** | 8 pruebas / 83 aserciones | **8/8 aprobadas** |
| **Integración Postman** | 48 requests / 50 aserciones | **12 defectos confirmados** (INT-01..INT-12) · 37 verificaciones OK |

**Total: 95 casos · 46 defectos distintos confirmados** (2 críticos de seguridad + 1 HTTP 500).

---

## 3. Módulo Atleta — cómo reaccionó el sistema

### 3.1 Pruebas realizadas

| Prueba | Tipo | Entrada / técnica |
|---|---|---|
| QA-01 | Unitaria | `guardar()` sin `setDatos()` previo (estado interno vacío) |
| QA-02 | Unitaria | `guardar()` con teléfono de 15 dígitos (validación lo rechaza, la BD `varchar(20)` lo acepta) |
| QA-03 | Unitaria | `setCampo('telefono','<b>HACK</b>123')` + `guardar()` (inyección por vía alterna) y readback a BD |
| QA-04 | Unitaria | `setDatos(['cedula' => [array]])` — input malicioso tipo array |
| QA-05 | Unitaria | `id_categoria='abc'` (no numérico) |
| QA-06 | Unitaria | `id_atleta='99999999999999999999'` (desborda int de 64 bits) |
| QA-07 | Unitaria | `eliminar(999999999)` (id inexistente) |
| QA-08/09 | Unitaria | `procesarFoto([])` y sin clave `size` (upload malformado) |
| QA-10 | Unitaria | `fotoActual` apuntando a un archivo fuera de `assets/uploads/fotos/` |
| QA-11 | Unitaria | teléfono `'+++++++'` (solo símbolos, sin dígitos) |
| QA-12 | Unitaria | `fecha_nacimiento='1900-01-01'` (edad 126) |
| QA-14 | Unitaria | `fecha_registro_club` (1901) anterior al nacimiento (2010) |
| A1-A11 | Integración | CRUD HTTP completo + duplicados + SQLi + foto con código PHP + concurrencia (2 POST simultáneos con la misma cédula) |

### 3.2 Reacción del sistema

- **Bien (verificado)**: concurrencia sobre cédula UNIQUE — de 2 INSERT simultáneos exactamente 1
  triunfa (la BD + rollback lo garantizan); cédula duplicada rechazada con warning; payload SQL
  rechazado por validación; **upload de "PNG" con código PHP rechazado**; transacción de doble
  tabla (atletas + datos médicos) correcta en el camino feliz; cableado HTTP y categorías OK.
- **Mal (13 defectos, BUG-01..BUG-14)**: `guardar()` **ignora la validación** y persiste datos
  inválidos retornando `true` (BUG-02); **XSS almacenado** vía `setCampo()` (BUG-03); `TypeError`
  no capturado → HTTP 500 ante input tipo array (BUG-04); **borrado arbitrario de archivos** —
  `procesarFoto()` eliminó un archivo fuera del directorio de fotos vía `fotoActual` (BUG-10,
  path traversal); falso éxito en `eliminar()` de id inexistente (BUG-07); fallos silenciosos sin
  diagnóstico (BUG-05/06); warnings por claves inexistentes (BUG-08/09); validaciones ausentes
  (teléfono sin dígitos, nacimiento 1900, fechas cruzadas — BUG-11/12/14).

---

## 4. Módulo TestFisico — cómo reaccionó el sistema

### 4.1 Pruebas realizadas

| Prueba | Tipo | Entrada / técnica |
|---|---|---|
| QA-TF-01 | Unitaria | `estado` como array (`estado[]=Completo&estado[]=Parcial`) |
| QA-TF-02 | Unitaria | registro sin fecha (validación la declara opcional; columna NOT NULL) |
| QA-TF-03 | Unitaria | `valores[id]='no-es-un-numero'` (coerción `(float)`) y readback a BD |
| QA-TF-04 | Unitaria | `id_atleta=99999999` inexistente (sin FK en `registros_test`) |
| QA-TF-05 | Unitaria | actualización con valores idénticos (semántica de `rowCount()`) |
| QA-TF-06 | Unitaria | `valor_referencia_min=100 > max=10` |
| QA-TF-07 | Unitaria | `nombre_variable` como array (`trim(array)`) |
| QA-TF-08 | Unitaria | test personalizado sin `id_usuario_creador` |
| QA-TF-09 | Unitaria | nombre de tipo de test duplicado exacto |
| T1-T10 | Integración | CRUD HTTP, catálogos, readback y eliminación propia |

### 4.2 Reacción del sistema

- **Bien**: catálogos y listados JSON correctos; registro válido + readback verificado; sin tipo
  de test rechazado con warning; eliminación de registro propio correcta.
- **Mal (9 defectos)**: **HTTP 500 en producción ante `estado[]`** — la rama `registrar` del
  controlador no tiene `try/catch` y el `TypeError` escala (INT-05/BUG-TF-01, DoS trivial);
  **valor no numérico guardado como 0.00** silenciosamente vía API (BUG-TF-03/INT-04 — corrupción
  de mediciones); registro huérfano para atleta inexistente (BUG-TF-04); **actualizar sin cambios
  reporta "No se encontró el registro"** (`rowCount()=0` confundido con inexistencia, BUG-TF-05);
  min>max aceptado (TF-06); duplicados de catálogo aceptados (TF-09); warning por clave ausente
  (TF-08); la respuesta de registrar no devuelve el id creado (hallazgo de API).

---

## 5. Módulo ObservacionTecnica — cómo reaccionó el sistema

### 5.1 Pruebas realizadas

| Prueba | Tipo | Entrada / técnica |
|---|---|---|
| QA-OT-01 | Unitaria | `observacion_texto` como array |
| QA-OT-02 | Unitaria | texto `<b>HACK</b>` (saneamiento HTML) + readback |
| QA-OT-03 | Unitaria | registro sin `id_usuario` (columna NOT NULL no validada) |
| QA-OT-04 | Unitaria | actualización con valores idénticos |
| QA-OT-05 | Unitaria | `id_atleta=99999999` inexistente (sin FK) |
| QA-OT-06 | Unitaria | `calificacion='0'` (el `!empty('0')` se salta el `enEnum`) |
| O1-O8 | Integración | CRUD HTTP + calificación 0 + XSS con readback del listado |

### 5.2 Reacción del sistema

- **Bien**: catálogo de aspectos, registro válido, actualizar inexistente responde error,
  eliminar id=0 responde error, eliminación propia correcta.
- **Mal (6 defectos)**: **XSS ALMACENADO confirmado por API** — el texto con HTML se guarda crudo
  y `listarObservaciones` lo sirve sin sanear a todos los consumidores (BUG-OT-02/INT-09,
  crítico); **calificación 0 persistida** (fuera de escala 1-5, BUG-OT-06/INT-08); `TypeError` no
  capturado ante array (BUG-OT-01); observación huérfana para atleta inexistente (OT-05);
  actualización sin cambios reporta inexistencia (OT-04); fallo de `id_usuario` reportado como
  error genérico de BD (OT-03).

---

## 6. Módulo Periodizacion — cómo reaccionó el sistema

### 6.1 Pruebas realizadas

| Prueba | Tipo | Entrada / técnica |
|---|---|---|
| QA-PER-01 | Unitaria | `id_temporada` como array |
| QA-PER-02 | Unitaria | `fecha_fin='2999-12-31'` (sin tope superior ni fechaNoFutura) |
| QA-PER-03 | Unitaria | `registrarMacrociclo()` con datos incompletos (claves inexistentes) |
| QA-PER-04 | Unitaria | `eliminarMesociclo(999999999)` |
| QA-PER-05 | Unitaria | `generarPlanPeriodizacion` con `pct_realizacion=101` (55+28+101=184%) |
| QA-PER-06 | Unitaria | macrociclo de exactamente 21 días (inconsistencia de reglas 3 vs 4 semanas) |
| P1-P11 | Integración | CRUD + generación ATR + máquina de estados + detalle jerárquico + tiempos |

### 6.2 Reacción del sistema

- **Bien**: generación del plan ATR correcta en el camino feliz (jerarquía
  fases→mesociclos→microciclos consistente: un mesociclo por fase, microciclos completos);
  máquina de estados rechaza transiciones inválidas; catálogos y filtros correctos; tiempos de
  respuesta ~50 ms; el `ON DELETE CASCADE` evita huérfanos al regenerar planes.
- **Mal (6 defectos)**: `registrarMacrociclo()` **no invoca su propia validación** y emite
  warnings por claves inexistentes (BUG-PER-03); macrociclo de 973 años aceptado (BUG-PER-02/
  INT-10); config imposible (184%) aceptada generando plan incoherente — realización 100%,
  acumulación 7.7% (BUG-PER-05/INT-11); falso éxito en `eliminarMesociclo` inexistente
  (BUG-PER-04/INT-12); `TypeError` ante array (BUG-PER-01); reglas de duración mínima
  inconsistentes entre validar y generar (BUG-PER-06).

---

## 7. Transversales (sesión, RBAC, red, concurrencia)

| Verificación | Técnica | Reacción del sistema |
|---|---|---|
| Login válido / inválido | HTTP + BD real | Correcto: sesión regenerada al entrar; sin sesión ante fallo |
| Sin sesión → rutas privadas | GET sin cookie | Correcto: 302 al login en los 4 módulos |
| **RBAC negativo** | Usuario autenticado sin permisos | Correcto: **403** en página y en escritura; 0 filas creadas |
| Concurrencia de escritura | 2 `POST guardar` simultáneos, misma cédula | Correcto: exactamente 1 éxito (UNIQUE + rollback) |
| Timeouts | `--timeout-request 20000`, aserción < 5000 ms | Correcto: 48/48 sin timeouts (14–130 ms por request) |
| Entrada malformada (`array`) | `campo[]` repetido por HTTP | **Incorrecto en TestFisico: HTTP 500**; en Atleta: "Error interno" genérico |
| Códigos HTTP de error | ids inexistentes / acción desconocida | **Incorrecto**: 200/null o 200 "no soportada" en vez de 404/400 (INT-03/06/07) |

---

## 8. Consolidado de defectos por severidad

| Severidad | Defectos | Ejemplos representativos |
|---|---|---|
| **Crítica** | 3 | XSS almacenado servido por la API (BUG-OT-02/INT-09) · borrado arbitrario de archivos en `procesarFoto` (BUG-10) · HTTP 500 por entrada malformada (INT-05/BUG-TF-01) |
| **Alta** | 8 | `guardar()` persiste datos inválidos (BUG-02) · TypeError 500 ante arrays (BUG-04, BUG-PER-01) · mediciones 0.00 por coerción (BUG-TF-03/INT-04) · calificación 0 (BUG-OT-06/INT-08) · config 184% (BUG-PER-05/INT-11) · XSS vía setCampo (BUG-03) |
| **Media** | 27 | Falsos éxitos (BUG-07, BUG-PER-04, INT-02, INT-12) · fallos silenciosos (BUG-05/06, TF-02/08, OT-03) · warnings (BUG-01/08/09) · validaciones ausentes (BUG-11/12, TF-06/09, PER-02) · actualizaciones sin cambios reportadas como inexistentes (TF-05, OT-04) |
| **Baja** | 8 | 200/null en vez de 404 (INT-03/06) · acción desconocida 200 (INT-07) · fechas cruzadas (BUG-14) · inconsistencia de reglas (BUG-PER-06) |

**Causa raíz transversal identificada**: `guardar()/actualizar()` de los modelos nunca consultan
`hayErrores()` antes de escribir, y los controladores no homologan el manejo de errores
(TestFisico sin `try/catch`, respuestas 200 para fallos 4xx/5xx). Corregir esa sola decisión de
diseño elimina la mitad de los hallazgos.

---

## 9. Inventario de evidencia

| Evidencia | Ruta |
|---|---|
| Suite unitaria Atleta (14 pruebas) | `tests/Unit/AtletaCasosEsquinaQATest.php` + log en `docs/qa-evidencia/Atleta/` |
| Suite unitaria TestFisico (10) | `tests/Unit/TestFisicoCasosEsquinaQATest.php` + log en `docs/qa-evidencia/TestFisico/` |
| Suite unitaria ObservacionTecnica (7) | `tests/Unit/ObservacionTecnicaCasosEsquinaQATest.php` + log en `docs/qa-evidencia/ObservacionTecnica/` |
| Suite unitaria Periodizacion (8) | `tests/Unit/PeriodizacionCasosEsquinaQATest.php` + log en `docs/qa-evidencia/Periodizacion/` |
| Suite de humo (8) | `tests/Feature/SmokeModulosQATest.php` |
| Colección Postman (48 requests) | `docs/qa-postman/SIS-Biomec-QA-Modulos.postman_collection.json` + entorno + setup/limpieza |
| Log Newman | `docs/qa-evidencia/Integracion-Postman/newman-ejecucion.txt` |
| Informes formales por módulo | `docs/qa-evidencia/*/informe-errores-*.md` |
| Informe de integración | `docs/qa-evidencia/Integracion-Postman/informe-integracion-postman.md` |

**Reproducción completa de la campaña:**
```
php docs/qa-postman/setup-qa-usuarios.php
vendor\bin\phpunit tests\Unit\AtletaCasosEsquinaQATest.php tests\Unit\TestFisicoCasosEsquinaQATest.php tests\Unit\ObservacionTecnicaCasosEsquinaQATest.php tests\Unit\PeriodizacionCasosEsquinaQATest.php
vendor\bin\phpunit tests\Feature\SmokeModulosQATest.php
npx newman run docs\qa-postman\SIS-Biomec-QA-Modulos.postman_collection.json -e docs\qa-postman\SIS-Biomec-QA.postman_environment.json --timeout-request 20000
php docs/qa-postman\limpieza-qa.php
```
