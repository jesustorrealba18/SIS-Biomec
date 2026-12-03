# GUÍA DE INSTALACIÓN DEL ENTORNO LOCAL — SIS-Biomec
**Versión:** 2026-12-01 · **Audiencia:** agente de IA (u operador técnico) configurando una
laptop NUEVA desde cero · **Objetivo:** dejar el proyecto ejecutando TODAS las suites de
pruebas localmente, con las mismas condiciones verificadas del equipo original.

> Instrucciones para el agente de IA: ejecuta cada fase EN ORDEN, valida el "PUNTO DE
> CONTROL" al final de cada una antes de continuar, y consulta la sección "TRAMPAS
> CONOCIDAS" (§8) antes de improvisar soluciones. No "mejores" nada sin mandate: los 33
> fallos unitarios esperados en §7 son documentados y NO deben corregirse sin instrucción
> explícita del usuario.

---

## 1. Requisitos de software (versiones EXACTAS)

| Software | Versión requerida | Por qué |
|---|---|---|
| XAMPP (Apache + MySQL/MariaDB + PHP) | **PHP 8.0.x** (el original es 8.0.30) | `composer.json` fija `"config.platform.php": "8.0.30"`. NO instales PHP 8.2+ sin ajustar: PHPUnit 11 requiere ≥8.2 y rompería el vendor/APache |
| Composer | 2.x | Instalación de dependencias |
| Git | cualquiera reciente | Clonar el repo |
| Node.js + npm | 22.x (funciona cualquier 18+) | Newman se invoca vía `npx` |
| Python | 3.13 (funciona 3.10+) + `pip install selenium` | Selenium UI (`docs/qa-selenium/selenium_ui_tests.py`) |
| Google Chrome | última estable | Selenium (php-webdriver 1.16) |
| Java JDK | 17 | Solo para ZAP / JMeter (opcionales) |

Instala XAMPP en `C:\xampp` (ruta por defecto). Verifica:
```powershell
php -v        # PHP 8.0.x
composer --version
node --version
python --version
```

---

## 2. Obtener el código

```powershell
git clone <URL_DEL_REPO> C:\xampp\htdocs\SIS-Biomec
cd C:\xampp\htdocs\SIS-Biomec
```
El proyecto DEBE vivir en `C:\xampp\htdocs\SIS-Biomec` (Apache lo sirve como
`http://localhost/SIS-Biomec/`). La constante `RAIZ` y los uploads lo asumen.

---

## 3. Dependencias PHP

```powershell
composer install --no-interaction
```
El `composer.json` ya fija `platform.php=8.0.30`, por lo que resolverá:
PHPUnit **9.6.x**, php-webdriver 1.16, phpdotenv 5.8, symfony/process 5.4.
**Punto de control:** `vendor\bin\phpunit --version` → `PHPUnit 9.6.x`.
Si Composer falla pidiendo PHP ≥8.2, el `composer.json`/`composer.lock` no son los
correctos: no subas PHP, restaura el `composer.json` con `platform 8.0.30`.

---

## 4. Archivos de entorno (NO versionados)

### 4.1 `.env` (desarrollo / Apache)
```ini
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME_NATACION=sis_natacion
DB_NAME_SEGURIDAD=sis_seguridad
APP_ENV=desarrollo
APP_URL=http://localhost/SIS-Biomec
SESSION_TIMEOUT=28800
RATE_LIMIT_ENABLED=false
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USER=<TU_CORREO>
MAIL_PASS=<APP_PASSWORD>   # NO commites el real
MAIL_FROM=<TU_CORREO>
MAIL_FROM_NAME="SIS-BIOMEC - Sistema de Gestion"
```

### 4.2 `.env.testing` (pruebas — contenido EXACTO)
```ini
APP_ENV=testing

DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME_NATACION=sis_natacion_test
DB_NAME_SEGURIDAD=sis_seguridad_test
```

---

## 5. Construcción de las 4 bases de datos

El repo trae el respaldo oficial con esquema+datos de ambas BD:
`src/config/backups/SGRD_Backup_2026-11-26_04-26-48.sql` (54 tablas).

### 5.1 BD de PRUEBA (sis_natacion_test / sis_seguridad_test)
```powershell
# 1) Crear las BD (el repo trae tests/crear_bd_test.sql con lo mismo)
& "C:\xampp\mysql\bin\mysql.exe" -u root < tests\crear_bd_test.sql

# 2) Importar el backup con los nombres de BD sustituidos (_test)
$src = "src/config/backups/SGRD_Backup_2026-11-26_04-26-48.sql"
(Get-Content $src -Raw) -replace '`sis_natacion`','`sis_natacion_test`' -replace '`sis_seguridad`','`sis_seguridad_test`' | Set-Content "$env:TEMP\backup_test.sql" -Encoding UTF8
cmd /c '"C:\xampp\mysql\bin\mysql.exe" -u root --default-character-set=utf8mb4 < "%TEMP%\backup_test.sql"'
# Esperado: sis_natacion_test = 50 tablas, sis_seguridad_test = 10 tablas
```

### 5.2 BD de DESARROLLO (sis_natacion / sis_seguridad)
Importa el MISMO backup SIN sustitución (trae datos de trabajo):
```powershell
cmd /c '"C:\xampp\mysql\bin\mysql.exe" -u root --default-character-set=utf8mb4 < "src\config\backups\SGRD_Backup_2026-11-26_04-26-48.sql"'
```
(Crea las BD `sis_natacion` y `sis_seguridad` por sí mismo.)

### 5.3 Migraciones obligatorias (a AMBAS natacion)
```powershell
& "C:\xampp\mysql\bin\mysql.exe" -u root sis_natacion       < migrations\009_alineacion_modulos_equipo.sql
& "C:\xampp\mysql\bin\mysql.exe" -u root sis_natacion_test  < migrations\009_alineacion_modulos_equipo.sql
& "C:\xampp\mysql\bin\mysql.exe" -u root sis_natacion       < migrations\010_alineacion_modulos_equipo.sql
& "C:\xampp\mysql\bin\mysql.exe" -u root sis_natacion_test  < migrations\010_alineacion_modulos_equipo.sql
```
(009 y 010 son idempotentes. 010 incluye un TRIGGER y usa `DELIMITER //` — debe
ejecutarse por el cliente `mysql.exe`, no por PDO multi-statement.)

### 5.4 Semilla de pruebas (a AMBAS natacion)
```powershell
& "C:\xampp\mysql\bin\mysql.exe" -u root sis_natacion_test < docs\qa-pipeline\seed-bd-pruebas.sql
& "C:\xampp\mysql\bin\mysql.exe" -u root sis_natacion      < docs\qa-pipeline\seed-bd-pruebas.sql
```

**Punto de control:**
```powershell
php -r "`$p = new PDO('mysql:host=localhost;dbname=sis_natacion_test','root',''); echo 'a13='.$p->query('SELECT COUNT(*) FROM atletas WHERE id_atleta=13')->fetchColumn().' s8='.$p->query('SELECT COUNT(*) FROM sesiones WHERE id_sesion=8')->fetchColumn().' pb='.$p->query('SELECT COUNT(*) FROM marcas WHERE id_marca=900001')->fetchColumn().' bitacora='.$p->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=\"sis_natacion_test\" AND table_name=\"bitacora\"')->fetchColumn();"
# Esperado: a13=1 s8=1 pb=1 bitacora=1
```
(OJO: en PowerShell los `$` del código PHP van escapados con backtick como arriba;
sin el escape, PowerShell los interpola y PHP recibe código vacío.)

---

## 6. Servicios y verificación del stack

```powershell
Start-Process -FilePath "C:\xampp\mysql_start.bat"  -WindowStyle Hidden
Start-Process -FilePath "C:\xampp\apache_start.bat" -WindowStyle Hidden
Start-Sleep -Seconds 8
curl.exe -s -o NUL -w "%{http_code}" http://localhost/SIS-Biomec/index.php?p=login   # 200/302
```
Opcional (pipeline completo): usuarios QA para Newman/Smoke HTTP:
```powershell
php docs\qa-postman\setup-qa-usuarios.php
php docs\qa-postman\setup-qa-backend.php
```

---

## 7. BATERÍA DE VERIFICACIÓN FINAL (resultados esperados EXACTOS)

Aplica la semilla antes de Unit/Integration (ver TRAMPAS #4):
```powershell
& "C:\xampp\mysql\bin\mysql.exe" -u root sis_natacion_test < docs\qa-pipeline\seed-bd-pruebas.sql
vendor\bin\phpunit --testsuite Unit          # 306 pruebas: 273 OK + 33 fallos ESPERADOS*
vendor\bin\phpunit --testsuite Integration   # OK (113 tests, ~451 assertions)
vendor\bin\phpunit --testsuite Smoke         # OK (47 tests, ~100 assertions)
vendor\bin\phpunit --testsuite Backend       # OK (17 tests, 17 assertions)
vendor\bin\phpunit -c phpunit-modulos-real.xml   # 40 OK + 1 skip (CP-INT-05.12)
```
\* Los 33 fallos unitarios son los **defectos documentados** de la campaña 1b revertida
(suites adversariales BUG-01..BUG-34 en los 4 archivos `*CasosEsquinaQATest`). NO los
corrijas sin instrucción: hay un backup con la remediación lista para re-aplicar si el
usuario lo pide (`docs/qa-pipeline/backup-remediacion-56-defectos/`).

Opcional (pipeline extendido, requiere lo del §1 opcional):
```powershell
npx -y newman run docs/qa-postman/SIS-Biomec-QA-Modulos.postman_collection.json -e docs/qa-postman/SIS-Biomec-QA.postman_environment.json
npx -y newman run docs/qa-postman/SIS-Biomec-QA-Backend-Estricto.postman_collection.json -e docs/qa-postman/SIS-Biomec-QA-Backend.postman_environment.json
python docs/qa-selenium/selenium_ui_tests.py        # 17/17 (Chrome + Apache)
php vendor/bin/progpilot src/ vista/                 # 0 hallazgos esperado
vendor\bin\phpunit --testsuite Selenium              # 52 descubiertas (chromedriver)
```

---

## 8. TRAMPAS CONOCIDAS (léelas ANTES de "arreglar" nada)

1. **MariaDB sin STRICT_TRANS_TABLES**: un INSERT que omite una columna NOT NULL
   inserta `0`/`''` en vez de fallar con NULL. El trigger `trg_asignar_categoria_insert`
   ya contempla `id_categoria IS NULL OR = 0`. No lo "simplifiques".
2. **`INSERT IGNORE ... SELECT` con subconsulta sobre la MISMA tabla**: MySQL 1093 que
   IGNORE convierte en warning silencioso (0 filas insertadas). Usa tabla derivada.
3. **`atletas.id_categoria` es NOT NULL** en la BD de prueba: la semilla resuelve la
   categoría con subconsulta a `categorias_feveda`.
4. **Suites destructivas**: `sesiones` trunca `sesiones`, `grupo` trunca `atletas` +
   `categorias_feveda`, `asignacion` trunca carriles/bloques/grupos/entrenador,
   `entrenador` trunca `entrenador`. Por eso: semilla antes de cada familia y el orden
   del suite Integration ya declarado en `phpunit.xml` (destructivos al final).
5. **Dos configs por diseño**: `phpunit.xml` (APP_ENV=testing → BD *_test) y
   `phpunit-modulos-real.xml` (desarrollo → sis_natacion) porque Antropometría/
   CargaBienestar/Lesiones mezclan un PDO propio contra dev con la conexión del modelo.
   No unifiques los configs.
6. **Stub de Notificacion**: estaba evaluado en el bootstrap y en
   `BaseDatabaseTestCase`; fue RETIRADO porque secuestraba el modelo real (firma
   incompatible de `enviar()`). No lo restaures: con las BD *_test pobladas el modelo
   real funciona.
7. **Atributos PHPUnit 11** (`#[Test]`, `#[TestDox]`): PHPUnit 9.6 NO los soporta. Los 3
   archivos Selenium caja negra ya fueron convertidos a anotaciones. Si un test nuevo no
   se descubre, revisa si usa `#[Test]` sin prefijo `test` en el método.
8. **`tests/bootstrap.php` define `RAIZ`**: los modelos y pruebas la necesitan. No la
   quites.
9. **`composer.json` fija `platform.php=8.0.30`**: protege contra locks que exijan 8.2
   (romperían Apache-8.0 vía `vendor/composer/platform_check.php`).
10. **33 fallos unitarios esperados**: ver §7. Cualquier "corrección" de esos tests
    SIN mandate rompe la trazabilidad de la campaña revertida.
11. **`sesiones.token_qr` no existe como columna**: el flujo QR usa
    `atletas.token_asistencia`; no crees columnas por adivinanza — consulta primero el
    modelo (`src/modelo/Asistencia.php`).
12. **Encoding PowerShell**: `Get-Content archivo.sql | mysql.exe` funciona; evita
    redirecciones `>` de PowerShell hacia herramientas nativas si el contenido tiene
    acentos (usa `cmd /c "... < archivo"` o archivos intermedios con `-Encoding UTF8`).

---

## 9. Referencias
- Manual de ejecución diaria: `docs/qa-pipeline/MANUAL-EJECUCION-PIPELINES.md`
- Informe de la campaña de remediación de módulos: `docs/qa-pipeline/resultados/informe-modulos-equipo.md`
- Pipeline histórico (Jenkins/Newman/Selenium/ZAP/JMeter): `docs/qa-jenkins/`, `docs/qa-pipeline/`, `docs/qa-evidencia/`
