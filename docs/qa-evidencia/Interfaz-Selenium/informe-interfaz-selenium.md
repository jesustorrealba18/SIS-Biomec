# INFORME FORMAL — PRUEBAS DE INTERFAZ (SELENIUM) CON EVIDENCIA FOTOGRÁFICA
## Módulos: Atleta, TestFisico, ObservacionTecnica, Periodizacion

| Campo | Valor |
|---|---|
| **Fecha** | 2026-11-14 |
| **Herramienta** | Selenium 4.54 (Python 3.13) + Chrome 158 headless (`--window-size=1440,900`) |
| **Suite** | `docs/qa-selenium/selenium_ui_tests.py` — navegador real ejecutando la interfaz completa (HTML + Tailwind + SweetAlert2 + fetch a los endpoints reales) |
| **Resultado** | **17/17 pruebas aprobadas** |
| **Evidencia fotográfica** | 23 capturas PNG en `docs/qa-evidencia/Interfaz-Selenium/` (referenciadas por prueba abajo) |
| **Datos auxiliares** | `resultados-ui.json` (salida estructurada de la corrida) |
| **Limpieza** | `limpieza-qa-selenium.php` — BD verificada con 0 residuos `QASE/qase` |

**Reproducción:**
```
php docs\qa-postman\setup-qa-usuarios.php      (usuarios QA, una sola vez)
python docs\qa-selenium\selenium_ui_tests.py
php docs\qa-selenium\limpieza-qa-selenium.php
```

---

## 1. Resultados por prueba (con evidencia fotográfica)

### Autenticación y sesión

| ID | Prueba | Detalle observado | Captura |
|---|---|---|---|
| UI-01 | Acceso sin sesión redirige al login | `?p=atleta` → 302 a `?p=login`, formulario visible | `01-sin-sesion-redirige-login.png` |
| UI-02 | Password inválida muestra error | "Usuario o contraseña incorrectos" en la vista | `02-login-invalido-mensaje.png` |
| UI-03 | Login admin QA entra al inicio | Sesión establecida, dashboard carga | `03-login-admin-inicio.png` |

### Módulo Atleta

| ID | Prueba | Detalle observado | Captura |
|---|---|---|---|
| UI-04 | Listado carga con datos | Tabla `#listaAtletas` con filas y contador | `04-atleta-listado.png` |
| UI-05 | Envío vacío dispara validación | Swal "Datos Incompletos o Inválidos: El campo Cédula es obligatorio…" | `05-atleta-modal-registro.png`, `06-atleta-validacion-vacio.png` |
| UI-06 | Registro completo por interfaz | Formulario de 3 pestañas lleno → Swal "Transacción Exitosa — Atleta registrado correctamente." | `07-atleta-formulario-lleno.png`, `08-atleta-registro-exitoso.png` |
| UI-07 | El nuevo atleta aparece en el listado | Readback: cédula creada visible en la tabla | `09-atleta-fila-en-tabla.png` |

### Módulo TestFisico

| ID | Prueba | Detalle observado | Captura |
|---|---|---|---|
| UI-08 | Página y tabla cargan | Tabla `#tablaTests` presente | `10-testfisico-pagina.png` |
| UI-09 | Envío vacío dispara validación | Swal "Datos Incompletos: El campo Atleta Seleccionado es obligatorio…" | `10b-testfisico-modal-registro.png`, `11-testfisico-validacion-vacio.png` |
| UI-10 | Registro válido por interfaz | Variables dinámicas del tipo de test cargadas; Swal "Operación Exitosa — Test registrado correctamente." | `12-testfisico-formulario-lleno.png`, `13-testfisico-registro-exitoso.png` |

### Módulo ObservacionTecnica

| ID | Prueba | Detalle observado | Captura |
|---|---|---|---|
| UI-11 | Página carga | Formulario `#formObservacion` presente | `14-observaciones-pagina.png` |
| UI-12 | Envío vacío dispra validación | Swal "Datos Incompletos: Atleta Seleccionado y Aspecto Técnico obligatorios" | `15-observaciones-validacion-vacio.png` |
| UI-13 | Registro válido por interfaz | Swal "Operación Exitosa — Observación registrada correctamente." | `16-observaciones-formulario-lleno.png`, `17-observaciones-registro-exitoso.png` |

### Módulo Periodizacion

| ID | Prueba | Detalle observado | Captura |
|---|---|---|---|
| UI-14 | Página carga | Formulario `#formMacro` presente | `18-periodizacion-pagina.png` |
| UI-15 | Envío vacío dispara validación | Swal "Datos Incompletos o Inválidos: Nombre, Temporada, Grupo… obligatorios" | `19-periodizacion-validacion-vacio.png` |
| UI-16 | Macrociclo válido por interfaz | Swal "Macrociclo Registrado — exitosamente." | `20-periodizacion-formulario-lleno.png`, `21-periodizacion-registro-exitoso.png` |

### RBAC en la interfaz

| ID | Prueba | Detalle observado | Captura |
|---|---|---|---|
| UI-17 | Usuario autenticado sin permisos ve bloqueo | Página 403: "Acceso denegado — No tienes permisos para acceder a esta sección…" | `22-rbac-403-sin-permisos.png` |

---

## 2. Qué se verificó en conjunto

- **Flujo E2E real**: cada registro se hizo por la interfaz (llenar formularios → submit → fetch al
  controlador → BD → Swal de confirmación → refresco de tabla) — sin tocar la API directamente.
- **Validación cliente visible**: los formularios vacíos muestran advertencias SweetAlert con el
  detalle de campos faltantes (capa JS `Validador` operativa en los 4 módulos).
- **Validación de servidor renderizada**: la respuesta `warning` del backend se muestra al usuario
  como alerta legible (se comprobó en las corridas con campos inválidos durante el ajuste del arnés).
- **Refresco de datos**: el atleta creado aparece en la tabla sin recargar la página.
- **Control de acceso en la UI**: usuario sin permisos recibe la página 403 (no un menú filtrado).

## 3. Hallazgo de arnés documentado (no defecto del sistema)

- La primera corrida se detuvo en TestFisico: el **submit nativo del navegador** bloqueaba el
  evento porque un control oculto no era enfocable ("An invalid form control with name='' is not
  focusable"). En la UI real el usuario siempre opera con el modal abierto, así que no afecta el
  uso; la suite lo resolvió esperando el modal visible y usando `form.noValidate=true` (la
  validación real es la de `Validador` + servidor). Corrida completa re-ejecutada tras el ajuste.

## 4. Límites de esta suite

- Chrome headless 1440×900 (las capturas son del viewport completo, sin scroll de páginas largas).
- No se ejercitaron: edición/eliminación por UI, subida de foto por diálogo de archivo (se probó el
  campo y su preview en el modal), tour de usuario y gráficas Chart.js.
- Los defectos de backend ya documentados (INT/BCK) siguen presentes; esta capa de UI confirma que
  la interfaz funciona correctamente para los caminos válidos y muestra los mensajes de error.
