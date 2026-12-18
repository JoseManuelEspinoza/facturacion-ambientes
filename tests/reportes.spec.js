// MP-003 (perfectivo): "Reportes sin filtro por vendedor y exportacion Excel deficiente".
const { test, expect } = require('@playwright/test');
const fs = require('fs');
const { elegirCliente, agregarProducto, guardarComprobante } = require('./helpers/venta');
const { vendedor, asegurarVendedor, sesionVendedor } = require('./helpers/usuarios');
const { cerrarCargando } = require('./helpers/pagina');
const { leerZip } = require('./helpers/xlsx');
const datos = require('./helpers/datos');

const tag = ['@reportes', '@MP-003', '@perfectivo'];

/** Abre el reporte de ventas (facturas de hoy) filtrado por un vendedor. */
async function reportePorVendedor(page, textoOpcion) {
  await page.goto('/reporte-ventas');
  await cerrarCargando(page);
  const recarga = page.waitForResponse((r) => r.url().includes('dataTablesReportes.php'));
  await page.selectOption('#filtroVendedor', { label: textoOpcion });
  await recarga;
  return page.locator('.body-reporte-ventas td.vendedor');
}

test.describe('MP-003 reporte de ventas por vendedor y Excel', () => {
  test.beforeAll(async ({ browser }) => {
    // El vendedor emite una factura hoy: asi el reporte tiene ventas de dos vendedores
    const admin = await browser.newPage({ storageState: 'playwright/.auth/usuario.json' });
    await asegurarVendedor(admin);
    await admin.close();
    const { page, contexto } = await sesionVendedor(browser);
    await page.goto('/crear-factura');
    await elegirCliente(page, '6', datos.clienteRuc.ruc);
    await agregarProducto(page, datos.producto.id);
    const { texto } = await guardarComprobante(page);
    expect(texto).toContain('EL COMPROBANTE HA SIDO FIRMADO');
    await contexto.close();
  });

  test('REP-01 el filtro por vendedor muestra solo sus ventas, con su nombre', { tag }, async ({ page }) => {
    const celdasVendedor = await reportePorVendedor(page, `${vendedor.nombre} (${vendedor.usuario})`);
    await expect(celdasVendedor.first()).toBeVisible();
    for (const celda of await celdasVendedor.all()) {
      await expect(celda).toHaveText(vendedor.nombre); // RF04: nombre, no codigo
    }

    const celdasAdmin = await reportePorVendedor(page, `dacuna (${datos.usuario})`);
    await expect(celdasAdmin.first()).toBeVisible();
    await expect(page.locator('.body-reporte-ventas')).not.toContainText(vendedor.nombre);
  });

  test('REP-02 el Excel es un .xlsx real con vendedor y fila de totales', { tag }, async ({ page }) => {
    await reportePorVendedor(page, `${vendedor.nombre} (${vendedor.usuario})`);
    const descarga = page.waitForEvent('download');
    await page.click('#exportarXlsx');
    const archivo = await descarga;
    expect(archivo.suggestedFilename()).toMatch(/\.xlsx$/);

    const contenido = fs.readFileSync(await archivo.path());
    expect(contenido.subarray(0, 2).toString(), 'un .xlsx es un zip (RF02/RNF03)').toBe('PK');
    const partes = leerZip(contenido);
    const hoja = partes['xl/worksheets/sheet1.xml'];
    expect(partes['[Content_Types].xml']).toContain('spreadsheetml');
    expect(hoja).toContain('<t>Vendedor</t>');               // encabezados (RF03)
    expect(hoja).toContain(`<t>${vendedor.nombre}</t>`);       // nombre del vendedor (RF04)
    expect(hoja).not.toContain('<t>dacuna</t>');               // respeta el filtro
    expect(hoja).toMatch(/<f>SUM\(J4:J\d+\)<\/f>/);            // total con formula (RF03)
  });

  test('REP-03 el vendedor no puede descargar el reporte', { tag: [...tag, '@permisos'] }, async ({ browser }) => {
    const { page, contexto } = await sesionVendedor(browser);
    const r = await page.request.get('/vistas/modulos/reporte-ventas-xlsx.php');
    expect(r.status(), 'RNF02: solo Administrador y Especial').toBe(403);
    await contexto.close();
  });
});

// MPR-003 (preventivo): los filtros del reporte no permiten manipular la consulta (RF03).
test.describe('MPR-003 protección de los filtros del reporte', () => {
  const url = (extra) => `/vistas/tables/dataTablesReportes.php?action=ajax&reportes=reportes&page=1&selectnum=5&fechaini=01/01/2000&fechafin=31/12/2099${extra}`;
  const tagSeg = ['@reportes', '@MPR-003', '@preventivo', '@seguridad'];

  test('REP-04 una inyección SQL en la búsqueda no altera el resultado', { tag: tagSeg }, async ({ request }) => {
    const normal = await request.get(url('&tipocomp=01&searchR=ZZZ-NO-EXISTE'));
    const ataque = await request.get(url(`&tipocomp=01&searchR=${encodeURIComponent("' OR '1'='1")}`));
    expect(normal.status()).toBe(200);
    expect(ataque.status(), 'no debe romper la consulta (error 500)').toBe(200);
    expect(await ataque.text(), 'la inyeccion no debe devolver todos los comprobantes').toContain('NO SE HA ENCONTRADO RESULTADOS');
  });

  test('REP-05 un tipo de comprobante manipulado no rompe el reporte', { tag: tagSeg }, async ({ request }) => {
    const r = await request.get(url(`&searchR=&tipocomp=${encodeURIComponent('01 OR 1=1')}`));
    expect(r.status()).toBe(200);
    expect(await r.text()).not.toMatch(/SQLSTATE|Fatal error|Uncaught/);
  });

  test('REP-06 el reporte no responde sin sesión', { tag: tagSeg }, async ({ playwright }) => {
    const anonimo = await playwright.request.newContext({ baseURL: process.env.BASE_URL || 'http://localhost:8080', storageState: { cookies: [], origins: [] } });
    const r = await anonimo.get(url('&tipocomp=01&searchR='));
    expect(r.status()).toBe(401);
    await anonimo.dispose();
  });
});
