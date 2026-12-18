# Versionado y liberaciones (Grupo 4)

## Dos identificadores para cada imagen

| Identificador | Ejemplo | Quién lo pone | Para qué sirve |
|---|---|---|---|
| Versión de despliegue | `v12-a1b2c3d` | pipeline (`run_number` + commit) | Identifica **exactamente** la imagen; la usan `desplegar.sh`, `/salud`, el rollback y `historial.log` |
| Versión semántica | `1.1.0` | release-please (`version.txt`) | Comunica **qué tipo de cambio** es; va en el CHANGELOG, el tag Git `v1.1.0`, el GitHub Release y la etiqueta de la imagen en `main` |

La misma imagen de `main` queda publicada como `ghcr.io/<repo>:v12-a1b2c3d`, `:main` y `:1.1.0`.

## Regla SemVer aplicada al mantenimiento (ISO/IEC 14764)

| Tipo de ticket | Commit (Conventional Commits) | Efecto en la versión |
|---|---|---|
| Correctivo (MC) | `fix(MC-002): ...` | PATCH 1.0.**1** |
| Adaptativo (MA) | `fix(MA-002): ...` o `build: ...` | PATCH |
| Perfectivo (MP) | `feat(MP-003): ...` | MINOR 1.**1**.0 |
| Aditivo (MAD) | `feat(MAD-001): ...` | MINOR |
| Preventivo (MPR) | `perf(MPR-003)`, `refactor(MPR-002)`, `security(MPR-001)` | PATCH |
| Cambio incompatible (BD o API no compatible hacia atrás) | `feat!: ...` o pie `BREAKING CHANGE:` | MAJOR **2**.0.0 |

Como todas las migraciones son compatibles hacia atrás (`IF NOT EXISTS`, columnas nuevas con valor por defecto),
hasta hoy no hubo ningún cambio MAJOR. Esa regla es la que permite el rollback de la app sin tocar la base.

## Flujo

1. Cada PR a `develop` tiene un título con formato Conventional Commits (lo valida `convenciones.yml`) y se fusiona con **Squash and merge**.
2. Al llegar a `main`, `release.yml` (release-please) abre o actualiza el PR `chore(main): release x.y.z` con el CHANGELOG.
3. Al fusionar ese PR se crean el tag `vX.Y.Z` y el GitHub Release; el pipeline etiqueta la imagen con esa versión.
4. Las notas para el usuario final se escriben en `docs/release-notes/vX.Y.Z.md` (lenguaje no técnico).

## Historial

| Versión | Fecha | Imagen en Prod | Contenido |
|---|---|---|---|
| 1.0.0 | 11/12/2026 | `v5-97732ae` | MC-001, MC-004, MA-002, MP-001, MPR-001, MAD-001 y pipeline de 4 ambientes |
| 1.1.0 | pendiente de liberar | — | MC-002, MP-003, MPR-002, MPR-003, interruptores de funcionalidad, blue-green, aceptación BDD, regresión visual y métricas. Ver [release-notes/v1.1.0.md](release-notes/v1.1.0.md) |

Configuración: `release-please-config.json`, `.release-please-manifest.json`, `version.txt`, `.github/workflows/release.yml`.
En GitHub hay que activar *Settings → Actions → General → Allow GitHub Actions to create and approve pull requests*.
