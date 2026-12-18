# Análisis de defectos (Tema 4)

Fuente única: [`docs/defectos.csv`](defectos.csv). Cada fila es un defecto real encontrado por una prueba
automática durante el mantenimiento del SFE. El script `scripts/metricas.js` lee este archivo en cada
ejecución nocturna y calcula DRE, tasa de escape, reapertura y MTTR (ver [metricas.md](metricas.md)).

## 1. Ciclo de vida usado

```
Detectado (prueba roja) → Clasificado → Asignado a ticket → Corregido (commit fix) → Verificado (prueba verde) → Cerrado
                                                     ↑                                       │
                                                     └──────────── Reabierto ◄───────────────┘ (si vuelve a fallar)
```

- **Detectado**: hora del primer fallo de la prueba (ejecución local o run de GitHub Actions).
- **Resuelto**: hora de la primera ejecución verde con el arreglo.
- **Reabierto**: el mismo defecto vuelve a fallar después de cerrado (no ocurrió en ningún caso).
- **Detecciones**: cuántas veces la prueba lo atrapó antes de corregirse.

## 2. Registro

| ID | Defecto | Clase | Ticket | Prueba que lo detectó | Ambiente |
|----|---------|-------|--------|-----------------------|----------|
| D01 | El login acepta cualquier contraseña | funcional-seguridad | MC-004 | AUT-02 | desarrollo |
| D02 | Fecha de nacimiento vacía rompe el registro de clientes | configuración | MA-002 | CLI-01 | desarrollo |
| D03 | OpenSSL 3 no lee el certificado .pfx | configuración | MA-002 | FAC-01 | desarrollo |
| D04 | Listado de ventas da error 500 sin filtros | funcional | MC-001 | VEN-02 | desarrollo |
| D05 | Archivos sensibles descargables (.env, .sql, .pfx, .git) | seguridad | MPR-001 | SEG-01..08 | desarrollo |
| D06 | VEN-01 inestable | prueba inestable | — | VEN-01 | CI |
| D07 | FAC-01 inestable | prueba inestable | — | FAC-01 | CI |
| D08 | Humo SMK-03 esperaba 404 y Apache da 403 | configuración | — | SMK-03 | QA |
| D09 | info.php publica phpinfo() | seguridad | MPR-001 | SEG-09 | desarrollo |
| D10 | 19 copias manuales de archivos | mantenibilidad | MPR-002 | DUP-01/02 | desarrollo |
| D11 | Reporte de ventas inyectable por SQL y sin sesión | seguridad | MPR-003 | REP-04..06 | desarrollo |
| D12 | Reporte de ventas tarda 5,5 s (p95) | rendimiento | MPR-003 | k6 | desarrollo |
| D14 | Tokens de APIs externas escritos en el código (repo público) | seguridad | MPR-001 | gitleaks, SEG-10 | desarrollo |
| D15 | Copia `ventasBACK.js` que DUP-01 no reconocía | mantenibilidad | MPR-002 | revisión de SEG-10 | desarrollo |
| D16 | Línea base visual generada sin los CDN externos (VIS-02/03 fallan en Actions) | configuracion-entorno | — | VIS-02/03 | ci |
| D13 | FAC-02 inestable: falló 1 vez en 72, pasa aislada (**abierto**) | prueba inestable | — | FAC-02 | desarrollo |

> D13 sigue abierto: en CI el reintento lo marca como *flaky* (M9) y no bloquea; se investiga la espera del aviso SweetAlert.
> Las horas de D09–D12 son aproximadas (sesión de trabajo del 18/12/2026, sin run de CI propio);
> D01–D08 salen de los logs de ejecución y de GitHub Actions.

## 3. Distribución

| Clase | Cantidad | % |
|-------|---------:|--:|
| Seguridad (incluye funcional-seguridad) | 5 | 33 % |
| Configuración de entorno | 3 | 20 % |
| Prueba inestable | 3 | 20 % |
| Mantenibilidad | 2 | 13 % |
| Funcional | 1 | 7 % |
| Rendimiento | 1 | 7 % |

| Ambiente donde se detectó | Cantidad |
|---------------------------|---------:|
| Desarrollo (local) | 12 |
| CI (PR) | 2 |
| QA | 1 |
| Staging / Producción | 0 |

**Lectura (Pareto):** la seguridad y la configuración del entorno suman el 53 % de los defectos. Ambos
vienen del código heredado (validaciones comentadas, archivos de prueba olvidados, consultas
concatenadas) y de la migración a PHP 8.1 / OpenSSL 3 / MariaDB estricto, no del código nuevo.

## 4. Indicadores

| Indicador | Fórmula | Valor |
|-----------|---------|------:|
| DRE (eficiencia de remoción) | defectos antes de Prod / total | 15 / 15 = **100 %** |
| DER (tasa de escape) | defectos en Prod / total | 0 / 15 = **0 %** |
| Tasa de reapertura | reabiertos / cerrados | 0 / 14 = **0 %** |
| MTTR (mediana) | resuelto − detectado | **4,5 min** |
| Densidad de defectos | defectos / KLOC propio | 15 / 21,5 = **0,7** |

Caso a destacar, D08: la prueba de humo detuvo el pipeline 3 veces en QA/Dev (runs #1 a #3) antes
de que llegara a Staging. No es una reapertura: es el mismo defecto aún abierto, y muestra que la
puerta de calidad funciona. Se corrigió en el run #4 (23 min después de la primera detección).

## 5. Causas raíz y plan de mejora

| Causa raíz | Defectos | Acción preventiva | Estado |
|------------|----------|-------------------|--------|
| Código de depuración dejado en producción | D01, D09 | Prueba SEG que lista archivos prohibidos; revisión obligatoria de PR | Hecho |
| Consultas SQL concatenadas | D11 | Sentencias preparadas + REP-05 con carga maliciosa | Hecho en reportes; resto en backlog |
| Secretos de terceros escritos en el código | D14 | gitleaks en cada PR + SEG-10 + `Conexion::secreto()`; rotar los tokens con el proveedor | Hecho (falta rotar con el proveedor) |
| Copias manuales en lugar de control de versiones | D10, D15 | DUP-01/02 falla si aparece una copia | Hecho |
| Cambio de versión de plataforma sin pruebas | D02, D03 | Matriz de regresión antes de cada migración (MA) | Hecho |
| Pruebas con esperas fijas | D06, D07 | Esperas por respuesta de red; reintento 1 en CI y conteo de inestables (M9) | Hecho |
| Supuestos sobre el servidor web en humo | D08 | Humo acepta 403/404 en rutas bloqueadas; correr humo también en Dev | Hecho |
| Falta de índices y datos de volumen | D12 | Semilla de 500 mil ventas + k6 con umbral p95 < 3 s | Hecho |

## 6. Cómo registrar un defecto nuevo

1. Cuando una prueba falla por un defecto real, agregar una fila a `docs/defectos.csv` con la hora del run rojo.
2. Enlazar el ticket (o crear uno) y anotar la prueba que lo detectó.
3. Al ver el run verde, completar `resuelto`. Si vuelve a fallar, poner `reabierto=si` y sumar `detecciones`.
4. El tablero nocturno recalcula los indicadores solo.
