# GUÍA Y RESUMEN — PRUEBAS EN POSTMAN: QUÉ SE INTENTÓ, QUÉ SALIÓ, CÓMO REPLICARLAS
## SIS-Biomec · Módulos Atleta, TestFisico, ObservacionTecnica, Periodizacion

| Campo | Valor |
|---|---|
| **Campañas Postman ejecutadas** | 2: *Integración* (48 requests) y *Backend Estricto* (48 requests) |
| **Total** | 96 requests · 93 aserciones · 25 fallos = **22 defectos confirmados por HTTP** |
| **Fecha** | 2026-11-12 / 2026-11-13 |
| **Archivos clave** | `docs/qa-postman/` (colecciones + entorno + scripts) · `docs/qa-evidencia/` (logs + informes) |

---

## 1. Qué se intentó (objetivo de cada campaña)

### Campaña 1 — Integración (`SIS-Biomec-QA-Modulos.postman_collection.json`)
Verificar **sin ningún mock** la cadena completa real: HTTP → sesión PHP → controlador → modelo →
MariaDB → RBAC → bitácora/notificaciones. Incluyó: CRUD de los 4 módulos, duplicados, concurrencia
(2 INSERT simultáneos con la misma cédula), inyección SQL, upload de PNG con código PHP, XSS,
configuración imposible del generador ATR y RBAC negativo.

### Campaña 2 — Backend Estricto (`SIS-Biomec-QA-Backend-Estricto.postman_collection.json`)
Atacar los **contratos del backend**: RBAC granular por acción (usuario con SOLO `atletas.ver`),
valores límite (boundaries), encadenamiento de vulnerabilidades (ruta inyectada en `foto` + edición
→ borrado de archivo), claves no numéricas, desbordamiento decimal, métodos HTTP no soportados,
sesión concurrente, byte nulo y fuerza bruta.

---

## 2. Cómo se hizo en Postman (técnicas usadas)

| Técnica | Para qué se usó | Dónde verlo |
|---|---|---|
| **Colección v2.1 + Entorno** | Variables (`base_url`, credenciales QA, `ts`, ids dinámicos) compartidas por todos los requests | Archivos `.postman_collection.json` + `.postman_environment.json` |
| **Cookie jar automático** | Postman/Newman guarda el `PHPSESSID` que emite el login y lo reenvía en cada request (sesión real, sin simular nada) | Request `S1 Login admin QA` de cada colección |
| **Pre-request scripts** | Generar datos únicos por corrida: `ts = Date.now()`, cédulas/correos con sufijo, textos de 500/501 chars (`'X'.repeat(476)`), fechas relativas | Pestaña *Pre-request Script* (p. ej. `BA0`, `BT3`) |
| **Tests (aserciones de contrato)** | Cada `pm.test` expresa lo que el sistema **DEBERÍA** hacer. Si falla = defecto real documentado. Nunca se aserta el comportamiento actual para "que pase" | Pestaña *Tests* de cada request |
| **`pm.sendRequest` paralelo** | Concurrencia real: disparar 2 POST idénticos al mismo tiempo (misma cédula) y contar éxitos; también 6 logins fallidos en serie + el 7.º correcto; 2 GET paralelos con la misma cookie | Requests `A5`, `BS1`, `BF1-6` |
| **`pm.cookies.get('PHPSESSID')`** | Recuperar la cookie del jar e inyectarla manualmente en los `sendRequest` (que no usan el jar) | `A5`, `BP2b`, `BS1` |
| **Cuerpos `urlencoded` con claves tipo array** | `cedula[]=x&cedula[]=y` y `valores[abc]=5` para enviar arrays PHP por HTTP | `A7`, `T5`, `BT1` |
| **`formdata` con archivo** | Subir el PNG real (`valid.png`) y el falso PNG con código PHP (`shell.png`) | `A11`, `BA3c` |
| **Cuerpo `raw` JSON con Content-Type** | Probar que el backend rechace JSON donde espera formulario | `BA4`, `BT4` |
| **Cadena de requests con variables** | Paso 1 guarda → Paso 2 lista y captura `id_atleta` en una variable → Paso 3 edita usando ese id | `BA3a → BA3b → BA3c` |
| **Verificación externa post-run** | Lo que el sandbox de Postman no puede ver (borrado de un archivo en disco, contenido exacto de la BD) se verificó con scripts PHP después de la corrida | `qa_verif_backend.php`, `limpieza-qa-backend.php` |

---

## 3. Qué esperaba vs qué obtuve — campaña de INTEGRACIÓN (48 requests, 50 aserciones, 13 fallos)

| Req | Qué se envió | Esperaba | Obtuvo | Veredicto |
|---|---|---|---|---|
| S1/S2 | Login válido / password mala | Sesión / error sin sesión | Exactamente eso | ✔ BIEN |
| A1/A2 | `listar`, `categorias` | 200 JSON con datos | 200 JSON con datos | ✔ BIEN |
| A3 | `guardar` válido | `success` | `success` | ✔ BIEN |
| A4 | cédula duplicada | `warning` con `errores.cedula` | Eso mismo | ✔ BIEN |
| A5 | 2 POST simultáneos misma cédula | exactamente 1 éxito | 1 éxito (UNIQUE + rollback) | ✔ BIEN |
| A6 | `sexo=X` | `warning.sexo` | `warning.sexo` | ✔ BIEN |
| A7 | `cedula[]=…` (array) | `warning` de validación | `{"status":"error","message":"Error interno del servidor."}` | ✘ **INT-01** |
| A8 | `eliminar` id 999999999 | error | `success` (falso éxito) | ✘ **INT-02** |
| A9 | `obtener` id inexistente | 404 | `200` con cuerpo `null` | ✘ **INT-03** |
| A10 | cédula `' OR '1'='1'; --` | warning (sin error interno) | warning de cédula | ✔ BIEN |
| A11 | PNG con código PHP | rechazo `errores.foto` | rechazado; payload ni ejecutado ni reflejado | ✔ BIEN |
| T1/T2/T3/T6/T9/T10 | CRUD TestFisico + sin tipo | success/warning según caso | Eso mismo | ✔ BIEN |
| T4 | `valores[1]=no-es-un-numero` | rechazo | `success` — guardó **0.00** | ✘ **INT-04** |
| T5 | `estado[]=Completo&estado[]=Parcial` | sin 5xx | **HTTP 500** (HTML de error) | ✘ **INT-05** |
| T7 | detalle id inexistente | 404 | `200 null` | ✘ **INT-06** |
| T8 | `accion=accion_fantasma` | 4xx | `200` "no soportada" | ✘ **INT-07** |
| O1/O2/O6/O7/O8 | CRUD observaciones | success/error según caso | Eso mismo | ✔ BIEN |
| O3 | `calificacion=0` | warning | `success` (0 persistido) | ✘ **INT-08** |
| O4/O5 | texto `<b>HACK</b>` + readback | rechazo / texto sanearado | `success` y el listado **sirve el HTML crudo** | ✘ **INT-09** (crítico) |
| P1–P6 | macro + plan ATR + detalle | success + jerarquía consistente | success; 1 mesociclo/fase; micros completos | ✔ BIEN |
| P7 | `fecha_fin=2999-12-31` | warning | `success` (973 años persistidos) | ✘ **INT-10** |
| P8 | `pct_realizacion=101` (184%) | error | `success` con plan incoherente | ✘ **INT-11** |
| P9 | transición de estado inválida | error | error | ✔ BIEN |
| P10 | `eliminarMesociclo` 999999999 | error | `success` (falso éxito) | ✘ **INT-12** |
| P11 | listado + `responseTime` | < 5000 ms | ~50 ms | ✔ BIEN |
| R1–R3 | login sin permisos + GET/POST | 403 en página y escritura | 403 y 403, 0 filas creadas | ✔ BIEN |

---

## 4. Qué esperaba vs qué obtuve — campaña BACKEND ESTRICTO (48 requests, 43 aserciones, 13 fallos)

| Req | Qué se envió | Esperaba | Obtuvo | Veredicto |
|---|---|---|---|---|
| RBL1–RB6 | Usuario con SOLO `atletas.ver`: listar / obtener / guardar / eliminar / testFisico | 200 / detalle limitado / 403 / 403 / 403 | 200 / **detalle COMPLETO** / 403 / 403 / 403 | ✘ **BCK-02** (fuga) · ✔ RBAC por acción |
| BA1/BA2 | cédula 6 y 9 dígitos, nombres 101, teléfono 12, dirección 201 | warnings exactos | warnings exactos en los 4 campos | ✔ BIEN |
| BA3a | `guardar` con `foto="docs/…/victima-borrar.txt"` (texto) | rechazo de ruta | `success` — ruta almacenada en BD | ✘ **BCK-01a** |
| BA3b | `listar` → capturar id | encontrar la fila | encontrada | ✔ |
| BA3c | `editar` subiendo PNG real | edición OK y **víctima NO borrada** | edición OK y **la víctima quedó BORRADA del disco** (verificado post-run) | ✘ **BCK-01b CRÍTICO** |
| BA4/BT4 | body JSON a endpoints form | 400/415 | `200` "acción no reconocida" | ✘ **BCK-07** |
| BA5 | `PUT` al endpoint | 405 | `200` (renderiza la vista) | ✘ **BCK-08** |
| BA6 | `HEAD` + cabeceras de seguridad | 200 sin cuerpo + `X-Frame-Options/nosniff` | exactamente eso | ✔ BIEN |
| BT1 | `valores[abc]=5` | warning | `success`; BD: `id_variable=0`, unidad vacía | ✘ **BCK-03** |
| BT2 | `valores[1]=99999999999` | warning del campo `valores` | warning genérico `bd` sin campo | ✘ **BCK-04** |
| BT3/BO1/BO3 | textos 501 / calificación `3.7` | warnings | warnings exactos | ✔ BIEN |
| BO2 | texto de **exactamente** 500 | success | success | ✔ BIEN |
| BO4 | `id_sesion=999999` | warning | `success`; BD: observación huérfana | ✘ **BCK-11** |
| BO5 | byte nulo `%00` en texto | saneamiento/rechazo | `success`; BD: HEX `…78 00 79` persistido | ✘ **BCK-12** |
| BP1 | `editar` macrociclo 999999999 | error | `success` | ✘ **BCK-05** |
| BP2c | `guardarMesociclo` semanas `abc`/`xyz` | warning | `success`; BD: `semana_inicio=0, semana_fin=0` | ✘ **BCK-06** |
| BP3/BP4 | macrociclo 20 días / estado `X` | warnings/error | exactamente eso | ✔ BIEN |
| BS1 | 2 GET paralelos misma cookie | ambos < 5 s | ambos < 5 s | ✔ BIEN |
| BS2 | logout + re-login | nueva cookie emitida | emitida (HttpOnly verificado en smoke) | ✔ BIEN |
| BF | 6 logins malos + 1 correcto | **cuenta bloqueada** (Plan Maestro: 5 intentos → 15 min) | **BLOQUEADA** | ✔ BIEN (protección activa) |

---

## 5. Errores del propio arnés que corregí durante las corridas (transparencia)

| Problema | Síntoma | Corrección |
|---|---|---|
| Ruta `../` mal calculada en la cadena BA3 | El `unlink` apuntaba fuera del proyecto → víctima no se borraba | Usar ruta relativa interna `docs/…` (y la primera corrida se descartó) |
| `require('fs')` en un test | El sandbox de Newman lo bloquea → request en "Error" | Verificación del archivo movida a script PHP post-ejecución |
| Texto "de 500" con 504 chars | BO2 fallaba por exceso real | `'X'.repeat(476)` + prefijo = 500 exactos |
| Login sin logout previo | `?p=login` con sesión activa redirige sin revalidar (comportamiento del sistema) → S2/R2/R3 daban 200 | Requests `?p=salir` antes de cada bloque negativo |
| Conteo de fallos de Apache/MySQL detenidos | `ECONNREFUSED :80` / `:3306` masivo | Se reiniciaron los servicios y se re-ejecutó TODO (la corrida parcial se descartó) |

**Lección para replicar:** si ves fallos masivos idénticos, verifica Apache/MySQL antes de culpar al backend.

---

## 6. CÓMO REPLICAR LAS PRUEBAS TÚ MISMO

### 6.1 Requisitos previos (5 minutos)

1. XAMPP con **Apache** y **MySQL** corriendo (verifica `http://localhost/SIS-Biomec/index.php?p=login`).
2. Postman instalado (o Node.js para Newman).
3. El proyecto en `C:\xampp\htdocs\SIS-Biomec` con `.env` configurado.

### 6.2 Preparar los datos de prueba (una sola vez)

```powershell
php docs\qa-postman\setup-qa-usuarios.php     # usuarios admin y sin permisos + shell.png
php docs\qa-postman\setup-qa-backend.php      # usuario solo-lectura + valid.png + victima
```
Esto crea 3 usuarios (password `ClaveQA123*`): `qa.pm.admin@qa.test` (Administrador),
`qa.pm.noperm@qa.test` (sin permisos) y `qa.pm.lectura@qa.test` (solo `atletas.ver`).

### 6.3 Opción A — desde la interfaz de Postman (paso a paso)

1. **Importar**: botón *Import* → arrastra `docs/qa-postman/SIS-Biomec-QA-Backend-Estricto.postman_collection.json`
   (o el de `…QA-Modulos…` para la de integración) y también el entorno
   `SIS-Biomec-QA-Backend.postman_environment.json`.
2. **Seleccionar el entorno** en el selector de arriba a la derecha (importante: sin él los
   `{{base_url}}` no resuelven).
3. **Ejecutar con Collection Runner**: botón *…* de la colección → *Run collection* → deja
   activado *Save responses* → **Run**. El orden de las carpetas importa (login → pruebas → logout):
   no uses "random".
4. **Leer resultados**: cada request muestra sus `pm.test` en verde (✔ contrato cumplido) o rojo
   (✘ defecto). **Un fallo NO es un error tuyo: es un defecto documentado del sistema.**
5. **Caso especial BA3 (cadena del borrado)**: tras el run, verifica en el explorador de archivos
   que `docs\qa-evidencia\Backend-Postman\victima-borrar.txt` fue **eliminado** — eso confirma BCK-01.
6. **Casos con `pm.sendRequest`** (A5/BS1/BF): funcionan igual en el Runner; sus aserciones aparecen
   dentro del request que las dispara.
7. Al terminar: `php docs\qa-postman\limpieza-qa-backend.php` (y `limpieza-qa.php` si corríste la de
   integración) para dejar la BD sin residuos y restaurar la víctima.

### 6.4 Opción B — desde terminal con Newman (igual a como se generó la evidencia)

```powershell
# Integración
npx newman run docs\qa-postman\SIS-Biomec-QA-Modulos.postman_collection.json `
  -e docs\qa-postman\SIS-Biomec-QA.postman_environment.json --timeout-request 20000

# Backend estricto (con log a evidencia)
npx newman run docs\qa-postman\SIS-Biomec-QA-Backend-Estricto.postman_collection.json `
  -e docs\qa-postman\SIS-Biomec-QA-Backend.postman_environment.json --timeout-request 20000 `
  --reporters cli *> docs\qa-evidencia\Backend-Postman\mi-ejecucion.txt
```
Al final verás la tabla resumen (`requests / assertions / failures`). Compara tus fallos con la
columna "Obtuvo" de las tablas de las secciones 3 y 4: deben coincidir; si no coincide, algo cambió
en el código (regresión o corrección — vuelve a correr tras cada fix).

### 6.5 Interpretación rápida de resultados

- **Todo verde** → el defecto correspondiente fue corregido (p. ej., tras arreglar el `unlink`,
  BA3a debe dar `warning`).
- **Fallo con mensaje `BCK-XX` / `INT-XX`** → el defecto sigue vivo; el mensaje incluye la respuesta
  real del servidor como evidencia.
- **Fallos masivos de conexión** → Apache/MySQL caídos (sección 5).
- **403 inesperado** → el usuario del entorno perdió permisos; re-ejecuta los setups.

### 6.6 Qué NO hacen estas colecciones (para no confundirse)

No prueban módulos 3–7 del sistema (Antropometría, Sesiones, Marcas, Carga, Lesiones), no envían
correo real (SMTP fuera de alcance) ni miden carga masiva de usuarios (rendimiento = solo tiempos
individuales < 5 s).

---

## 7. Inventario de archivos para replicar

| Archivo | Qué es |
|---|---|
| `docs/qa-postman/SIS-Biomec-QA-Modulos.postman_collection.json` | Colección integración (48 req) |
| `docs/qa-postman/SIS-Biomec-QA-Backend-Estricto.postman_collection.json` | Colección backend estricto (48 req) |
| `docs/qa-postman/SIS-Biomec-QA.postman_environment.json` / `…QA-Backend…` | Entornos (URL + credenciales) |
| `docs/qa-postman/setup-qa-usuarios.php` / `setup-qa-backend.php` | Creación de usuarios/fixtures |
| `docs/qa-postman/limpieza-qa.php` / `limpieza-qa-backend.php` | Limpieza de datos y víctima |
| `docs/qa-postman/fixtures/valid.png` / `shell.png` | PNG real / "PNG" con código PHP |
| `docs/qa-evidencia/Integracion-Postman/newman-ejecucion.txt` | Log de la corrida de integración |
| `docs/qa-evidencia/Backend-Postman/newman-backend-estricto.txt` | Log de la corrida backend |
| `docs/qa-evidencia/Integracion-Postman/informe-integracion-postman.md` | Informe INT-01..INT-12 |
| `docs/qa-evidencia/Backend-Postman/informe-backend-estricto.md` | Informe BCK-01..BCK-12 |
