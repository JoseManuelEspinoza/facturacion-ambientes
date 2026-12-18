# Matriz de trazabilidad

Une cada ticket de mantenimiento con el código que lo resuelve, las pruebas que lo verifican y la versión en que llegó a producción. Las pruebas se filtran por etiqueta: `npx playwright test --grep @MP-001`.

| Ticket | Tipo | Requisitos | Archivos | Pruebas (etiqueta) | Resultado sin corrección → con corrección | Versión en Prod |
|---|---|---|---|---|---|---|
| MC-001 | Correctivo | RF01-RF03, RNF02 | `vistas/tables/dataTables.php` | VEN-02, VEN-03 (`@MC-001`) | VEN-02 falla (HTTP 500) → pasa | v5-97732ae |
| MC-004 | Correctivo | RF01-RF02 | `Controladores/ControladorUsuarios.php` | AUT-02, AUT-03 | AUT-02 falla (entra con cualquier clave) → pasa | v5-97732ae |
| MA-002 | Adaptativo | Migración PHP 8.1 / MariaDB 10.6 / OpenSSL 3 | `Modelos/ModeloClientes.php`, `Dockerfile`, `docker/openssl-legacy.cnf` | CLI-01, FAC-01, BOL-01 | CLI-01 falla (Incorrect date value) → pasa | v5-97732ae |
| MP-001 | Perfectivo | RF01-RF04 | migración 001, `ControladorProductos.php`, `ModeloProductos.php`, `inicio.php`, `productos.php` | STK-01..05 (`@MP-001`) | 5 fallan → 5 pasan | v5-97732ae |
| MPR-001 | Preventivo | RF01-RF03 | `Conect/Conexion.php`, `.htaccess`, `.env.example`, `docker/db/02_usuario_app.sh` | SEG-01..09 (`@MPR-001`) + 6 mutantes | 6 fallan → todas pasan; 6/6 mutantes detectados | v5-97732ae (SEG-09: siguiente) |
| MPR-002 | Preventivo | Control de versiones formal | `.github/workflows/*`; 19 copias manuales eliminadas | DUP-01, DUP-02 (`@MPR-002`) + pipeline | 2 fallan → 2 pasan | pipeline desde v2; limpieza en la siguiente versión |
| MAD-001 | Aditivo | RF01-RF05 | migración 002, `ControladorCuentasCobrar.php`, `ModeloCuentasCobrar.php`, `cuentas-por-cobrar.php`, `cuentas-cobrar.js`, `menu.php` | CXC-01..06 (`@MAD-001`) | 6 fallan → 6 pasan | v5-97732ae |
| MC-002 | Correctivo | RF01-RF02, RNF01 | `ModeloVentas.php`, `ControladorVentas.php`, `envio-sunat.ajax.php`, `inicio.php`, `pendientes-sunat.js` | SUN-01..03 (`@MC-002`) | 3 fallan → 3 pasan | siguiente versión |
| MP-003 | Perfectivo | RF01-RF04, RNF02-03 | `reporte-ventas.php`, `reportes.js`, `dataTablesReportes.php`, `ModeloReportes.php`, `ExportadorXlsx.php`, `reporte-ventas-xlsx.php` | REP-01..03 (`@MP-003`) | 3 fallan → 3 pasan | siguiente versión |
| MPR-003 | Preventivo | RF01-RF03, RNF01 | migración 003, `dataTablesReportes.php` | k6 `perf/reportes.k6.js`; REP-04..06 (`@MPR-003`) | p95 listado 5 484 → 1 337 ms (500 mil ventas); REP-04..06 fallan → pasan | siguiente versión |

**Regresión general sin ticket** (protege lo que no cambió): NAV-01/02 (25 rutas del menú), FAC-01/02, BOL-01, PRO-01, VEN-01/04, AUT-01/04. En la evidencia sin corrección (06/11/2026) pasaron 32 de 32: ningún cambio rompió funcionalidad existente.

**Después de cada despliegue:** SMK-01..03 en cada ambiente (`/salud`, login, `.env` bloqueado).

Fuente de los resultados "sin corrección": rama `evidencia-sin-fix` (56 ejecutadas, 36 pasaron, 20 fallaron), detalle en el informe del Tema 1.

**Aceptación del usuario (Gherkin):** MAD-001 → `features/cuentas-por-cobrar.feature` (5 escenarios), MP-001 → `features/alerta-stock.feature` (3 escenarios). Detalle y acta en [aceptacion.md](aceptacion.md).

**Regresión visual:** VIS-01..03 (login, formulario de venta, modal de producto) protegen la interfaz de cambios de estilo no intencionales.

**Defectos y métricas:** cada defecto encontrado por estas pruebas está en [defectos.csv](defectos.csv) y se analiza en [defectos.md](defectos.md); los indicadores se explican en [metricas.md](metricas.md).
