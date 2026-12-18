-- MPR-003 (preventivo): indices para que los reportes de ventas no se degraden con el volumen.
-- Compatible hacia atras (solo agrega indices) y se puede repetir: IF NOT EXISTS.
-- Cubren el filtro mas usado (anulado + rango de fechas) e incluyen las columnas del
-- conteo y del JOIN con clientes, para resolver el COUNT(*) leyendo solo el indice.
ALTER TABLE venta ADD INDEX IF NOT EXISTS idx_venta_reporte (anulado, fecha_emision, tipocomp, codcliente, codvendedor);
ALTER TABLE venta ADD INDEX IF NOT EXISTS idx_venta_vendedor (codvendedor, fecha_emision);
ALTER TABLE nota_credito ADD INDEX IF NOT EXISTS idx_nc_reporte (fecha_emision, tipocomp);
ALTER TABLE nota_debito ADD INDEX IF NOT EXISTS idx_nd_reporte (fecha_emision, tipocomp);
