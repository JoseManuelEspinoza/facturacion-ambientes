#!/bin/bash
# ============================================================
# Despliegue BLUE-GREEN (se ejecuta EN EL SERVIDOR, lo llama _desplegar.yml).
# Uso: bash scripts/desplegar-bluegreen.sh <imagen> <version> <ambiente>
#
#  1. (solo prod) backup de la base
#  2. migraciones (compatibles hacia atras: la version vieja sigue funcionando)
#  3. levanta la version nueva en el color INACTIVO, sin trafico
#  4. si /salud del color nuevo NO responde -> se apaga y el usuario nunca lo vio (0 s de caida)
#  5. si responde -> nginx cambia el trafico al color nuevo (reload sin cortar conexiones)
#  6. el color viejo queda encendido: un rollback es solo volver a cambiar el trafico
# ============================================================
set -euo pipefail
IMAGEN="$1"; VERSION="$2"; AMBIENTE="$3"
cd "$(dirname "$0")/.."            # /opt/facturacion
mkdir -p backups nginx-activo

# Fase 5: claves desde SSM Parameter Store (si el .env dice SECRETOS=ssm)
SECRETOS_ENV=$(bash scripts/secretos.sh)   # si SSM falla, el despliegue se detiene aqui
eval "$SECRETOS_ENV"
touch .env

leer() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- || true; }
fijar() {  # fijar CLAVE VALOR en el .env
  grep -vE "^$1=" .env > .env.tmp || true
  printf '%s=%s\n' "$1" "$2" >> .env.tmp
  mv .env.tmp .env && chmod 600 .env
}
log() { echo "$(date '+%F %T') $AMBIENTE $*" >> historial.log; }
apuntar() {  # apuntar <color>: escribe el upstream y recarga nginx
  printf 'set $app_activa app_%s;\n' "$1" > nginx-activo/activo.conf
  if [ -n "$(docker compose ps -q proxy 2>/dev/null)" ]; then
    docker compose exec -T proxy nginx -t -q && docker compose exec -T proxy nginx -s reload
  else
    docker compose up -d --remove-orphans proxy < /dev/null   # 1a vez: reemplaza al servicio "app" unico
  fi
}

ACTIVO=$(sed -n 's/.*app_\(blue\|green\);.*/\1/p' nginx-activo/activo.conf 2>/dev/null || true)
ACTIVO=${ACTIVO:-green}                          # primera vez: se despliega en blue
NUEVO=$([ "$ACTIVO" = blue ] && echo green || echo blue)
NUEVO_MAY=$(echo "$NUEVO" | tr a-z A-Z)
ANTERIOR=$(leer APP_VERSION)
echo "Ambiente: $AMBIENTE | activo: $ACTIVO (${ANTERIOR:-ninguna}) | nueva: $VERSION en $NUEVO"

# Ambos colores necesitan una imagen valida para que compose arranque
[ -z "$(leer APP_IMAGE_BLUE)" ]  && fijar APP_IMAGE_BLUE  "$IMAGEN:$VERSION" && fijar APP_VERSION_BLUE "$VERSION"
[ -z "$(leer APP_IMAGE_GREEN)" ] && fijar APP_IMAGE_GREEN "$IMAGEN:$VERSION" && fijar APP_VERSION_GREEN "$VERSION"

# 1. Backup
if [ "$AMBIENTE" = "prod" ] && [ -n "$(docker compose ps -q db 2>/dev/null)" ]; then
  ARCHIVO="backups/antes-de-${VERSION}-$(date +%Y%m%d-%H%M%S).sql.gz"
  echo "Backup de la base -> $ARCHIVO"
  docker compose exec -T db sh -c 'mariadb-dump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines "$MYSQL_DATABASE"' < /dev/null | gzip > "$ARCHIVO"
  ls -1t backups/*.sql.gz | tail -n +11 | xargs -r rm --
fi

# 2. Imagen + migraciones
docker pull "$IMAGEN:$VERSION" < /dev/null || docker image inspect "$IMAGEN:$VERSION" > /dev/null
docker compose up -d --wait db < /dev/null
for f in BD/migraciones/*.sql; do
  echo "Migracion: $f"
  docker compose exec -T db sh -c 'mariadb -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' < "$f"
done
DBP=${DB_PASSWORD:-$(grep -E '^DB_PASSWORD=' .env | tail -1 | cut -d= -f2-)}
docker compose exec -T -e DB_APP_PASSWORD="$DBP" db bash /docker-entrypoint-initdb.d/02_usuario_app.sh < /dev/null

# 3. Version nueva en el color inactivo (sin trafico)
IMAGEN_PREVIA=$(leer "APP_IMAGE_$NUEVO_MAY"); VERSION_PREVIA=$(leer "APP_VERSION_$NUEVO_MAY")
fijar "APP_IMAGE_$NUEVO_MAY" "$IMAGEN:$VERSION"
fijar "APP_VERSION_$NUEVO_MAY" "$VERSION"
if ! docker compose up -d --wait --wait-timeout 120 "app_$NUEVO" < /dev/null; then
  # 4. Fallo: el trafico nunca salio del color activo
  echo "ERROR: /salud no respondio en $NUEVO con $VERSION. El trafico sigue en $ACTIVO."
  docker compose logs "app_$NUEVO" --tail=80 < /dev/null || true
  docker compose stop "app_$NUEVO" < /dev/null || true
  fijar "APP_IMAGE_$NUEVO_MAY" "$IMAGEN_PREVIA"; fijar "APP_VERSION_$NUEVO_MAY" "$VERSION_PREVIA"
  log "$VERSION FALLO (sin impacto: sigue $ACTIVO ${ANTERIOR:-})"
  exit 1
fi

# 5. Cambio de trafico y verificacion a traves del proxy
apuntar "$NUEVO"
PUERTO=$(leer APP_PORT); PUERTO=${PUERTO:-80}
for _ in $(seq 1 20); do
  if curl -fsS "http://localhost:$PUERTO/salud" 2>/dev/null | grep -q "\"version\":\"$VERSION\""; then
    fijar APP_VERSION "$VERSION"; fijar APP_COLOR_ACTIVO "$NUEVO"
    log "$VERSION OK (blue-green: $ACTIVO -> $NUEVO)"
    echo "Despliegue correcto: $VERSION en $NUEVO."
    [ -n "$(docker compose ps -q "app_$ACTIVO" 2>/dev/null)" ] && echo "$ACTIVO ($ANTERIOR) queda encendido para un rollback inmediato."
    exit 0
  fi
  sleep 1
done

# El proxy no entrego la version nueva: se vuelve al color anterior
echo "ERROR: el proxy no responde con $VERSION. Volviendo a $ACTIVO."
[ -n "$(docker compose ps -q "app_$ACTIVO" 2>/dev/null)" ] && apuntar "$ACTIVO"
log "$ANTERIOR ROLLBACK-AUTOMATICO (blue-green)"
exit 1
