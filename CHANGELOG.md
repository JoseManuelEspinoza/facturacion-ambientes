# Registro de cambios

Formato: [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) · Versionado: [SemVer 2.0.0](https://semver.org/lang/es/).
Desde v1.1.0 este archivo lo actualiza **release-please** a partir de los Conventional Commits
(ver [docs/versionado.md](docs/versionado.md)). Las notas para usuarios están en [docs/release-notes/](docs/release-notes/).

## [1.0.0] - 2026-12-11

Primera versión bajo control de versiones formal, desplegada en Producción como imagen `v5-97732ae`.

### Correcciones
- **MC-001** El listado de ventas ya no responde error 500 sin filtros.
- **MC-004** El inicio de sesión vuelve a validar la contraseña.
- **MA-002** Migración a PHP 8.1, MariaDB 10.6 y OpenSSL 3 (certificado .pfx y fechas vacías).

### Nuevas funcionalidades
- **MP-001** Alerta de stock mínimo en el inicio y en productos.
- **MAD-001** Módulo de cuentas por cobrar (cuotas, abonos y vencimientos).

### Seguridad
- **MPR-001** Credenciales fuera del código (`.env`), usuario de base con privilegios mínimos y bloqueo de archivos sensibles.

### Pipeline
- Regresión automática en cada PR y nocturna; pipeline Dev → QA → Staging → Prod con aprobación y rollback automático.
