#!/bin/bash
# ============================================================
# Se ejecuta EN EL SERVIDOR (lo llama GitHub Actions por SSH).
# Uso: bash scripts/desplegar.sh <imagen> <version> <ambiente>
#   ej: bash scripts/desplegar.sh ghcr.io/eliluxurious/facturaci-n v12-a1b2c3d prod
# Pasos:
#  1. (solo prod) backup de la base con mysqldump
#  2. descarga la imagen de esa version
#  3. levanta la base y aplica las migraciones (compatibles hacia atras)
#  4. levanta la app nueva y espera a que /salud diga "ok"
#  5. si /salud falla -> vuelve SOLA a la version anterior (rollback)
# ============================================================
set -euo pipefail
IMAGEN="$1"; VERSION="$2"; AMBIENTE="$3"
cd "$(dirname "$0")/.."            # /opt/facturacion
mkdir -p backups

# Fase 5: claves desde SSM Parameter Store (si el .env dice SECRETOS=ssm)
SECRETOS_ENV=$(bash scripts/secretos.sh)   # si SSM falla, el despliegue se detiene aqui
eval "$SECRETOS_ENV"

ANTERIOR=$(grep -E '^APP_VERSION=' .env | tail -1 | cut -d= -f2 || true)
echo "Ambiente: $AMBIENTE | version actual: ${ANTERIOR:-ninguna} | nueva: $VERSION"

# Escribe en el .env la imagen y la version que deben correr
fijar_version() {
  grep -vE '^(APP_IMAGE|APP_VERSION)=' .env > .env.tmp || true
  printf 'APP_IMAGE=%s:%s\nAPP_VERSION=%s\n' "$IMAGEN" "$1" "$1" >> .env.tmp
  mv .env.tmp .env && chmod 600 .env
}

# 1. Backup antes de tocar Prod
if [ "$AMBIENTE" = "prod" ] && [ -n "$(docker compose ps -q db 2>/dev/null)" ]; then
  ARCHIVO="backups/antes-de-${VERSION}-$(date +%Y%m%d-%H%M%S).sql.gz"
  echo "Backup de la base -> $ARCHIVO"
  docker compose exec -T db sh -c 'mariadb-dump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines "$MYSQL_DATABASE"' < /dev/null | gzip > "$ARCHIVO"
  ls -1t backups/*.sql.gz | tail -n +11 | xargs -r rm --   # guarda los 10 ultimos
fi

# 2. Descargar la imagen
docker pull "$IMAGEN:$VERSION" < /dev/null || docker image inspect "$IMAGEN:$VERSION" > /dev/null  # (imagen local en simulacros)

# 3. Base de datos + migraciones (todas usan IF NOT EXISTS: se pueden repetir)
fijar_version "$VERSION"
docker compose up -d --wait db < /dev/null
for f in BD/migraciones/*.sql; do
  echo "Migracion: $f"
  docker compose exec -T db sh -c 'mariadb -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' < "$f"
done
DBP=${DB_PASSWORD:-$(grep -E '^DB_PASSWORD=' .env | tail -1 | cut -d= -f2-)}
docker compose exec -T -e DB_APP_PASSWORD="$DBP" db bash /docker-entrypoint-initdb.d/02_usuario_app.sh < /dev/null

# 4. App nueva + health check
if docker compose up -d --wait --wait-timeout 120 app < /dev/null; then
  echo "$(date '+%F %T') $AMBIENTE $VERSION OK" >> historial.log
  docker image prune -af --filter "until=168h" < /dev/null > /dev/null || true
  echo "Despliegue correcto: $VERSION"
  exit 0
fi

# 5. Rollback automatico
echo "ERROR: /salud no respondio con la version $VERSION"
docker compose logs app --tail=80 < /dev/null || true
echo "$(date '+%F %T') $AMBIENTE $VERSION FALLO" >> historial.log
if [ -n "$ANTERIOR" ] && [ "$ANTERIOR" != "$VERSION" ]; then
  echo "Volviendo a la version anterior: $ANTERIOR"
  fijar_version "$ANTERIOR"
  docker compose up -d --wait --wait-timeout 120 app < /dev/null
  echo "$(date '+%F %T') $AMBIENTE $ANTERIOR ROLLBACK-AUTOMATICO" >> historial.log
fi
exit 1
