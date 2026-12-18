# Tickets de mantenimiento: estado final

Fichas de cierre de los tickets del informe parcial (GLPI) más MC-004, detectado por la suite de regresión. Cada ficha sigue el ciclo: solicitud → análisis de impacto → solución → pruebas → versión → estado.

| Ticket | Tipo | Título | Prioridad | Estado | Pruebas |
|---|---|---|---|---|---|
| [MC-001](MC-001.md) | Correctivo | El listado de ventas no se muestra correctamente al ingresar al módulo sin filtros | Alta | Cerrado | VEN-02, VEN-03, VEN-01, VEN-04 |
| [MC-002](MC-002.md) | Correctivo | Los comprobantes enviados a SUNAT quedan como pendientes sin aviso al usuario | Crítica | En curso (Fase 2 del plan) | SUN-01..03 |
| [MC-003](MC-003.md) | Correctivo | El inventario no se restaura correctamente cuando SUNAT rechaza un comprobante | Alta | Diferido | — |
| [MC-004](MC-004.md) | Correctivo | El login acepta cualquier contraseña (validación comentada) | Crítica | Cerrado | AUT-02, AUT-03, AUT-01, AUT-04 |
| [MA-001](MA-001.md) | Adaptativo | El sistema debe actualizar el formato de documentos electrónicos según nueva normativa de SUNAT | Crítica | Diferido | — |
| [MA-002](MA-002.md) | Adaptativo | Actualización del servidor del sistema por fin de soporte de la versión actual | Alta | Cerrado | CLI-01, FAC-01, BOL-01 |
| [MA-003](MA-003.md) | Adaptativo | El sistema no reconoce los nuevos tipos de operación tributaria incorporados por SUNAT | Alta | Diferido | — |
| [MP-001](MP-001.md) | Perfectivo | El sistema no avisa cuando el stock de un producto está por agotarse | Media | Cerrado | STK-01..05, Medición de carga de /inicio con y sin alerta |
| [MP-002](MP-002.md) | Perfectivo | El cliente no recibe el comprobante electrónico en su correo después de la venta | Media | Diferido (opcional) | — |
| [MP-003](MP-003.md) | Perfectivo | Los reportes de ventas no permiten filtrar por vendedor ni exportar en formato moderno | Media | En curso (Fase 2 del plan) | REP-01..03 |
| [MPR-001](MPR-001.md) | Preventivo | Las credenciales de acceso al sistema están expuestas de forma insegura | Alta | Cerrado | SEG-01..09, 6 mutantes del .htaccess y Conexion.php, todos detectados |
| [MPR-002](MPR-002.md) | Preventivo | Existen múltiples versiones duplicadas de archivos del sistema sin control claro | Media | Cerrado | Pipeline de 9 ejecuciones registradas |
| [MPR-003](MPR-003.md) | Preventivo | Los reportes de ventas se vuelven cada vez más lentos conforme crece la información | Media | En curso (Fase 2 del plan) | perf/reportes.k6.js |
| [MAD-001](MAD-001.md) | Aditivo | No existe un módulo para controlar los pagos a crédito y cuotas pendientes de los clientes | Alta | Cerrado | CXC-01..06 |
| [MAD-002](MAD-002.md) | Aditivo | Los comprobantes impresos no tienen forma de verificar su autenticidad | Media | Diferido | — |
| [MAD-003](MAD-003.md) | Aditivo | No existe un módulo para gestionar proveedores ni consultar su historial de compras | Media | Diferido | — |

**Resumen:** 7 cerrados, 3 en curso, 6 diferidos con justificación (de 16).

Los diferidos MA-001 y MA-003 dependen de publicaciones y del entorno beta de SUNAT; MAD-002 y MAD-003 se trasladan al siguiente ciclo por tamaño y riesgo.
