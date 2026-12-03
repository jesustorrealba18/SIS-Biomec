# MANUAL DE EJECUCIÓN — PIPELINES DE PRUEBAS SIS-Biomec
**Versión:** 2026-12-01 · **Audiencia:** ejecutor humano · **Tiempo total:** ~10 min

Este manual describe, paso a paso, cómo ejecutar todas las suites de pruebas del proyecto
en una máquina local ya instalada. Si el entorno NO está instalado todavía, empieza por
`docs/qa-pipeline/INSTALACION-ENTORNO-LOCAL.md` y vuelve aquí.

---

## 0. Qué vas a ejecutar (mapa general)

| Suite | Comando | BD que usa | Resultado esperado |
|---|---|---|---|
| **Unit** (306) | `vendor\bin\phpunit --testsuite Unit` | test (`sis_*_test`) | 273 OK + **33 fallos documentados** (normales, ver §5) |
| **Integration** (113) | `vendor\bin\phpunit --testsuite Integration` | test | **113/113 OK** |
| **Smoke** (47) | `vendor\bin\phpunit --testsuite Smoke` | test + HTTP (Apache) | **47/47 OK** |
| **Backend** (17) | `vendor\bin\phpunit --testsuite Backend` | test | **17/17 OK** |
| **Módulos-Real** (41) | `vendor\bin\phpunit -c phpunit-modulos-real.xml` | **desarrollo** (`sis_natacion`) | **40 OK + 1 skip** |
| **Selenium** (52) | `vendor\bin\phpunit --testsuite Selenium` | dev + Chrome | ⚠️ requiere chromedriver (ver §4) |

**Regla de oro:** aplica la **semilla** (`seed-bd-pruebas.sql`) antes de Unit e Integration.
Las suites `sesiones`, `grupo`, `asignacion` y `entrenador` hacen TRUNCATE de tablas
compartidas (sesiones, atletas, categorías, entrenador) y dejan la BD de prueba pelada
para la siguiente corrida.

---

## 1. Pre-condiciones (verificación rápida, 1 min)

Ejecuta y verifica:

```powershell
# 1a. MySQL activo
php -r "try { new PDO('mysql:host=localhost;dbname=sis_natacion_test','root',''); echo 'MYSQL OK'; } catch (Throwable $e) { echo 'MYSQL CAIDO: '.$e->getMessage(); }"
# Esperado: MYSQL OK

# 1b. Apache activo (solo necesario para Smoke y Selenium)
curl.exe -s -o NUL -w "%{http_code}" http://localhost/SIS-Biomec/index.php?p=login
# Esperado: 200 (o 302)
```

Si algo falla:
```powershell
Start-Process -FilePath "C:\xampp\mysql_start.bat" -WindowStyle Hidden
Start-Process -FilePath "C:\xampp\apache_start.bat" -WindowStyle Hidden
Start-Sleep -Seconds 8
```

---

## 2. Semilla de pruebas (obligatoria antes de Unit/Integration, 10 s)

```powershell
& "C:\xampp\mysql\bin\mysql.exe" -u root sis_natacion_test < docs\qa-pipeline\seed-bd-pruebas.sql
```

Qué siembra: entrenadores QA (1, 2, 5, 7 con `id_usuario`), atletas 5/9/13 activos con
token, grupo QA, sesiones 8/9 (dueño: entrenador 2, grupo QA, fecha 2026-11-09),
asistencia 'Presente' (regla anti-fraude de Marcas) y PB del atleta 13.
Es **idempotente**: puedes ejecutarla las veces que quieras.

**Verificación opcional:**
```powershell
php -r "`$p = new PDO('mysql:host=localhost;dbname=sis_natacion_test','root',''); echo 'a13='.$p->query('SELECT COUNT(*) FROM atletas WHERE id_atleta=13')->fetchColumn().' s8='.$p->query('SELECT COUNT(*) FROM sesiones WHERE id_sesion=8')->fetchColumn().' pb='.$p->query('SELECT COUNT(*) FROM marcas WHERE id_marca=900001')->fetchColumn();"
# Esperado: a13=1 s8=1 pb=1
```

---

## 3. Ejecución de las suites (en este orden)

### 3.1 Unit
```powershell
vendor\bin\phpunit --testsuite Unit
```
Esperado: `Tests: 306, Assertions: ~494, Failures: 33`.
👉 Los 33 fallos son los **defectos documentados** de la campaña 1b revertida
(BUG-01..BUG-34; sus suites adversariales esperan el código corregido). **No son
regresiones.** Si hay MÁS de 33, o fallos fuera de los 4 archivos `*CasosEsquinaQATest`,
ahí sí hay un problema real.

### 3.2 Integration
```powershell
vendor\bin\phpunit --testsuite Integration
```
Esperado: `OK (113 tests, ~451 assertions)`.
Cubre: suites raíz (Atleta, Autorización, Evento, Login, Notificaciones, Observaciones,
TestFísico, Usuario) + Asistencia + Marcas + Representantes + sesiones + drills +
entrenador + horario + asignación + grupo.

### 3.3 Smoke (requiere Apache)
```powershell
vendor\bin\phpunit --testsuite Smoke
```
Esperado: `OK (47 tests, ~100 assertions)`.

### 3.4 Backend
```powershell
vendor\bin\phpunit --testsuite Backend
```
Esperado: `OK (17 tests, 17 assertions)`.

### 3.5 Módulos-Real (Antropometría, CargaBienestar, Lesiones + sus Smoke)
```powershell
vendor\bin\phpunit -c phpunit-modulos-real.xml
```
Esperado: `Tests: 41 ... OK, but incomplete ... Skipped: 1` → **40 OK + 1 skip**.
El skip (CP-INT-05.12) es legítimo: exige un atleta Activo con `id_usuario` vinculado.
⚠️ Este config opera sobre la BD de **desarrollo** (`sis_natacion`): también aplica el
seed en ella si vas a correrla repetidamente:
```powershell
& "C:\xampp\mysql\bin\mysql.exe" -u root sis_natacion < docs\qa-pipeline\seed-bd-pruebas.sql
```

### 3.6 Selenium (opcional)
```powershell
vendor\bin\phpunit --testsuite Selenium
```
Requiere Chrome instalado y chromedriver accesible. Estado: las 52 pruebas se descubren
correctamente; la ejecución completa no ha sido certificada en esta máquina.

---

## 4. Relanzar todo de una vez (script de una línea)

```powershell
& "C:\xampp\mysql\bin\mysql.exe" -u root sis_natacion_test < docs\qa-pipeline\seed-bd-pruebas.sql
vendor\bin\phpunit --testsuite Unit; vendor\bin\phpunit --testsuite Integration
vendor\bin\phpunit --testsuite Smoke;  vendor\bin\phpunit --testsuite Backend
vendor\bin\phpunit -c phpunit-modulos-real.xml
```

---

## 5. Interpretación de resultados

| Síntoma | Causa | Acción |
|---|---|---|
| `MYSQL CAIDO` / error `pdoSeguridad` | MySQL apagado | Arranca MySQL (§1) |
| `APACHE 000` | Apache apagado | Arranca Apache (§1); solo afecta Smoke/Selenium |
| Integration: FK en `asistencia`/`marcas` o "No hay PB de referencia" | Semilla destruida por una corrida anterior | Re-aplica la semilla (§2) y relanza |
| Unit: más de 33 fallos | Cambios en `src/` no esperados | Revisa `git diff src/` |
| `Test file "...GrupoValidarTest.php" not found` | Estás usando una config vieja del merge | Usa el `phpunit.xml` actual del repo |
| Smoke fallos masivos | Apache apagado o usuarios QA sin crear | Arranca Apache; ejecuta `php docs\qa-postman\setup-qa-usuarios.php` |
| `ObtenerAtletasPorSesion() too few arguments` | Estás en código viejo (pre-pull) | Alinea con `git pull` |

---

## 6. Artefactos de referencia

| Artefacto | Ruta |
|---|---|
| Semilla de pruebas | `docs/qa-pipeline/seed-bd-pruebas.sql` |
| Migración 009 (tablas/columnas módulos) | `migrations/009_alineacion_modulos_equipo.sql` |
| Migración 010 (fecha_alta_real, motivo_edicion, bitacora, trigger) | `migrations/010_alineacion_modulos_equipo.sql` |
| Config familia BD de prueba | `phpunit.xml` |
| Config familia BD de desarrollo | `phpunit-modulos-real.xml` |
| Informe de la última campaña | `docs/qa-pipeline/resultados/informe-modulos-equipo.md` |
| Evidencias | `docs/qa-evidencia/Remediacion-Modulos-Equipo/` |
| Backup campaña 1b (33 defectos unitarios) | `docs/qa-pipeline/backup-remediacion-56-defectos/` |
