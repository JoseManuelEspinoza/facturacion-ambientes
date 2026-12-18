# Plan de rollback de la base de datos

## Principio: la base casi nunca se revierte
Todas las migraciones (`BD/migraciones/00N_*.sql`) son **aditivas y compatibles hacia atrás**:
tablas e índices con `IF NOT EXISTS`, columnas nuevas con valor por defecto, ningún `DROP` ni cambio de tipo.
Por eso la versión anterior de la app funciona con la base nueva y el rollback normal es **solo de la app**.
Ejemplo verificado: con la tabla `feature_flag` ausente o presente, el módulo de cuentas por cobrar funciona (CXC-01 y FLG-01..04).

## Cuándo sí restaurar un backup
- Datos corrompidos o borrados por un defecto (por ejemplo, un UPDATE sin WHERE).
- Una migración falló a mitad de camino y dejó la base inconsistente.
Restaurar **pierde** lo registrado después del backup: antes, exportar los comprobantes emitidos desde esa hora.

## Backups
- Automático: `desplegar.sh` hace `mariadb-dump --single-transaction --routines | gzip` **antes de cada despliegue a Prod**
  en `/opt/facturacion/backups/antes-de-<version>-<fecha>.sql.gz`, y guarda los 10 últimos.
- Manual:
```bash
cd /opt/facturacion
docker compose exec -T db sh -c 'mariadb-dump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines "$MYSQL_DATABASE"' | gzip > backups/manual-$(date +%Y%m%d-%H%M).sql.gz
```

## Procedimiento de restauración (probado)
1. Avisar a los usuarios y apagar la app para que nadie escriba: `docker compose stop app` (o `app_blue app_green proxy`).
2. Restaurar primero en una base temporal y verificar:
```bash
B=backups/antes-de-v12-a1b2c3d-20261218-1530.sql.gz
docker compose exec -T db sh -c 'mariadb -uroot -p"$MYSQL_ROOT_PASSWORD" -e "CREATE DATABASE restauracion"'
gunzip -c "$B" | docker compose exec -T db sh -c 'mariadb -uroot -p"$MYSQL_ROOT_PASSWORD" restauracion'
docker compose exec -T db sh -c 'mariadb -uroot -p"$MYSQL_ROOT_PASSWORD" -e "SELECT COUNT(*) FROM restauracion.venta"'
```
3. Si los conteos son correctos, restaurar sobre la base real (mismo comando con `"$MYSQL_DATABASE"`) y borrar la temporal.
4. Volver a otorgar permisos al usuario de la app: `docker compose exec -T -e DB_APP_PASSWORD="$DB_PASSWORD" db bash /docker-entrypoint-initdb.d/02_usuario_app.sh`.
5. Cargar los secretos (`eval "$(bash scripts/secretos.sh)"`), levantar la app (`docker compose up -d --wait`) y correr la prueba de humo.

## Medición (18/12/2026, base con 500 077 ventas)
| Paso | Tiempo | Resultado |
|---|---:|---|
| Backup comprimido | 1,0 s | 5,8 MB |
| Restauración en base temporal | 13,7 s | venta = 500 077, abono_cuota = 6, feature_flag = 1: igual al origen |

**RPO** (datos que se pueden perder): desde el último backup; antes de cada despliegue es 0.
**RTO** (tiempo para volver): restauración ~14 s + verificación y arranque ≈ 5 min.
