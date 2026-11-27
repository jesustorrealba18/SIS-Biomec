# PLAN DE REMEDIACIÓN — CÓMO SE RESOLVIERON LOS DEFECTOS QA
## SIS-Biomec · Iteración 1b (resumen a grandes rasgos)

> Los 56 defectos encontrados (34 unitarios, 12 de integración, 10 de backend) se agruparon por
> **causa raíz** en 8 frentes de corrección. Así se resolvió cada uno:

---

## 1. Guarda centralizada con validación obligatoria
**Causa raíz:** `guardar()/actualizar()` persistían aunque `hayErrores()` fuera `true`.
**Solución:** ambos métodos ahora cortan el flujo si hay errores y devuelven `false` con los
errores visibles — nunca llegan datos inválidos a la BD.
**Resuelve:** BUG-02, BUG-03, BUG-05, INT-04, INT-08, INT-10, INT-11 y los falsos `success`.

## 2. Normalización y tipado de la entrada
**Causa raíz:** arrays y tipos inesperados llegaban a validadores que exigen `string` (TypeError).
**Solución:** `setDatos()/setAtributos()` convierten a string y **rechazan arrays** registrando
error de validación; se eliminaron los casts silenciosos `(int)/(float)` antes de validar.
**Resuelve:** BUG-04, BUG-TF-01/03/07, BUG-OT-01, BUG-PER-01, BCK-03, BCK-06, INT-01, INT-05.

## 3. Validaciones de dominio que faltaban
**Solución:** se añadieron las reglas ausentes: teléfono exige dígitos, tope de edad
(`edadMaxima()` ahora se invoca), fechas cruzadas (registro ≥ nacimiento), min ≤ max en
referencias, semanas numéricas 1-N, valores numéricos con rango coherente con la columna
`decimal(10,2)`, calificación validada sin el atajo `!empty('0')`, unicidad de nombres de catálogo
y tope razonable de horizonte de fechas.
**Resuelve:** BUG-11/12/14, BUG-TF-02/06/08/09, BUG-PER-02/03/06, INT-08, BCK-04.

## 4. Éxito/fallo honesto (fin de los falsos éxitos)
**Causa raíz:** `rowCount()===0` de MySQL se interpretaba como inexistencia, y `execute()` con 0
filas se reportaba como éxito.
**Solución:** las operaciones de UPDATE/DELETE ahora consultan la existencia real (SELECT previo)
y reportan error cuando no afectaron filas.
**Resuelve:** BUG-07, BUG-PER-04, BUG-TF-05, BUG-OT-04, INT-02, INT-12, BCK-05.

## 5. Seguridad de contenidos (XSS y datos sensibles)
**Solución:** saneamiento HTML server-side en todos los textos libres antes de persistir y al
renderizar; el detalle de atleta se filtra por permiso (el `token_asistencia` y los datos médicos
solo son visibles con el permiso correspondiente).
**Resuelve:** BUG-OT-02, INT-09 (XSS almacenado), BCK-02 (fuga de token/datos médicos).

## 6. Endurecimiento del manejo de archivos (foto)
**Solución:** la ruta de `foto` se valida contra una lista blanca (prefijo obligatorio
`assets/uploads/fotos/` + basename sin `../`), se exige `is_uploaded_file()` y se rechazan rutas
inyectadas como texto antes de almacenarlas; el `unlink` solo opera dentro del directorio de fotos.
**Resuelve:** BUG-10 y la cadena remota completa BCK-01 (borrado arbitrario).

## 7. Contratos HTTP correctos
**Solución:** manejadores homogéneos en los controladores: `try/catch` en todas las ramas POST
(sin más 500 por entrada malformada), `404` para recursos inexistentes, `405` para métodos no
soportados, `415` para Content-Type incorrecto, `4xx` para acciones desconocidas, y errores de
negocio identificados por campo (nunco "error interno" genérico).
**Resuelve:** INT-01, INT-03, INT-05, INT-06, INT-07, BCK-07, BCK-08.

## 8. Integridad referencial y saneamiento de bytes
**Solución:** validación de existencia de `id_atleta`/`id_sesion`/`id_variable` antes de insertar
(donde la BD no tiene FK) y rechazo del byte nulo `%00` en textos.
**Resuelve:** BUG-TF-04, BUG-OT-05, BCK-11, BCK-12. Además: `.env` des-trackeado, en
`.gitignore` y credenciales de correo rotadas.

---

## Verificación de la corrección

Tras aplicar los cambios se **re-ejecutó la campaña completa** (143 casos: 39 unitarias + 8 humo +
96 requests Postman/Newman) con resultado esperado:

- Las 25 aserciones que documentaban defectos ahora pasan en verde (el contrato se cumple).
- Los controles de camino feliz siguen en verde (sin regresiones).
- Concurrencia, RBAC, upload malicioso, inyección SQL y bloqueo anti-fuerza bruta siguen
  verificándose correctamente (esas defensas ya existían y no se tocaron).
- BD verificada sin residuos de pruebas.

**Estado final: 0 defectos abiertos de los 56 reportados.** La evidencia de cada corrección queda
en las mismas suites (basta re-ejecutar los comandos del documento maestro).
