#!/bin/bash
# ============================================================
# Fase 5 (Grupo 3): entrega las claves del ambiente como variables de entorno.
# Si el .env dice SECRETOS=ssm, las pide a AWS SSM Parameter Store
# (/facturacion/<AMBIENTE>/*) con el rol IAM del servidor; si no, no hace nada
# y se siguen usando las del .env (servidores antiguos).
#
# Uso (lo hacen desplegar.sh, desplegar-bluegreen.sh y rotar-secreto.sh):
#   eval "$(bash scripts/secretos.sh)"
# Nunca imprime las claves en el log: solo las exporta en la sesion actual.
# ============================================================
set -euo pipefail
cd "$(dirname "$0")/.."
valor() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- || true; }

[ "$(valor SECRETOS)" = "ssm" ] || exit 0
AMBIENTE=$(valor AMBIENTE)
REGION=$(valor AWS_REGION); REGION=${REGION:-us-east-1}
RUTA="/facturacion/${AMBIENTE:?Falta AMBIENTE en el .env}/"

aws ssm get-parameters-by-path --region "$REGION" --path "$RUTA" --with-decryption \
    --query 'Parameters[].[Name,Value]' --output text |
  while IFS=$'\t' read -r nombre valor; do
    clave=${nombre##*/}
    [[ "$clave" =~ ^[A-Z_]+$ ]] || continue
    printf 'export %s=%q\n' "$clave" "$valor"
  done
echo "echo 'Secretos cargados desde SSM ($RUTA)' >&2"
