#!/bin/bash
# ============================================================
# Mide los segundos SIN SERVICIO durante un despliegue (Grupo 2).
# Consulta /salud cada 0,5 s y cuenta las respuestas que no son 200.
#
# Uso:  bash scripts/medir-inactividad.sh <url> <segundos> [salida.csv]
#   ej: bash scripts/medir-inactividad.sh https://prod.midominio.com/salud 180 inactividad-prod.csv
# Mientras corre, lanzar el despliegue (pipeline o desplegar.sh) en otra terminal.
# Resultado: CSV con cada consulta y un resumen con el tiempo total sin servicio.
# ============================================================
set -uo pipefail
URL="${1:?Falta la URL de /salud}"
DURACION="${2:-120}"
SALIDA="${3:-inactividad-$(date +%Y%m%d-%H%M%S).csv}"
INTERVALO=0.5

echo "hora;codigo;version" > "$SALIDA"
fin=$(( $(date +%s) + DURACION ))
total=0; caidas=0; primera=""; ultima=""; versiones=""
while [ "$(date +%s)" -lt "$fin" ]; do
  hora=$(date +%H:%M:%S.%3N)
  respuesta=$(curl -s -m 2 -w '\n%{http_code}' "$URL" 2>/dev/null || true)
  codigo=$(printf '%s' "$respuesta" | tail -n1)
  version=$(printf '%s' "$respuesta" | head -n -1 | grep -o '"version":"[^"]*"' | cut -d'"' -f4)
  echo "$hora;${codigo:-000};${version:-}" >> "$SALIDA"
  total=$((total + 1))
  if [ "${codigo:-000}" != "200" ]; then
    caidas=$((caidas + 1)); ultima="$hora"; [ -z "$primera" ] && primera="$hora"
  fi
  case " $versiones " in *" ${version:-?} "*) ;; *) versiones="$versiones ${version:-?}";; esac
  sleep "$INTERVALO"
done

# Tiempo sin servicio = suma de los intervalos que empiezan con una respuesta distinta de 200
segundos=$(awk -F';' 'NR>1{split($1,h,":"); t=h[1]*3600+h[2]*60+h[3]; if(prev_mala) s+=t-prev_t; prev_t=t; prev_mala=($2!="200")} END{printf "%.1f", s}' "$SALIDA")
echo "Consultas: $total | respuestas fallidas: $caidas | tiempo sin servicio: ${segundos} s"
[ -n "$primera" ] && echo "Primera caida: $primera | ultima: $ultima"
echo "Versiones vistas:$versiones"
echo "Detalle: $SALIDA"
