-- MPR-003: siembra N ventas sinteticas para medir el rendimiento de los reportes.
-- SOLO para ambientes de prueba (local o Staging). Usa el motor SEQUENCE de MariaDB.
-- Uso: sed "s/@@N@@/50000/" perf/sembrar-ventas.sql | docker compose exec -T db sh -c 'mariadb -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"'
SET @plantilla := (SELECT MIN(id) FROM venta WHERE tipocomp = '01');
INSERT INTO venta (idemisor, tipocomp, idserie, serie, correlativo, serie_correlativo, fecha_emision, fechahora,
                   codmoneda, tipocambio, metodopago, comentario, op_gravadas, op_exoneradas, op_inafectas, op_gratuitas,
                   igv_op, descuento_factor, descuento, icbper, igv, subtotal, total, codcliente, codvendedor, tipodoc,
                   feestado, anulado, resumen)
SELECT v.idemisor,
       IF(s.seq % 3 = 0, '03', '01'),
       v.idserie,
       IF(s.seq % 3 = 0, 'B999', 'F999'),
       s.seq,
       CONCAT(IF(s.seq % 3 = 0, 'B999-', 'F999-'), s.seq),
       DATE_SUB(CURDATE(), INTERVAL (s.seq % 730) DAY),
       NOW(), 'PEN', 1, '01', 'SIEMBRA-MPR003', 50, 0, 0, 0, 0.18, 0, 0, 0, 9, 50, 59,
       v.codcliente,
       v.codvendedor, IF(s.seq % 3 = 0, '1', '6'),
       '1', 'n', 'n'
FROM seq_1_to_@@N@@ s
JOIN venta v ON v.id = @plantilla;
SELECT COUNT(*) AS ventas_totales FROM venta;
