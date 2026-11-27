# INFORME DEL PIPELINE — SIS-Biomec QA

- **Fecha:** 2026-11-27 03:40:22
- **Motor:** Jenkins (7 jobs freestyle XML encadenados, workspace C:\xampp\htdocs\SIS-Biomec)
- **Politica:** reportar todo (el pipeline no se detiene ante fallos; los documenta)
- **Duracion total:** 110.3 s
- **Resultado global:** INESTABLE_DEFECTOS_DOCUMENTADOS

| Stage | Estado | Duracion (s) |
|---|---|---|
| 00 Setup | SUCCESS | 0.4 |
| 01 Unitarias | WITH_FINDINGS | 1.5 |
| 02 Humo | SUCCESS | 1.5 |
| 03 Integracion | WITH_FINDINGS | 20.4 |
| 04 UI | SUCCESS | 31 |
| 05 Limpieza | SUCCESS | 0.3 |
| 06 Reporte | SUCCESS | 0.2 |

| Suite | Pruebas | Fallos | Errores |
|---|---|---|---|
| unitarias-atleta (stage 01) | 14 | 13 | 0 |
| unitarias-testfisico (stage 01) | 10 | 9 | 0 |
| unitarias-observaciones (stage 01) | 7 | 6 | 0 |
| unitarias-periodizacion (stage 01) | 8 | 6 | 0 |
| humo (stage 02) | 8 | 0 | 0 |
| integracion-postman (stage 03) | 50 | 13 | 0 |
| backend-estricto-postman (stage 03) | 43 | 13 | 0 |
| ui-selenium (stage 04) | 17 | 0 | 0 |

**Totales:** 157 pruebas · 60 fallos · 0 errores · 0 omitidos.

Nota: los fallos corresponden a los defectos documentados de la iteracion QA (34 unitarios + 13+13 aserciones newman); ver docs/qa-evidencia/*.
