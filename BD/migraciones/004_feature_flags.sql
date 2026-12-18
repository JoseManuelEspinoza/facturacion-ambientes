-- Fase 4 (Grupo 2, despliegue controlado): interruptores de funcionalidad (feature flags).
-- Permiten encender o apagar un modulo en produccion sin volver a desplegar.
-- Compatible hacia atras: si la tabla no existe, el codigo asume "encendido".
CREATE TABLE IF NOT EXISTS feature_flag (
  clave VARCHAR(50) NOT NULL PRIMARY KEY,
  descripcion VARCHAR(200) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  actualizado DATETIME NULL,
  actualizado_por VARCHAR(100) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

INSERT IGNORE INTO feature_flag (clave, descripcion, activo) VALUES
  ('cuentas_por_cobrar', 'Modulo de cuentas por cobrar: cuotas, abonos y alertas de vencimiento (MAD-001)', 1);
