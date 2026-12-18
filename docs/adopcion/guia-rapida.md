# Guía rápida · Sistema de Facturación 1.1.0

> Imprimir en una hoja A4 y dejar junto a la caja. Dudas: grupo de WhatsApp de soporte o ticket en GLPI.

## 1. ¿Hay comprobantes sin enviar a SUNAT?  *(todos)*
1. En **Inicio**, si aparece el recuadro rojo **"Comprobantes pendientes de envío a SUNAT"**, hay facturas o boletas sin enviar.
2. Pulsa **Reenviar pendientes**. El sistema los envía uno por uno y muestra cuántos se aceptaron.
3. Si alguno sigue en la lista, vuelve a intentarlo más tarde o avisa al administrador.

## 2. Registrar el pago de una cuota  *(administrador y contador)*
1. Menú **Reportes → Cuentas por cobrar**.
2. Arriba, el recuadro amarillo lista las cuotas que vencen en los próximos 7 días. Busca al cliente en la tabla **Cuotas pendientes de cobro**; las vencidas tienen la etiqueta roja **Vencida**.
3. Pulsa **Registrar abono**, escribe el monto y pulsa **Guardar abono**. El saldo baja al instante y queda registrado quién lo hizo.

## 3. Ventas de un vendedor en Excel  *(administrador y contador)*
1. Menú **Reportes → Reporte de ventas**.
2. Elige las fechas y, en **Vendedor**, el nombre.
3. Pulsa **EXCEL (.xlsx)**. El archivo trae filtros y la fila **TOTAL**.

## 4. Stock por agotarse  *(todos)*
En **Inicio** aparece el recuadro **"Productos con stock bajo"** con los productos en su stock mínimo o por debajo. Avisa a compras.

## 5. Apagar un módulo con problemas  *(solo administrador)*
**Configuración → Funcionalidades** → pulsa el botón de **Cuentas por cobrar** para apagarlo o encenderlo. No se borra ningún dato.

| Si pasa esto… | Haz esto |
|---|---|
| "Sesión expirada" | Vuelve a iniciar sesión; nada se pierde |
| "Esta funcionalidad está desactivada temporalmente" | El administrador la apagó a propósito; pregúntale |
| Un error en pantalla | Captura de pantalla y ticket en GLPI, categoría *Facturación* |
