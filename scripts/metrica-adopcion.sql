-- Fase 6 (Grupo 5): METRICAS DE ADOPCION de la version 1.1.0
-- Uso: docker compose exec -T db sh -c 'mariadb -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' < scripts/metrica-adopcion.sql
-- Solo lectura. Se corre cada semana durante el primer mes despues de liberar.

-- A1. Ventas al credito que ya tienen al menos un abono registrado en el modulo (MAD-001)
SELECT 'A1 ventas al credito con abonos registrados' AS metrica,
       COUNT(DISTINCT pc.id) AS ventas_credito,
       COUNT(DISTINCT a.id_pago_credito) AS con_abono,
       ROUND(100 * COUNT(DISTINCT a.id_pago_credito) / NULLIF(COUNT(DISTINCT pc.id), 0), 1) AS porcentaje
FROM pago_credito pc
LEFT JOIN abono_cuota a ON a.id_pago_credito = pc.id
WHERE pc.tipopago = 'Credito';

-- A2. Personas distintas que registraron abonos (cuantos usuarios adoptaron el modulo)
SELECT 'A2 usuarios que registran abonos' AS metrica, COUNT(DISTINCT usuario) AS usuarios, COUNT(*) AS abonos
FROM abono_cuota;

-- A3. Abonos por semana (tendencia: debe crecer y estabilizarse)
SELECT 'A3 abonos por semana' AS metrica, YEARWEEK(fecha, 3) AS semana_iso, COUNT(*) AS abonos, SUM(monto) AS monto
FROM abono_cuota GROUP BY YEARWEEK(fecha, 3) ORDER BY semana_iso DESC LIMIT 8;

-- A4. Comprobantes pendientes de envio a SUNAT (MC-002): debe bajar a 0 si usan el reenvio
SELECT 'A4 comprobantes pendientes de envio' AS metrica, COUNT(*) AS pendientes
FROM venta
WHERE tipocomp IN ('01', '03') AND feestado IN ('', '3') AND anulado = 'n' AND resumen = 'n';

-- A5. Estado del interruptor del modulo (si lo apagaron, hay un problema de adopcion o de calidad)
SELECT 'A5 cuentas por cobrar encendido' AS metrica, activo, actualizado, actualizado_por
FROM feature_flag WHERE clave = 'cuentas_por_cobrar';
