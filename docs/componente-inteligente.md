# Componente Inteligente — Sistema Experto

> Guía técnica completa: cómo funciona el componente inteligente del SGRD y
> cómo instalarlo localmente con XAMPP en otro PC.
> Para el guion de demostración ante el comité, ver `docs/demo-comite.md`.

---

## 1. Qué es y qué hace

El **Sistema Experto** es un microservicio de **IA simbólica** (sistema basado
en reglas, forward-chaining) que analiza los datos que el SGRD recopila de
cada atleta —carga (RPE/sRPE/ACWR), bienestar (sueño), lesiones, asistencia,
antropometría y competencias— y produce **recomendaciones y advertencias con
traza de razonamiento completa**: qué regla se disparó, qué evidencia la
activó y qué camino siguió el árbol de decisión.

**Por qué simbólica y no ML:**

| Motivo | Explicación |
|---|---|
| Pocos datos | Un modelo ML no generaliza con el volumen actual; las reglas codifican conocimiento deportivo validado (ACWR, umbral de sueño, etc.) |
| Explicabilidad | Cada recomendación es auditable: se ve exactamente qué dato la produjo y por qué. Crítico en decisiones que afectan la salud del atleta |
| Escalable a híbrido | Cada evaluación se registra en `reglas_log` con sus features → ese dataset etiquetado será la base de entrenamiento del componente ML futuro, sin romper el contrato (`"motor": "simbolico"` hoy, `"hibrido"` mañana) |

## 2. Arquitectura general

```
┌─────────────────────────────────────────────────────────────┐
│  MONOLITO SIS-Biomec (PHP, repo SIS-Biomec)                  │
│                                                              │
│  vista/sistemaExperto.php + assets/js/sistemaExperto.js      │
│         │ fetch (sesión PHP, RBAC)                           │
│         ▼                                                    │
│  src/controlador/sistemaExpertoControlador.php               │
│         │                                                    │
│         ├──► src/inteligencia/FeatureExtractor.php           │
│         │      consulta sis_natacion (RPE, lesiones, etc.)   │
│         │      y arma el payload de features por atleta      │
│         │                                                    │
│         ├──► src/inteligencia/ExpertoCliente.php (cURL)      │
│         │      POST /v1/evaluar  +  header X-API-Key         │
│         │                                                    │
│         └──► src/inteligencia/RepositorioEvaluaciones.php    │
│                persiste evaluaciones_experto + reglas_log    │
└──────────────────────┬──────────────────────────────────────┘
                       │ HTTP (127.0.0.1:8000)
                       ▼
┌─────────────────────────────────────────────────────────────┐
│  MICROSERVICIO servicio-experto (Python + FastAPI)           │
│  Repo independiente — vive en C:\xampp\servicio-experto      │
│                                                              │
│  app/main.py      → endpoints API v1                         │
│  app/motor.py     → forward-chaining sobre antecedentes JSON │
│  app/bd_reglas.py → lee reglas_ia (solo lectura, cache)      │
│         │                                                    │
│         ▼                                                    │
│  sis_natacion.reglas_ia (15 reglas, editable sin redeploy)   │
└─────────────────────────────────────────────────────────────┘
```

Puntos clave del desacoplamiento:

- El monolito **no importa nada** del servicio: la única integración es la
  URL y la API key en el `.env` del monolito (`EXPERTO_API_URL`,
  `EXPERTO_API_KEY`). El servicio puede vivir en otra carpeta, otro disco u
  otra máquina sin tocar código.
- El servicio es **stateless para datos**: recibe las features por API (push)
  y nunca escribe en la BD. Solo lee `reglas_ia`. Quien persiste es el
  monolito al recibir la respuesta.
- El frontend **nunca** habla directo con el microservicio: todo pasa por el
  controlador, que aplica sesión + RBAC (`sistemaExperto.ver`, roles
  Administrador y Entrenador).

## 3. Flujo de una evaluación (paso a paso)

1. El usuario abre **Sistema Experto** en el menú (o pulsa **"Evaluar ahora"**).
2. El JS llama a `index.php?p=sistemaExperto&accion=estadoInicial` (GET) o
   `accion=evaluar` (POST).
3. El controlador verifica sesión y permisos.
4. `FeatureExtractor` construye las features de **todos los atletas activos**
   (batch, consultas agrupadas por tabla). Las ventanas de tiempo aceptan una
   fecha de referencia, lo que permite evaluaciones históricas (backfill).
5. `ExpertoCliente` hace `POST /v1/evaluar` con el batch (timeout 5 s).
6. El motor del servicio:
   - carga las reglas activas de `reglas_ia` (cache en memoria),
   - para cada atleta evalúa los antecedentes de cada regla,
   - descarta reglas cuyas features son `null` (dato ausente ≠ error),
   - asigna severidad por prioridad, arma evidencia y árbol por regla,
   - calcula el índice de riesgo (0-100),
   - responde con `"motor": "simbolico"`.
7. El monolito persiste cada resultado en `evaluaciones_experto` (histórico)
   y cada disparo en `reglas_log` (features + recomendación → dataset ML).
8. El JS refresca KPIs, feed, gráfica de riesgo y muestra el toast con el
   resumen (reglas evaluadas / disparadas / atletas).

## 4. El contrato de features

`FeatureExtractor` envía por atleta un JSON con esta forma (los `null` son
datos aún no disponibles — las reglas que los usan simplemente no disparan):

| Feature | Origen en la BD | Reglas que la usan |
|---|---|---|
| `rpe_promedio_3` | `registro_rpe.rpe` (promedio 3 días) | R-001, R-003, R-008 |
| `acwr` | calculado: sRPE 7 días (aguda) / sRPE 28 días (crónica) | R-001, R-002, R-008, R-012, R-015 |
| `srpe_promedio_semanal` | `registro_rpe.srpe` (suma 7 días) | R-004 |
| `horas_sueno_promedio` | `registro_rpe.horas_sueno` (promedio 3 días) | R-003 |
| `lesion_activa` | `lesiones` (estado Activa/EnRehabilitacion/Cronica, activo=1) | R-002, R-008, R-015 |
| `sesiones_consecutivas` | días consecutivos con RPE registrado | R-003 |
| `crecimiento_estatura_6m` | `mediciones_antropometricas.talla_cm` (última vs ~6 meses) | R-007 |
| `variacion_peso_30d` | `mediciones_antropometricas.peso_kg` (~30 días, %) | R-014 |
| `inasistencias_consecutivas` | `asistencia.estado` (racha de "Ausente" al final) | R-013 |
| `inasistencias_justificadas` | `asistencia` (alguna "Justificado" reciente) | R-013 |
| `dias_para_competencia` | `evento_inscripcion` + `eventos` (próxima no cancelada) | R-015 |
| `categoria`, `nombre`, `id_atleta` | `atletas` + `categorias_feveda` (contexto) | R-007 |
| `fase_actual` | `sesiones.id_fase_actual` (solo en la consulta individual; en batch aún null) | R-004, R-005, R-010, R-011 |
| `mejora_marca_fase`, `desviacion_marca_control`, `desviacion_volumen`, `sesiones_desviacion` | aún no extraídas (roadmap) | R-005, R-006, R-009, R-010, R-011 |

**Limitación conocida hoy:** las reglas de fase de periodización y marcas
(R-004, R-005, R-009, R-010, R-011) no disparan en el flujo batch porque sus
features aún no se extraen/agrupan. Las 10 restantes están operativas.

## 5. Cómo razona el motor

### 5.1 Las reglas (`reglas_ia`)

Cada regla es una fila con un **antecedente JSON** y un **consecuente**:

```json
{
  "condiciones": [
    { "campo": "acwr",         "operador": ">",   "valor": 1.5 },
    { "campo": "rpe_promedio_3", "operador": ">", "valor": 8 }
  ],
  "logica": "AND"
}
```

- Operadores soportados: `>`, `<`, `>=`, `<=`, `=`, `!=`, `IN` (lista).
- `logica`: `AND` (todas) u `OR` (alguna).
- Si una condición usa una feature con valor `null`, la regla **no dispara**
  (dato ausente, no error) y el campo queda reportado en `features_ausentes`.

### 5.2 Catálogo de reglas sembradas

| Código | Nombre | Severidad | Tipo | Condición resumida |
|---|---|---|---|---|
| R-001 | Sobreentrenamiento | **Alerta** | Carga | ACWR > 1.5 y RPE3 > 8 |
| R-002 | Re-lesión | **Alerta** | Lesión | ACWR > 1.5 y lesión activa |
| R-015 | Competencia próxima | **Alerta** | Lesión | ≤ 7 días para competir, ACWR > 1.3 y lesión |
| R-003 | Fatiga por sueño | Aviso | Descanso | RPE3 > 7, sueño < 6 h, 3+ sesiones |
| R-004 | Carga en Acumulación | Aviso | Carga | fase Acumulación y sRPE semanal > 600 |
| R-005 | Exceso en Tapering | Aviso | Carga | fase Realización y desviación volumen > 10% |
| R-011 | Tapering inefectivo | Aviso | Rendimiento | fase Realización y marca control > 3% peor |
| R-012 | Desacondicionamiento | Aviso | Carga | ACWR < 0.8 |
| R-014 | Variación de peso | Aviso | General | peso ± > 5% en 30 días |
| R-007 | Estirón de crecimiento | Aviso | General | +3 cm en 6 m y categoría infantil/juvenil |
| R-009 | Desviación del plan | Aviso | Carga | 3+ sesiones > 20% bajo lo planificado |
| R-006 | Transmutación efectiva | Info | Rendimiento | fase Transmutación y mejora > 3% |
| R-008 | Readiness óptimo | Info | Carga | ACWR 0.8–1.3, RPE 5–7, sin lesión |
| R-010 | Tapering efectivo | Info | Rendimiento | fase Realización y marca ≤ 2% del PB |
| R-013 | Asistencia irregular | Info | General | 3+ ausencias injustificadas |

La severidad se **deriva de la prioridad** (editable en BD):
`prioridad ≥ 9 → alerta` · `6–8 → aviso` · `≤ 5 → info`.

### 5.3 La respuesta (traza de razonamiento)

Por cada recomendación el servicio devuelve:

```json
{
  "codigo_regla": "R-001",
  "severidad": "alerta",
  "titulo": "Reducir carga: riesgo de sobreentrenamiento",
  "descripcion": "Riesgo de sobreentrenamiento. Reducir volumen 30%...",
  "evidencia": ["ACWR (aguda/cronica): 1.54 (> 1.5)", "RPE promedio (3 dias): 8.67 (> 8)"],
  "arbol": {
    "titulo": "Arbol de decision · R-001 ...",
    "pasos": [
      { "pregunta": "¿ACWR (aguda/cronica) > 1.5?", "respuesta": true, "alternativa": "..." },
      { "pregunta": "¿RPE promedio (3 dias) > 8?", "respuesta": true, "alternativa": "..." }
    ],
    "final": "Riesgo de sobreentrenamiento. Reducir volumen 30%..."
  },
  "modulo": "cargaBienestar",
  "modulo_txt": "Ir a Carga y Bienestar"
}
```

La **evidencia** y el **árbol** se generan automáticamente desde las
condiciones de la regla — nada está hardcodeado en el frontend.

### 5.4 Índice de riesgo (0-100)

Función pura y determinista de las reglas disparadas:

```
riesgo = min(100, Σ pesos)   con   alerta=34, aviso=17, info=5
```

Ejemplos: 1 alerta + 1 aviso = 51 · atleta sano con solo R-008 = 5 ·
Ruben Relesion (3 alertas + 2 avisos) = 100.

## 6. Persistencia y puente al híbrido

| Tabla | Quién escribe | Contenido | Uso |
|---|---|---|---|
| `evaluaciones_experto` | monolito (migración 007) | resultado completo por atleta y fecha | feed del módulo, gráfica de 8 semanas, histórico |
| `reglas_log` | monolito (migración 008) | cada disparo: regla + `valores_hechos` (features JSON) + recomendación | **dataset etiquetado** para el futuro modelo ML |
| `reglas_ia` | BD (editable) | base de conocimiento (15 reglas) | única fuente de verdad del motor |

El historial de 8 semanas se genera con `php cron\backfill_riesgo.php --reset`
(el microservicio debe estar corriendo).

## 7. Seguridad

- **API key compartida** (`X-API-Key`): debe coincidir en el `.env` del
  monolito y en el `.env` del servicio. Sin ella, `/v1/evaluar` responde 401.
- El servicio escucha **solo en 127.0.0.1** (no expuesto a la red). Si
  mañana se aloja en otra máquina, cambiar host de uvicorn y
  `EXPERTO_API_URL` (y proteger el transporte).
- El frontend nunca accede al servicio directamente; el controlador aplica
  sesión PHP + permiso `sistemaExperto.ver` (roles Administrador y
  Entrenador).
- El servicio usa un usuario de MySQL que **solo necesita SELECT** sobre
  `reglas_ia` (recomendado crear uno dedicado de solo lectura en producción).
- Resiliencia: si MySQL no está disponible al arrancar, el servicio cae a la
  copia de resguardo de reglas (`app/reglas_defecto.py`) y `/health` lo
  indica con `fuente_reglas: "fallback"`.

---

## 8. Instalación local en otro PC con XAMPP

### 8.1 Requisitos previos

| Software | Versión | Notas |
|---|---|---|
| XAMPP | con Apache + MySQL + PHP **8.0+** | verificar extensiones `curl`, `pdo_mysql`, `mbstring` (viene por defecto) |
| Python | **3.10+** (probado en 3.13) | python.org o Microsoft Store; el `.bat` usa el launcher `py` |
| Composer | cualquiera reciente | para `composer install` del monolito |
| Git | cualquiera | para clonar ambos repos |
| Navegador con internet | — | la vista usa CDNs (Tailwind, Chart.js, FontAwesome) |

### 8.2 Paso 1 — XAMPP y monolito

1. Instalar XAMPP (p. ej. en `C:\xampp`) y arrancar **Apache** y **MySQL**
   desde el panel.
2. Clonar el monolito en la carpeta web:

```bat
cd C:\xampp\htdocs
git clone https://github.com/jesustorrealba18/SIS-Biomec.git
cd SIS-Biomec
composer install
```

3. Crear el archivo `.env` en la raíz del monolito (no se versiona):

```ini
DB_HOST=localhost
DB_USER=root
DB_PASS=
DB_NAME_NATACION=sis_natacion
DB_NAME_SEGURIDAD=sis_seguridad

APP_ENV=desarrollo
APP_URL=http://localhost/SIS-Biomec
RATE_LIMIT_ENABLED=false

EXPERTO_API_URL=http://127.0.0.1:8000
EXPERTO_API_KEY=sgrd-experto-2026-demo
```

(`MAIL_*` es opcional — solo para recuperación de contraseña por correo.)

4. Crear las bases de datos e importar los esquemas base con phpMyAdmin
   (http://localhost/phpmyadmin) o consola:

```bat
"C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE sis_natacion; CREATE DATABASE sis_seguridad;"
"C:\xampp\mysql\bin\mysql.exe" -u root sis_natacion < migrations\sis_natacion_vacia.sql
"C:\xampp\mysql\bin\mysql.exe" -u root sis_seguridad < migrations\sis_seguridad_vacia.sql
```

5. Aplicar las migraciones del componente (si la BD viene de los esquemas
   base ya trae permisos; si actualizas una BD existente, corre también
   001–006):

```bat
"C:\xampp\mysql\bin\mysql.exe" -u root sis_natacion < migrations\007_sistema_experto_evaluaciones.sql
"C:\xampp\mysql\bin\mysql.exe" -u root sis_natacion < migrations\008_reglas_ia.sql
"C:\xampp\mysql\bin\mysql.exe" -u root sis_seguridad < migrations\003_permiso_sistema_experto.sql
```

6. Verificar: `http://localhost/SIS-Biomec` carga el login.

### 8.3 Paso 2 — Microservicio

1. Clonar el repo del servicio **fuera** del monolito (p. ej. junto a XAMPP):

```bat
cd C:\xampp
git clone https://github.com/TU-USUARIO/servicio-experto.git
cd servicio-experto
```

(Si el repo privado no existe aún en esa máquina, copiar la carpeta desde el
PC original **sin** `venv\` ni `.env` y regenerarlos aquí.)

2. Crear el `.env` del servicio a partir de `.env.example`:

```ini
EXPERTO_HOST=127.0.0.1
EXPERTO_PORT=8000
EXPERTO_API_KEY=sgrd-experto-2026-demo

EXPERTO_DB_HOST=127.0.0.1
EXPERTO_DB_PORT=3306
EXPERTO_DB_USER=root
EXPERTO_DB_PASS=
EXPERTO_DB_NAME=sis_natacion
```

> **La API key debe ser idéntica** a la del `.env` del monolito.

3. Arrancar (crea el venv e instala dependencias la primera vez):

```bat
C:\xampp\servicio-experto\start-experto.bat
```

4. Verificar que Swagger abre en `http://127.0.0.1:8000/docs` y que
   `GET /health` responde:

```json
{ "status": "ok", "fuente_reglas": "bd", "total_reglas": 15, "motor": "simbolico" }
```

### 8.4 Paso 3 — Verificación end-to-end

1. Iniciar sesión en el SGRD con un usuario **Administrador** o **Entrenador**.
2. Menú lateral → **Sistema Experto** (icono de cerebro).
3. Pulsar **"Evaluar ahora"**: el toast debe reportar
   `Motor simbolico ejecutado · 15 reglas · N disparos · M atletas`.
4. Comprobar que el feed muestra recomendaciones con evidencia y que el
   botón **"Ver árbol de decisión"** abre el camino evaluado.
5. Opcional — datos demo garantizados e histórico de 8 semanas:

```bat
"C:\xampp\mysql\bin\mysql.exe" -u root sis_natacion < migrations\seed_demo_sistema_experto.sql
php cron\backfill_riesgo.php --reset
```

### 8.5 ¿Cambiar de puerto o de máquina?

| Escenario | Qué cambiar |
|---|---|
| Puerto 8000 ocupado | `EXPERTO_PORT` en el `.env` del servicio (y el `.bat` usa 8000 por defecto: lanzar uvicorn a mano) + `EXPERTO_API_URL` en el `.env` del monolito |
| Servicio en otra PC de la LAN | lanzar uvicorn con `--host 0.0.0.0`, ajustar `EXPERTO_API_URL` a `http://IP-DE-ESA-PC:8000` y permitir el puerto en el firewall **solo para la IP del monolito** |

---

## 9. Solución de problemas

| Síntoma | Causa probable | Solución |
|---|---|---|
| Toast "Microservicio offline — se muestra la última evaluación guardada" | servicio caído o API key distinta | abrir `start-experto.bat`; comparar `EXPERTO_API_KEY` en ambos `.env`; probar `curl http://127.0.0.1:8000/health` |
| `/health` responde con `fuente_reglas: "fallback"` | MySQL caído o credenciales `EXPERTO_DB_*` incorrectas | iniciar MySQL, revisar `.env` del servicio, luego `POST /v1/reglas/recargar` |
| `/v1/evaluar` devuelve 401 | falta o difiere `X-API-Key` | igualar la API key en ambos `.env` |
| Feed vacío tras "Evaluar ahora" | sin datos de RPE/lesiones en la BD | aplicar `seed_demo_sistema_experto.sql` o registrar datos reales |
| Gráfica "Sin histórico" | primera vez o backfill no ejecutado | `php cron\backfill_riesgo.php --reset` |
| Menú no muestra "Sistema Experto" | usuario sin permiso | migración `003_permiso_sistema_experto.sql` (roles 1 y 2) |
| `py` no reconocido | Python sin launcher | reinstalar Python marcando "py launcher" o ajustar PATH |
| `composer install` falla | PHP no está en PATH | usar `C:\xampp\php\php.exe` explícito o instalar Composer con el PHP de XAMPP |
| Errores 500 en la página | `.env` del monolito incompleto | revisar claves `DB_*` (sección 8.2, paso 3) |

## 10. Comandos de referencia

```bat
:: Levantar el microservicio
C:\xampp\servicio-experto\start-experto.bat

:: Tests del motor (16) y smoke de la API
cd C:\xampp\servicio-experto
venv\Scripts\python -m pytest -q
venv\Scripts\python smoke_api.py

:: Regenerar histórico de 8 semanas (monolito, con servicio activo)
php cron\backfill_riesgo.php --reset

:: Reglas cargadas actualmente
curl http://127.0.0.1:8000/health
curl -H "X-API-Key: sgrd-experto-2026-demo" http://127.0.0.1:8000/v1/reglas

:: Evaluación manual de un atleta (ejemplo)
curl -X POST http://127.0.0.1:8000/v1/evaluar ^
  -H "Content-Type: application/json" -H "X-API-Key: sgrd-experto-2026-demo" ^
  -d "{\"atletas\":[{\"id_atleta\":1,\"nombre\":\"Prueba\",\"acwr\":1.62,\"rpe_promedio_3\":8.7,\"horas_sueno_promedio\":5.2,\"sesiones_consecutivas\":6,\"lesion_activa\":false}]}"
```

## 11. Mapa de archivos

**Monolito (repo SIS-Biomec):**

| Archivo | Rol |
|---|---|
| `src/controlador/sistemaExpertoControlador.php` | acciones JSON `estadoInicial`/`evaluar` + render de la vista |
| `src/inteligencia/FeatureExtractor.php` | features por atleta (parametrizable por fecha) |
| `src/inteligencia/ExpertoCliente.php` | cliente HTTP (cURL, API key, timeouts) |
| `src/inteligencia/RepositorioEvaluaciones.php` | persistencia de evaluaciones y log de disparos |
| `vista/sistemaExperto.php` / `assets/js/sistemaExperto.js` | UI: KPIs, feed, árbol, gráfica |
| `cron/backfill_riesgo.php` | histórico semanal (evaluaciones "as of") |
| `migrations/007...008...` + `seed_demo...` | esquema del componente y datos demo |

**Microservicio (repo propio, `C:\xampp\servicio-experto`):**

| Archivo | Rol |
|---|---|
| `app/main.py` | API FastAPI v1 |
| `app/motor.py` | forward-chaining + severidad + evidencia + árboles + índice |
| `app/bd_reglas.py` | carga de `reglas_ia` (cache + fallback) |
| `app/reglas_defecto.py` | copia de resguardo de las 15 reglas |
| `app/esquemas.py` | contrato Pydantic (entrada/salida) |
| `tests/test_motor.py`, `smoke_api.py` | pruebas del motor y de la API |
| `start-experto.bat` | arranque de demo (venv + uvicorn + health check) |

## 12. Roadmap

1. **Sprint 1 (post-comité):** extracción de `fase_actual` en batch y de
   features de marcas/volumen (activa R-004/R-005/R-009/R-010/R-011);
   cron diario + notificaciones (`Notificacion::NotificarAlertaBiologica`);
   fallback cacheado ante caída del servicio; RBAC fino por atleta.
2. **Fase C (híbrido):** entrenar un modelo ML sobre `reglas_log` y exponer
   un `/v2` con score combinado (`"motor": "hibrido"`) sin romper clientes.
