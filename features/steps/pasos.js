// Pasos (step definitions) de los criterios de aceptacion en Gherkin.
// Reutilizan los mismos helpers de la suite de regresion: un solo lugar sabe
// como emitir una factura, crear un producto o iniciar sesion como vendedor.
const { expect } = require('@playwright/test');
const { test: base, createBdd } = require('playwright-bdd');
const { elegirCliente, agregarProducto, guardarComprobante, configurarCredito, fechaSistema, diasDesdeHoy } = require('../../tests/helpers/venta');
const { crearProducto } = require('../../tests/helpers/productos');
const { asegurarVendedor, sesionVendedor } = require('../../tests/helpers/usuarios');
const { cerrarCargando } = require('../../tests/helpers/pagina');
const datos = require('../../tests/helpers/datos');

// "ctx" guarda lo que un paso deja para los siguientes del mismo escenario
const test = base.extend({ ctx: async ({}, use) => { await use({}); } });
const { Given, When, Then } = createBdd(test);

const filaCuota = (page, idVenta, nro) => page.locator(`#tablaCuotas tr[data-venta="${idVenta}"][data-cuota="${nro}"]`);
const sufijo = () => Date.now().toString().slice(-6);

// ---------- Comunes ----------
Given('que inicié sesión como administrador', async ({ page }) => {
  await page.goto('/inicio');
  await expect(page.locator('.main-sidebar')).toBeVisible();
});

// ---------- MAD-001 cuentas por cobrar ----------
Given('que emití una factura al crédito con las cuotas:', async ({ page, ctx }, tabla) => {
  const cuotas = tabla.hashes().map((f) => ({ monto: Number(f.monto), dias: Number(f['días']), fecha: diasDesdeHoy(Number(f['días'])) }));
  await page.goto('/crear-factura');
  await elegirCliente(page, '6', datos.clienteRuc.ruc);
  await agregarProducto(page, datos.producto.id); // S/ 63.00
  await configurarCredito(page, cuotas);
  const { texto } = await guardarComprobante(page);
  expect(texto).toContain('EL COMPROBANTE HA SIDO FIRMADO');
  ctx.idVenta = texto.match(/id='idCo' name='idCo' value='(\d+)'/)[1];
  ctx.cuotas = cuotas;
});

When('abro el módulo de cuentas por cobrar', async ({ page }) => {
  await page.goto('/cuentas-por-cobrar');
  await cerrarCargando(page);
});

When('registro un abono de {float} en la cuota {int}', async ({ page, ctx }, monto, nro) => {
  await page.goto('/cuentas-por-cobrar');
  await cerrarCargando(page);
  await filaCuota(page, ctx.idVenta, nro).locator('.btnAbonar').click();
  await page.locator('#montoAbono').fill(String(monto));
  await page.locator('#btnGuardarAbono').click();
  await expect(page.locator('.swal2-popup')).toBeVisible();
  ctx.mensaje = await page.locator('.swal2-popup').innerText();
});

Then('la cuota {int} muestra el cliente, su vencimiento y el monto {float}', async ({ page, ctx }, nro, monto) => {
  const fila = filaCuota(page, ctx.idVenta, nro);
  await expect(fila).toContainText(datos.clienteRuc.razonSocial);
  await expect(fila).toContainText(fechaSistema(ctx.cuotas[nro - 1].fecha));
  await expect(fila).toContainText(monto.toFixed(2));
});

Then('la cuota {int} muestra su vencimiento y el monto {float}', async ({ page, ctx }, nro, monto) => {
  const fila = filaCuota(page, ctx.idVenta, nro);
  await expect(fila).toContainText(fechaSistema(ctx.cuotas[nro - 1].fecha));
  await expect(fila).toContainText(monto.toFixed(2));
});

Then('el saldo de la cuota {int} es {float}', async ({ page, ctx }, nro, saldo) => {
  await page.goto('/cuentas-por-cobrar');
  await expect(filaCuota(page, ctx.idVenta, nro).locator('.saldo')).toHaveText(saldo.toFixed(2));
});

Then('el abono de {float} queda registrado con mi usuario y la fecha de hoy', async ({ page, ctx }, monto) => {
  const abono = page.locator('#tablaAbonos tr', { hasText: `venta ${ctx.idVenta}` }).first();
  await expect(abono).toContainText(monto.toFixed(2));
  await expect(abono).toContainText('dacuna');
  await expect(abono).toContainText(fechaSistema(new Date()));
});

Then('el sistema me avisa que el abono no puede ser mayor al saldo', async ({ ctx }) => {
  expect(ctx.mensaje).toContain('no puede ser mayor al saldo');
});

Then('la cuota {int} aparece en el aviso de cuotas por vencer', async ({ page, ctx }, nro) => {
  await expect(page.locator('#alertaCuotas').locator(`tr[data-venta="${ctx.idVenta}"][data-cuota="${nro}"]`)).toBeVisible();
});

Then('la cuota {int} no aparece en el aviso de cuotas por vencer', async ({ page, ctx }, nro) => {
  await expect(page.locator(`#alertaCuotas tr[data-venta="${ctx.idVenta}"][data-cuota="${nro}"]`)).toHaveCount(0);
});

// ---------- MP-001 alerta de stock ----------
Given('que registré un producto con stock {int} y stock mínimo {int}', async ({ page, ctx }, stock, minimo) => {
  ctx.producto = await crearProducto(page, { descripcion: `BDD STOCK ${sufijo()}`, stock, stockMinimo: minimo });
});

When('abro el panel principal', async ({ page }) => {
  await page.goto('/inicio');
});

When('el vendedor abre el panel principal', async ({ page, browser, ctx }) => {
  await asegurarVendedor(page);
  const { page: paginaVendedor, contexto } = await sesionVendedor(browser);
  await expect(paginaVendedor.locator('.main-sidebar')).toBeVisible();
  ctx.paginaVendedor = paginaVendedor;
  ctx.contextoVendedor = contexto;
});

Then('el producto aparece en la alerta de stock bajo con stock {int} y mínimo {int}', async ({ page, ctx }, stock, minimo) => {
  const fila = page.locator('#alertaStockBajo tr', { hasText: ctx.producto });
  await expect(fila).toBeVisible();
  await expect(fila.locator('td').nth(1)).toHaveText(String(stock));
  await expect(fila.locator('td').nth(2)).toHaveText(String(minimo));
});

Then('el producto no aparece en la alerta de stock bajo', async ({ page, ctx }) => {
  await expect(page.locator('#alertaStockBajo tr', { hasText: ctx.producto })).toHaveCount(0);
});

Then('el vendedor no ve la alerta de stock bajo', async ({ ctx }) => {
  await expect(ctx.paginaVendedor.locator('#alertaStockBajo')).toHaveCount(0);
  await ctx.contextoVendedor.close();
});

module.exports = { test };
