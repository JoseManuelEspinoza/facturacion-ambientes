// MC-002 (correctivo): "Los comprobantes enviados a SUNAT quedan como pendientes sin aviso al usuario".
// Las pruebas nunca contactan a SUNAT: los comprobantes se emiten con "Solo Firmar"
// (quedan pendientes) y en SUN-02 el envio se intercepta en el navegador.
const { test, expect } = require('@playwright/test');
const { elegirCliente, agregarProducto, guardarComprobante } = require('./helpers/venta');
const { asegurarVendedor, sesionVendedor } = require('./helpers/usuarios');
const datos = require('./helpers/datos');
const { cerrarCargando } = require('./helpers/pagina');

const alerta = (page) => page.locator('#alertaComprobantesPendientes');
const totalPendientes = async (page) => {
  await page.goto('/inicio');
  if (!(await alerta(page).count())) return 0;
  return Number(await alerta(page).getAttribute('data-total'));
};

/** Emite una factura con "Solo Firmar e Imprimir": queda pendiente de envio a SUNAT. */
async function emitirFacturaPendiente(page) {
  await page.goto('/crear-factura');
  await elegirCliente(page, '6', datos.clienteRuc.ruc);
  await agregarProducto(page, datos.producto.id);
  const { texto } = await guardarComprobante(page);
  expect(texto).toContain('EL COMPROBANTE HA SIDO FIRMADO');
}

test.describe('MC-002 comprobantes pendientes de envío a SUNAT', () => {
  test('SUN-01 un comprobante no enviado aparece en el aviso del panel', { tag: ['@sunat', '@MC-002', '@correctivo', '@ventas'] }, async ({ page }) => {
    const antes = await totalPendientes(page);
    await emitirFacturaPendiente(page);

    const despues = await totalPendientes(page);
    expect(despues, 'el aviso debe contar el comprobante nuevo (RF01)').toBe(antes + 1);
    await expect(alerta(page)).toContainText(`Comprobantes pendientes de envío a SUNAT: ${despues}`);
    // El mas reciente se lista primero
    const primera = alerta(page).locator('tbody tr').first();
    await expect(primera).toContainText('Factura');
    await expect(primera).toContainText('No enviado');
  });

  test('SUN-02 "Reenviar todos" envía cada pendiente sin buscarlos uno por uno', { tag: ['@sunat', '@MC-002', '@correctivo'] }, async ({ page }) => {
    await emitirFacturaPendiente(page); // garantiza al menos uno
    const total = await totalPendientes(page);

    // Se intercepta solo el ENVIO (idVenta); la lista de pendientes la responde el servidor real
    const enviados = [];
    await page.route('**/ajax/envio-sunat.ajax.php', async (route) => {
      const cuerpo = route.request().postData() || '';
      const id = new URLSearchParams(cuerpo).get('idVenta');
      if (id) {
        enviados.push(Number(id));
        return route.fulfill({ status: 200, body: 'ACEPTADO (simulado en la prueba)' });
      }
      return route.continue();
    });

    await cerrarCargando(page);
    await page.click('#reenviarPendientes');
    await expect(page.locator('#resumenReenvio')).toContainText(`${total} comprobantes procesados`, { timeout: 60_000 });
    expect(enviados, 'un envio por cada comprobante pendiente (RF02)').toHaveLength(total);
    expect(new Set(enviados).size, 'sin envios repetidos').toBe(total);
    const idMasReciente = Number(await alerta(page).locator('tbody tr').first().getAttribute('data-id'));
    expect(enviados).toContain(idMasReciente);
  });

  test('SUN-03 el vendedor también ve el aviso de pendientes', { tag: ['@sunat', '@MC-002', '@correctivo', '@permisos'] }, async ({ page, browser }) => {
    await emitirFacturaPendiente(page);
    await asegurarVendedor(page);

    const { page: paginaVendedor, contexto } = await sesionVendedor(browser);
    await expect(paginaVendedor.locator('#alertaComprobantesPendientes')).toBeVisible();
    await expect(paginaVendedor.locator('#reenviarPendientes')).toBeVisible();
    await contexto.close();
  });
});
