# Guion de demostración ante el comité — Sistema Experto (Componente Inteligente)

## Qué se está mostrando

Un **microservicio de IA simbólica** (Python + FastAPI) integrado con el monolito
PHP del SGRD. El motor de inferencia evalúa **15 reglas expertas** (`reglas_ia`,
solo lectura) sobre features reales del sistema (RPE, sueño, lesiones, ACWR,
antropometría, asistencia, competencias) y devuelve recomendaciones **con traza
completa de razonamiento**: evidencia por condición y árbol de decisión por regla.

```
Monolito PHP ──(features JSON + X-API-Key)──> Microservicio :8000
Monolito PHP <──(recomendaciones + traza + índice de riesgo)──┘
                    │
                    ├─ persiste evaluaciones_experto (histórico / gráfica)
                    └─ persiste reglas_log (dataset para futuro motor híbrido ML)
```

## Checklist pre-demo (5 minutos antes)

1. [ ] **MySQL activo** (XAMPP). Si no: iniciar `C:\xampp\mysql\bin\mysqld.exe`
       o desde el panel de XAMPP. Verificar: `http://localhost/phpmyadmin`
2. [ ] **Apache activo** (XAMPP) → `http://localhost/SIS-Biomec` carga el login
3. [ ] Doble clic a **`C:\xampp\servicio-experto\start-experto.bat`** → abre Swagger solo
4. [ ] Verificar en Swagger: `GET /health` → `{"status":"ok", "fuente_reglas":"bd", "total_reglas":15}`
5. [ ] Iniciar sesión como **Administrador o Entrenador** (permiso `sistemaExperto.ver`)
6. [ ] Menú lateral → **Sistema Experto** (icono cerebro)

Si algo falla: capturas de respaldo en `docs/qa-evidencia/` y este mismo módulo
degrada mostrando la última evaluación guardada (no pantalla en blanco).

## Guion (10-12 minutos)

### 1. Vista del módulo en el monolito (3 min)
- KPIs calculados por el motor: alertas activas, atletas en riesgo,
  recomendaciones vigentes e índice de riesgo del equipo.
- Feed de recomendaciones: cada card muestra **atleta, severidad, código de
  regla (R-XXX), evidencia (los datos que la dispararon)** y enlace al módulo
  de origen.
- Punto clave ante el comité: *"cada recomendación es auditable: se ve exactamente
  qué dato la produjo"*.

### 2. Árboles de decisión — explicabilidad (2 min)
- Botón **"Ver árbol de decisión"** en la card de **Ruben Relesion (riesgo 100)**.
- Mostrar el camino: cada pregunta (= condición de la regla), respuesta "Sí",
  y el veredicto final.
- Mensaje clave: *"la IA simbólica permite explicar por qué toma cada decisión;
  un modelo de caja negra no"*.

### 3. Ejecutar el motor en vivo (2 min)
- Botón **"Evaluar ahora"**: el monolito extrae features de los 32 atletas,
  llama al microservicio y refresca KPIs + feed + gráfica.
- El toast confirma: motor, reglas evaluadas, disparos y atletas.

### 4. La arquitectura: Swagger en vivo (3 min)
- `http://127.0.0.1:8000/docs`
- `GET /v1/reglas` → catálogo de las 15 reglas con su descripción explicativa.
- `POST /v1/evaluar` → "Try it out" con un atleta de ejemplo (ver abajo) y
  mostrar la respuesta JSON con `motor: "simbolico"`, evidencia y árboles.
- `GET /health` → `fuente_reglas: "bd"`: las reglas viven en `reglas_ia`
  (phpMyAdmin), editables sin re-desplegar el servicio.

Payload de ejemplo para `POST /v1/evaluar`:
```json
{
  "atletas": [
    {
      "id_atleta": 1,
      "nombre": "Ejemplo Comite",
      "acwr": 1.62,
      "rpe_promedio_3": 8.7,
      "horas_sueno_promedio": 5.2,
      "sesiones_consecutivas": 6,
      "lesion_activa": false
    }
  ]
}
```
(Authorize con la API key de `servicio-experto\.env` — header `X-API-Key`.)

### 5. Cierre: escalabilidad (1 min)
- `reglas_log` acumula cada disparo con sus features → **dataset etiquetado**
  para entrenar el componente ML del futuro motor híbrido.
- El contrato API está versionado (`/v1/`): añadir `/v2` con score ML no rompe
  el monolito.

## Datos demo sembrados (seed controlado)

| Atleta | Perfil | Reglas que disparan | Riesgo |
|---|---|---|---|
| Demian Sobreentrenado | Rampas de carga + sueño < 6h | R-001 + R-003 | 51 |
| Ruben Relesion | Lo anterior + lesión + ausencias + competencia en 5 días | R-001, R-015, R-002, R-003, R-013 | 100 |
| Sofia Sana | Carga estable, sin lesiones | R-008 (readiness) | 5 |
| Camila Crecimiento | +5 cm en 6 meses (Infantil B) | R-007 + R-008 | 22 |

Historial de 8 semanas generado con: `php cron\backfill_riesgo.php --reset`
(requiere el microservicio activo).

## Comandos útiles

El microservicio es un **repo aparte** del monolito: `C:\xampp\servicio-experto`
(propio GitHub privado). El monolito solo lo consume vía HTTP (`EXPERTO_API_URL`
en `.env`), así que puede vivir en cualquier carpeta o máquina.

```bat
:: Levantar el microservicio (crea venv la primera vez)
C:\xampp\servicio-experto\start-experto.bat

:: Regenerar historial de 8 semanas (desde la raíz del monolito)
php cron\backfill_riesgo.php --reset

:: Tests del motor (16 pruebas)
cd C:\xampp\servicio-experto && venv\Scripts\python -m pytest -q

:: Smoke test de la API (sin red)
cd C:\xampp\servicio-experto && venv\Scripts\python smoke_api.py
```

## Revertir la demo (limpiar datos sembrados)

```sql
-- En sis_natacion (borra los 4 atletas demo en cascada y sus datos)
DELETE FROM atletas WHERE id_atleta BETWEEN 900001 AND 900004;
DELETE FROM evaluaciones_experto WHERE id_atleta BETWEEN 900001 AND 900004;
DELETE FROM reglas_log WHERE id_atleta BETWEEN 900001 AND 900004;
DELETE FROM evento_inscripcion WHERE id_atleta BETWEEN 900001 AND 900004;
DELETE FROM eventos WHERE id_evento = 900001;
```

## Roadmap (post-comité)

1. **Sprint 1 — endurecimiento**: cron diario batch + notificaciones automáticas
   (`Notificacion::NotificarAlertaBiologica`), fallback cacheado ante caída del
   servicio, recarga de reglas en caliente, RBAC fino por atleta, tests PHPUnit
   del FeatureExtractor.
2. **Fase C — puente a híbrido**: `reglas_log` como dataset de entrenamiento,
   endpoint `/v2` con score ML combinado (`"motor": "hibrido"`).
