# INFORME FORMAL — PRUEBAS DE BACKEND ESTRICTO (POSTMAN/NEWMAN)
## Módulos: Atleta, TestFisico, ObservacionTecnica, Periodizacion

| Campo | Valor |
|---|---|
| **Fecha** | 2026-11-13 |
| **Enfoque** | Backend estricto: contratos HTTP, RBAC granular por acción, boundary values, encadenamiento de vulnerabilidades, tipos no numéricos, desbordamientos, métodos HTTP y sesión |
| **Colección** | `docs/qa-postman/SIS-Biomec-QA-Backend-Estricto.postman_collection.json` |
| **Entorno** | `docs/qa-postman/SIS-Biomec-QA-Backend.postman_environment.json` (incluye usuario solo-lectura) |
| **Setup / limpieza** | `setup-qa-backend.php` / `limpieza-qa-backend.php` |
| **Resultado global** | **48 requests · 43 aserciones · 13 fallos = 10 defectos confirmados (BCK-01…BCK-12)** |
| **Evidencia** | `newman-backend-estricto.txt` + verificación directa en BD |

**Reproducción:**
```
php docs/qa-postman/setup-qa-backend.php
npx newman run docs\qa-postman\SIS-Biomec-QA-Backend-Estricto.postman_collection.json -e docs\qa-postman\SIS-Biomec-QA-Backend.postman_environment.json --timeout-request 20000
php docs/qa-postman/limpieza-qa-backend.php
```

---

## 1. Defectos confirmados

### BCK-01 — CRÍTICA — Borrado arbitrario de archivos REMOTO encadenado (Atleta)
**Cadena completa reproducida por HTTP en 3 pasos:**
1. `POST ?p=atleta` (`accion=guardar`) con el campo `foto` como **texto** apuntando a
   `docs/qa-evidencia/Backend-Postman/victima-borrar.txt` → el backend **acepta y almacena la ruta
   sin validarla** (`status=success`, fila persistida con la ruta en `atletas.foto`). [BCK-01a]
2. `GET listar` → localización del `id_atleta` creado.
3. `POST ?p=atleta` (`accion=editar`) subiendo un PNG real → el controlador llama
   `procesarFoto($_FILES['foto'], $fotoActual)` y este ejecuta `unlink(RAIZ . $fotoActual)` con la
   ruta inyectada → **el archivo víctima fue eliminado del disco del servidor**. [BCK-01b]

**Evidencia:** la verificación post-ejecución reporta `VICTIMA: BORRADA por la cadena`.
Con `../` prefijado, la ruta almacenada escapa del proyecto (también se aceptó sin validación).
**Correlato unitario:** BUG-10 (`unlink` sin validar ruta). La diferencia: aquí se demostró la
cadena completa **desde HTTP, sin acceso local al servidor**.
**Severidad real: explotación remota por cualquier usuario con permiso `atletas.crear+editar`.**

### BCK-02 — ALTA — Fuga de token de asistencia y datos médicos a rol de solo lectura (Atleta)
- **Endpoint:** `GET ?p=atleta&accion=obtener&id=1` con usuario QA que **solo** posee `atletas.ver`.
- **Evidencia:** el detalle devuelve `token_asistencia` (permite suplantar asistencia por QR) y
  campos médicos (`grupo_sanguineo`, `alergias`, etc.) a un rol sin permiso médico.
- La respuesta JSON no está filtrada por permiso: `ver` ⇒ ver TODO el expediente.

### BCK-03 — MEDIA — Claves de variable no numéricas persisten `id_variable=0` (TestFisico)
- **Endpoint:** `POST ?p=testFisico` con `valores[abc]=5`.
- **Evidencia BD:** `{"id_valor":"414","id_variable":"0","valor":"5.00","unidad_medida":""}` —
  `(int)'abc' = 0` sin FK que lo impida. Vector de inundación de `valores_test` con basura.

### BCK-04 — MEDIA — Desbordamiento decimal rechazado sin diagnóstico de campo (TestFisico)
- **Endpoint:** `valores[1]=99999999999` (excede `decimal(10,2)`).
- **Evidencia:** el fallo llega como `warning` con error genérico `bd` — el usuario nunca sabe que
  el problema es el **valor** de la medición; no existe validación de rango en el modelo.

### BCK-05 — MEDIA — Editar macrociclo inexistente reporta `success` (Periodizacion)
- **Endpoint:** `POST ?p=periodizacion` (`accion=editar`, `id_macrociclo=999999999`).
- **Evidencia:** `{"status":"success"}` — `execute()` con 0 filas afectadas se reporta como éxito.

### BCK-06 — MEDIA — Semanas no numéricas se castean a `0` (Periodizacion)
- **Endpoint:** `accion=guardarMesociclo` con `semana_inicio=abc`, `semana_fin=xyz`.
- **Evidencia BD:** `{"id_mesociclo":"63","semana_inicio":"0","semana_fin":"0"}` — plan con semanas
  absurdas persistidas; `validarDatosMesociclo()` jamás valida los números de semana.

### BCK-07 — BAJA — Body JSON aceptado con 200 en vez de 4xx (Atleta y TestFisico)
- **Endpoints:** `POST ?p=atleta` y `POST ?p=testFisico` con `Content-Type: application/json`.
- **Evidencia:** 200 con `"Acción no reconocida"` / `"Accion no soportada"` en vez de
  `415 Unsupported Media Type` o `400`. El backend no discrimina el tipo de contenido.

### BCK-08 — BAJA — Métodos no soportados responden 200 (sin 405)
- **Endpoint:** `PUT ?p=atleta&accion=listar` → **200 OK** (renderiza la vista HTML).
- No existe manejo de `405 Method Not Allowed` para métodos no GET/POST.

### BCK-11 — MEDIA — Observación huérfana por `id_sesion` inexistente (ObservacionTecnica)
- **Endpoint:** `accion=registrar` con `id_sesion=999999`.
- **Evidencia BD:** `{"id_observacion":"147","id_sesion":"999999"}` — sin FK ni validación de
  existencia; la observación queda vinculada a una sesión fantasma.

### BCK-12 — MEDIA — Byte nulo (`%00`) almacenado sin saneamiento (ObservacionTecnica)
- **Endpoint:** `accion=registrar` con `observacion_texto=QABE-NUL-…-x\0y`.
- **Evidencia BD:** HEX del texto almacenado `…78 00 79` — el byte nulo persiste íntegro. Riesgo de
  truncamiento/divergencia entre capas (PHP/MySQL/JS) y de smuggling en exportaciones.

---

## 2. Verificaciones que el backend SÍ superó

| Prueba | Resultado |
|---|---|
| **RBAC granular por acción**: usuario con SOLO `atletas.ver` → listar 200, guardar 403, eliminar 403, módulo testFisico 403 | Aprobado |
| **Boundaries de validación**: cédula 6 y 9 dígitos, nombres 101, teléfono 12, dirección 201, observaciones 501, texto 500 exacto, calificación `3.7`, macrociclo 20 días, estado `X` | Todos rechazados/aceptados exactamente en el límite correcto |
| **Anti-fuerza bruta por cuenta**: 6 logins fallidos → el 7.º (correcto) queda **bloqueado** | Aprobado (protección activa pese a `RATE_LIMIT_ENABLED=false`; el bloqueo por cuenta funciona) |
| **Concurrencia de sesión**: 2 requests paralelos con la misma cookie | Ambos < 5 s (lock de sesión sin bloqueo observable) |
| **HEAD** sobre endpoint JSON | 200 sin cuerpo |
| **Cabeceras de seguridad** (`X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`) en API | Presentes |
| Cookie de sesión `HttpOnly` (verificado por cabeceras crudas en SmokeModulosQATest) | Presente (nota: sin `Secure` por ser HTTP local) |

**Nota de arnés (documentada, no defecto del sistema):** la primera corrida usó una ruta `../`
que resolvía fuera del proyecto (unlink inofensivo) — corregida; `require('fs')` no existe en el
sandbox de Newman — verificación de víctima movida a script PHP post-ejecución.

---

## 3. Consolidado de la campaña backend estricto

| Severidad | Defectos |
|---|---|
| **Crítica** | BCK-01 (borrado arbitrario remoto encadenado) |
| **Alta** | BCK-02 (fuga de token QR + datos médicos a rol de solo lectura) |
| **Media** | BCK-03, BCK-04, BCK-05, BCK-06, BCK-11, BCK-12 |
| **Baja** | BCK-07, BCK-08 |

Con la campaña anterior (INT-01…INT-12) acumulan **22 defectos de integración/backend** confirmados
por HTTP, más 34 unitarios. Los bloqueantes de liberación: **BCK-01, INT-05 (HTTP 500) e INT-09
(XSS almacenado)**.
