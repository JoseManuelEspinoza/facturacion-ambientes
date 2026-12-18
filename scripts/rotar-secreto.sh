#!/bin/bash
# ============================================================
# Fase 5 (Grupo 3): ROTACION DE UNA CLAVE DE LA BASE (se ejecuta EN EL SERVIDOR).
# Uso: bash scripts/rotar-secreto.sh DB_PASSWORD|DB_ROOT_PASSWORD
#
#  1. genera una clave nueva aleatoria
#  2. la cambia en MariaDB (ALTER USER)
#  3. la guarda en SSM Parameter Store (o en el .env en servidores antiguos)
#  4. recrea los contenedores con la clave nueva y espera /salud
#  5. si algo falla, vuelve a la clave anterior
# Las claves nunca se imprimen; historial.log solo registra la fecha y el resultado.
# ============================================================
set -euo pipefail
CLAVE="${1:?Uso: rotar-secreto.sh DB_PASSWORD|DB_ROOT_PASSWORD}"
case "$CLAVE" in DB_PASSWORD|DB_ROOT_PASSWORD) ;; *) echo "Clave no soportada: $CLAVE"; exit 2;; esac
cd "$(dirname "$0")/.."
valor() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- || true; }
AMBIENTE=$(valor AMBIENTE); DB_USER_APP=$(valor DB_USER); DB_USER_APP=${DB_USER_APP:-facturacion_app}
SECRETOS_ENV=$(bash scripts/secretos.sh); eval "$SECRETOS_ENV"
ANTERIOR="${!CLAVE:?No se encontro la clave actual de $CLAVE}"
NUEVA=$(openssl rand -hex 24)

sql_root() {  # ejecuta SQL como root con la clave root que se le pase
  docker compose exec -T -e MYSQL_PWD="$1" db mariadb -uroot -e "$2" < /dev/null
}
cambiar_en_bd() {  # cambiar_en_bd <clave>
  if [ "$CLAVE" = DB_PASSWORD ]; then
    sql_root "$DB_ROOT_PASSWORD" "ALTER USER '$DB_USER_APP'@'%' IDENTIFIED BY '$1'"
  else
    sql_root "$DB_ROOT_PASSWORD" "ALTER USER 'root'@'%' IDENTIFIED BY '$1'; ALTER USER 'root'@'localhost' IDENTIFIED BY '$1'"
    DB_ROOT_PASSWORD="$1"
  fi
}
guardar() {  # guardar <clave>
  if [ "$(valor SECRETOS)" = "ssm" ]; then
    REGION=$(valor AWS_REGION)
    aws ssm put-parameter --region "${REGION:-us-east-1}" --name "/facturacion/$AMBIENTE/$CLAVE" \
      --type SecureString --value "$1" --overwrite > /dev/null
  else
    grep -vE "^$CLAVE=" .env > .env.tmp; printf '%s=%s\n' "$CLAVE" "$1" >> .env.tmp
    mv .env.tmp .env && chmod 600 .env
  fi
  export "$CLAVE=$1"
}
recrear() {
  if [ "$CLAVE" = DB_PASSWORD ]; then
    # Solo las apps que estan corriendo; la base no se reinicia
    APPS=$(docker compose ps --services --status running | grep -E '^app' || true)
    docker compose up -d --wait --wait-timeout 120 --no-deps $APPS < /dev/null
  else
    # La clave root la usan el health check y los comandos de la base: se recrea todo (~10 s)
    docker compose up -d --wait --wait-timeout 120 < /dev/null
  fi
}
PUERTO=$(valor APP_PORT); PUERTO=${PUERTO:-80}
salud_ok() { curl -fsS "http://localhost:$PUERTO/salud" | grep -q '"base_de_datos":"ok"'; }

echo "Rotando $CLAVE en $AMBIENTE"
inicio=$(date +%s)
cambiar_en_bd "$NUEVA"
guardar "$NUEVA"
if recrear && salud_ok; then
  echo "$(date '+%F %T') $AMBIENTE ROTACION $CLAVE OK ($(( $(date +%s) - inicio )) s)" >> historial.log
  echo "Clave $CLAVE rotada en $(( $(date +%s) - inicio )) s. /salud responde ok."
  exit 0
fi

echo "ERROR: el sistema no respondio con la clave nueva. Volviendo a la anterior."
cambiar_en_bd "$ANTERIOR"
guardar "$ANTERIOR"
recrear || true
echo "$(date '+%F %T') $AMBIENTE ROTACION $CLAVE FALLO (revertida)" >> historial.log
exit 1
