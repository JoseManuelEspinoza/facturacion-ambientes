# Gestión de secretos y auditoría (Grupo 3)

## Qué cambió
| Antes | Ahora |
|---|---|
| Las claves de MariaDB vivían en `/opt/facturacion/.env` de cada servidor | Viven en **AWS SSM Parameter Store** como `SecureString` (cifradas con KMS): `/facturacion/<ambiente>/DB_PASSWORD`, `DB_ROOT_PASSWORD`, `API_CONSULTA_TOKEN`, `API_TIPO_CAMBIO_TOKEN` |
| Cualquiera con acceso al servidor leía las claves de todos los ambientes que conociera | Cada servidor tiene un **rol IAM** que solo puede leer y cambiar **su** ruta (`/facturacion/dev/*` no ve `/facturacion/prod/*`) |
| Nadie sabía quién leyó o cambió una clave | **CloudTrail** registra cada `GetParametersByPath` y `PutParameter` con usuario, hora e IP, en un bucket S3 con validación de integridad |
| Las claves no se cambiaban nunca | `rotar-secreto.yml` (manual o el día 1 de cada mes en QA) |
| Dos tokens de APIs externas escritos en el código (5 lugares) | Se leen con `Conexion::secreto()`; **gitleaks** bloquea cualquier PR que agregue un secreto; SEG-10 lo verifica |

## Cómo funciona
```
terraform apply ──► SSM /facturacion/<amb>/*  (claves aleatorias de 32 caracteres)
                   IAM rol facturacion-<amb>-servidor ──► solo su ruta
                   CloudTrail ──► S3 facturacion-auditoria-<cuenta>

desplegar.sh ──► scripts/secretos.sh ──► aws ssm get-parameters-by-path (con el rol del servidor)
             └─► exporta las claves solo en memoria ──► docker compose up
```
El `.env` del servidor solo guarda datos no secretos (`AMBIENTE`, `APP_PORT`, `SECRETOS=ssm`, `APP_VERSION`).
Servidores sin `SECRETOS=ssm` siguen funcionando con el `.env` de antes (compatibilidad probada).

## Rotación
`bash scripts/rotar-secreto.sh DB_PASSWORD` (o el workflow *rotar-secreto*):
1. genera una clave nueva, 2. `ALTER USER` en MariaDB, 3. `PutParameter` en SSM,
4. recrea solo los contenedores de la app y espera `/salud`, 5. si algo falla, vuelve a la clave anterior.

| Medición (servidor simulado, 18/12/2026) | Resultado |
|---|---|
| Rotar `DB_PASSWORD` | 8 s en total, **1,6 s** sin servicio (la primera versión, que reiniciaba la base, cortaba 7,7 s) |
| Rotar `DB_ROOT_PASSWORD` | 14 s (reinicia la base: hacerlo fuera de horario) |
| Desplegar después de rotar | 0 s sin servicio (blue-green) |
Detalle: `resultados/secretos-simulacro.csv`. En el simulacro `aws` se reemplazó por un simulador local; en AWS lo hace el rol IAM.

## Lo que tienen que hacer ustedes
1. **Rotar con el proveedor** los dos tokens que estaban en el código (api.apifacturacion.com y api.apis.net.pe):
   el repositorio es público y siguen en el historial de Git. Luego guardarlos:
   ```bash
   aws ssm put-parameter --name /facturacion/prod/API_CONSULTA_TOKEN --type SecureString --value '<token nuevo>'
   ```
2. `terraform apply` en `infra/terraform/`. **Atención:** cambia el `user_data`, así que **reemplaza** los 4 servidores (se pierden sus datos; para el curso es lo esperado).
3. Desplegar una vez (push a `develop` y a `main`), luego correr *rotar-secreto* en `qa`.
4. Capturas para el informe:
   - SSM → Parameter Store con los parámetros `SecureString` por ambiente.
   - Desde el servidor de dev: `aws ssm get-parameter --name /facturacion/prod/DB_PASSWORD --with-decryption` → **AccessDenied** (mínimo privilegio).
   - CloudTrail → Event history filtrado por `PutParameter` (la rotación) y `GetParametersByPath` (los despliegues).
   - `cat /opt/facturacion/.env` sin contraseñas.
   - Un PR de prueba con una clave falsa bloqueado por gitleaks.
5. `terraform destroy` al terminar (el bucket de auditoría se borra solo: `force_destroy`).

## Costo
SSM estándar y KMS administrado por AWS: gratis. CloudTrail: el primer trail de eventos de administración es gratis; S3 cuesta centavos.
