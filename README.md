# Sistema de Facturación Electrónica (SFE): proyecto de Mantenimiento de Software

Repositorio del proyecto del curso **Mantenimiento de Software (IS0401005)**, UNAS 2026-II, docente Mg. Alberto Lucio Acevedo Aliaga.
Aplica el ciclo completo de mantenimiento (ISO/IEC/IEEE 14764) sobre un sistema PHP real de facturación electrónica SUNAT: gestión de solicitudes, implementación, pruebas de regresión, despliegue controlado en 4 ambientes y liberación.

**Integrantes:**

| Integrante | Rol |
|---|---|
| Espíritu Villar, Tevis | Líder del proyecto |
| Hurtado Milian, Jean Harley | Analista de requisitos |
| Echevarria Espinoza, Manuel | Diseñador del sistema |
| Gonzales Castro, Elia Rocelin | Tester |
| Pizarro Salome, José Fernando | Documentador / DevOps |

> La descripción funcional original del sistema (módulos, flujo SUNAT, estructura) está en [docs/sistema-original.md](docs/sistema-original.md).

---

## Arquitectura actual

| Capa | Tecnología |
|---|---|
| Aplicación | PHP 8.1 + Apache (MVC: `Controladores/`, `Modelos/`, `vistas/`), AdminLTE / Bootstrap 3 / jQuery |
| Base de datos | MariaDB 10.6 (modo estricto) con migraciones aditivas en `BD/migraciones/` |
| Firma digital | OpenSSL 3 con proveedor legacy (`docker/openssl-legacy.cnf`) |
| Contenedores | Docker + Docker Compose (desarrollo: `docker-compose.yml`; servidores: `docker-compose.deploy.yml`) |
| Pruebas | Playwright 1.63 (regresión E2E, humo después de cada despliegue) |
| CI/CD | GitHub Actions + GitHub Container Registry (GHCR) + GitHub Environments |
| Infraestructura | Terraform: 4 instancias EC2 t3.micro idénticas (Dev, QA, Staging, Prod) |

```
feature/*  ──PR──►  develop ──push──► [regresión crítica] ─► [imagen vN-sha] ─► DEV
develop    ──PR──►  main    ──push──► [regresión completa] ─► [imagen vN-sha] ─► QA ─► STAGING ─► (aprobación) ─► PROD
                                                               una sola imagen, promovida sin recompilar
Cada despliegue: backup (Prod) → migraciones → compose up → /salud → humo Playwright → rollback automático si falla
```

## Cómo ejecutarlo en local

```bash
cp .env.example .env          # y cambia las claves
docker compose up -d --build  # app en http://localhost:8080 (usuario demo / 123456)
npm ci && npx playwright install --with-deps chromium
npm test                      # suite completa de regresión
npm run test:critico          # solo pruebas @critico
npx playwright test --project=smoke   # humo (lo que corre después de cada despliegue)
npx playwright test --project=visual  # regresión visual (capturas de referencia)
npm run test:aceptacion               # pruebas de aceptación en Gherkin (features/)
node scripts/metricas.js              # tablero de métricas en reporte-metricas/
```

## Mapa del repositorio

| Carpeta / archivo | Contenido |
|---|---|
| `tests/` | Suite Playwright: un archivo por módulo; las pruebas de cada ticket llevan su etiqueta (`@MC-001`, `@MP-001`, ...). Ver [tests/README.md](tests/README.md) |
| `.github/workflows/` | `pipeline.yml` (promoción entre ambientes), `_desplegar.yml` (despliegue reutilizable), `regresion.yml` (PR y nocturna), `rollback.yml` (manual) |
| `scripts/desplegar.sh` | Lo que corre en cada servidor: backup, migraciones, health check y rollback automático |
| `scripts/desplegar-bluegreen.sh`, `docker-compose.bluegreen.yml` | Despliegue sin corte (blue-green con Nginx) para Prod |
| `scripts/medir-inactividad.sh` | Mide los segundos sin servicio durante un despliegue |
| `infra/terraform/` | Los 4 servidores como código y la carga de secretos a GitHub |
| `salud.php` | Health check `/salud` (versión desplegada y estado de la base) |
| `BD/migraciones/` | Cambios de esquema compatibles hacia atrás (004: interruptores de funcionalidad) |
| `perf/` | Siembra de datos y prueba de carga k6 de los reportes (MPR-003) |
| `resultados/` | Mediciones: estrategias de regresión, mutantes, carga k6, regresión visual y tablero de métricas |
| `docs/tickets/` | Ficha de cierre de cada ticket de mantenimiento |
| `docs/trazabilidad.md` | Requisito → código → prueba → versión |
| `docs/configuracion-github.md` | Ramas protegidas, environments y aprobaciones |
| `docs/runbook-despliegue.md`, `docs/runbook-contingencia.md`, `docs/plan-rollback-bd.md` | Procedimientos de operación: paso a Prod, contingencia y restauración de la base |
| `docs/secretos.md`, `scripts/secretos.sh`, `scripts/rotar-secreto.sh`, `.gitleaks.toml` | Secretos en SSM por ambiente, rotación, auditoría con CloudTrail y detección de secretos en cada PR |
| `docs/versionado.md`, `CHANGELOG.md`, `docs/release-notes/` | SemVer con Conventional Commits y release-please; notas de versión para usuarios |
| `features/` | Criterios de aceptación en Gherkin (español) ejecutados con playwright-bdd. Ver [docs/aceptacion.md](docs/aceptacion.md) |
| `scripts/metricas.js` | Recolecta las métricas de calidad y arma el tablero (corre en la regresión nocturna) |
| `docs/defectos.csv`, `docs/defectos.md` | Registro y análisis de defectos (DRE, escape, reapertura, causas raíz) |
| `docs/metricas.md` | Definición, umbrales y acciones de cada métrica de calidad |
| `docs/adopcion/` | Kit de gestión del cambio (ADKAR): plan, comunicado, guía rápida, guion del video y métricas de adopción |
| `docs/tutoriales/` | Tutoriales paso a paso: Playwright, GitHub Actions y Terraform |

## Estado de los tickets

| Estado | Tickets |
|---|---|
| Cerrados | MC-001, MC-002, MC-004, MA-002, MP-001, MP-003, MPR-001, MPR-002, MPR-003, MAD-001 |
| Diferidos (justificados) | MC-003, MA-001, MA-003, MP-002, MAD-002, MAD-003 |

Detalle en [docs/tickets/README.md](docs/tickets/README.md).

## Seguridad

- Las credenciales viven en `.env` (no versionado) y en los secretos de cada GitHub Environment. Nunca en el código (prueba SEG-08).
- Apache bloquea `.env`, `.git`, respaldos `.sql`, certificados y carpetas internas (pruebas SEG-01 a SEG-09).
- Cada ambiente tiene su propia llave de despliegue. Sus contraseñas están en AWS SSM Parameter Store, solo las lee el rol IAM de ese servidor, se rotan con `rotar-secreto.yml` y CloudTrail audita cada acceso ([docs/secretos.md](docs/secretos.md)).
- gitleaks revisa cada PR; SEG-10 impide tokens de APIs escritos en el código.
