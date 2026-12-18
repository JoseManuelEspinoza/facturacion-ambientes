# Configuración de GitHub: ramas protegidas y aprobaciones

Lo pide la guía de la Unidad IV ("repositorio con ramas protegidas y Environment Protection Rules"). Lo configura el dueño del repositorio. Saca una captura de cada pantalla para el informe.

## 1. Proteger `main` y `develop`
**Settings → Branches → Add branch ruleset** (o *Add classic branch protection rule*), una regla por rama:

| Opción | `main` | `develop` |
|---|---|---|
| Require a pull request before merging | ✅ | ✅ |
| Required approvals | 1 | 1 |
| Dismiss stale approvals when new commits are pushed | ✅ | ✅ |
| Require status checks to pass | ✅ `regresion-pr` | ✅ `regresion-pr` |
| Require branches to be up to date | ✅ | — |
| Block force pushes | ✅ | ✅ |
| Restrict deletions | ✅ | ✅ |
| Do not allow bypassing (incluye administradores) | ✅ | — |

📸 Captura: la lista de reglas con ambas ramas.

## 2. Environments
**Settings → Environments**:

| Environment | Required reviewers | Prevent self-review | Deployment branches |
|---|---|---|---|
| `dev` | — | — | `develop` |
| `qa` | — | — | `main` |
| `staging` | — | — | `main` |
| `prod` | 1 o 2 integrantes (líder y DevOps) | ✅ | `main` |

*Prevent self-review* impide que quien lanzó el despliegue lo apruebe: la separación de funciones que pide la matriz de permisos.

📸 Captura: la pantalla de `prod` con los reviewers y la casilla marcada.

## 3. Matriz de permisos (para el informe)

| Acción | Desarrollador (diseñador) | Tester | Analista | Líder | DevOps |
|---|---|---|---|---|---|
| Push a `feature/*` | ✅ | ✅ | ✅ | ✅ | ✅ |
| Aprobar PR a `develop` | — | ✅ | ✅ | ✅ | ✅ |
| Aprobar PR a `main` | — | ✅ | — | ✅ | — |
| Desplegar a Dev / QA / Staging | automático | automático | automático | automático | automático |
| Aprobar despliegue a Prod | — | — | — | ✅ | ✅ (si no lanzó el cambio) |
| Rollback manual | — | — | — | ✅ | ✅ |
| Secretos de environments | — | — | — | — | ✅ |
| `terraform apply / destroy` | — | — | — | — | ✅ |
