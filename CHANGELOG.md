# Registro de cambios

Formato: [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) · Versionado: [SemVer 2.0.0](https://semver.org/lang/es/).
Desde v1.1.0 este archivo lo actualiza **release-please** a partir de los Conventional Commits
(ver [docs/versionado.md](docs/versionado.md)). Las notas para usuarios están en [docs/release-notes/](docs/release-notes/).

## [1.1.0](https://github.com/JoseManuelEspinoza/facturacion-ambientes/compare/facturacion-sfe-v1.0.0...facturacion-sfe-v1.1.0) (2026-12-18)


### Nuevas funcionalidades (perfectivo / aditivo)

* **calidad:** registro de defectos, metricas automaticas y tablero en CI ([29cdf56](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/29cdf56a549dab801762e0de85016cc131ca1d64))
* **despliegue:** blue-green sin corte, SemVer con release-please y runbooks de operacion ([634942a](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/634942af7b4440c5ff6989ad3d527e77d3b2b989))
* feature flag, blue-green, SemVer y runbooks ([0e7a6dd](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/0e7a6dd196a792df1e1a4499c008c8adc4164447))
* **flags:** interruptor para encender o apagar cuentas por cobrar sin redesplegar ([e70741e](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/e70741e035fdb713c328b136e2ccee9a31574b75))
* **MP-003:** filtro por vendedor y exportación .xlsx ([ab879d3](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/ab879d3e00e04b53087056595bda400236d29670))
* **secretos:** claves en SSM por ambiente, rotacion, CloudTrail y gitleaks ([f4a817f](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/f4a817f80be92ca7c7db373f1ac9fc11bb59edb1))
* versión 1.1.0 (MC-002, MP-003, MPR-002, MPR-003, flags, blue-green, secretos) ([c16307b](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/c16307b74a357d41fefc985e438c18d6ee9656ff))


### Correcciones (correctivo / adaptativo)

* **ci:** reporte de la regresión visual en carpeta propia ([e42c66b](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/e42c66b22770ecf06f0dc3b0e11dff0239836f59))
* **ci:** reporte de la regresión visual en carpeta propia (develop → main) ([d2318d7](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/d2318d75a185d0f2fc7a06ef64a33c107b27a469))
* **ci:** reporte HTML de la regresión visual en carpeta propia ([0a3343d](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/0a3343d527ac7026af04911a50ec3cf2afaa8aef))
* **MC-002:** aviso de comprobantes pendientes y reenvío masivo ([2b9f366](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/2b9f366a0c52a148b61186254fa36845184f4beb))
* **pruebas:** regresión visual independiente de CDN externos ([14efc82](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/14efc82da82bfcffc69357f8aadf0b092301b9ab))
* regresión visual independiente de CDN externos ([8d59deb](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/8d59deb11c8829cdd56d3e711274e06db83f8dfb))
* regresión visual independiente de CDN externos (develop → main) ([ac48ea0](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/ac48ea02a3330e9cfa0f410e121fade96f95694e))


### Rendimiento (preventivo)

* **MPR-003:** índices y consultas preparadas en el reporte ([4e9b843](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/4e9b843b37d4afd33a3f2aa0e8d858f3145f18c4))


### Refactorización (preventivo)

* **MPR-002:** eliminar 19 copias manuales ([62d509c](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/62d509ca7b18882f5ff157bf1d07925068957218))


### Pruebas

* aceptación BDD, regresión visual, defectos y métricas ([d45670f](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/d45670f68fb037e7f95be1242008b79c051996e4))
* **aceptacion:** criterios en Gherkin para MAD-001 y MP-001 con playwright-bdd ([986aa44](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/986aa447b6fe0f4cd306f22c844d132761c3c43e))
* **visual:** regresion visual de login, venta y modal de producto ([36298a6](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/36298a6e2817bd265f19dc37749be261377ea29a))


### Documentación

* **adopcion:** ajustar la guia a los textos reales de las pantallas ([b79f5c6](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/b79f5c6819e299484363ed5881bb925943c7ed8f))
* **adopcion:** kit ADKAR de la version 1.1.0 y metricas de adopcion ([a6728ec](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/a6728ec594a49edb0579fc9fec82c8fe9ed963ff))
* **adopcion:** nombre real del boton Registrar abono ([34fd39c](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/34fd39c1f634cafd063437b6f120048df6e9e028))
* agregar README.md con documentacion del proyecto ([8a9b98b](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/8a9b98b094f65e15334a112c5ee6e87273555e2c))
* base coherente del proyecto final ([df27c22](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/df27c22c5abdc78ce8dd4cc0d939d98773e48b80))
* base coherente del proyecto final (README, fichas de tickets, trazabilidad) ([6dea514](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/6dea514e8686aceb7c174543cddeab66c53208a3))
* kit de adopción ADKAR de la versión 1.1.0 ([baf03ab](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/baf03ab4d30a57882e55208a68845c257f2f3c7c))
* **metricas:** registra D16 y actualiza el tablero con 16 defectos ([77f4427](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/77f4427b588ec1fdd796a6510e73ce4ca3497365))
* nombre real del boton Reenviar todos ([1dd6dd3](https://github.com/JoseManuelEspinoza/facturacion-ambientes/commit/1dd6dd39fb63540f7f07dd2112adcf8ee1fd2d9f))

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
