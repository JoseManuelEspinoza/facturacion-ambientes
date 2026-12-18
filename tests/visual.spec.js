// Tema 5: REGRESION VISUAL. Compara capturas de pantalla contra una linea base aprobada
// (tests/visual.spec.js-snapshots/). Si un cambio de CSS/HTML altera la interfaz sin
// querer, la prueba falla y el reporte muestra la imagen esperada, la actual y la diferencia.
// Las capturas se generan SIEMPRE en el contenedor oficial de Playwright para que las
// fuentes y el renderizado sean identicos en cada PC y en GitHub Actions:
//   docker run --rm --network host -v "$PWD":/work -w /work mcr.microsoft.com/playwright:v1.63.0-noble \
//     npx playwright test --project=visual [--update-snapshots]
// Los datos que cambian solos (fechas, correlativos, contadores, version) se enmascaran.
// Los recursos de CDN externos (fuentes, iconos, bootstrap-select) se bloquean: dependen de
// la red de cada maquina (en GitHub Actions cargan, detras de un proxy no) y harian que la
// misma pantalla se vea distinta segun donde corra. Asi la linea base solo depende del SFE.
const { test, expect } = require('@playwright/test');
const { cerrarCargando } = require('./helpers/pagina');

const opciones = { maxDiffPixelRatio: 0.01, animations: 'disabled' };

const soloLocal = (contexto) =>
  contexto.route(/^https?:\/\/(?!(localhost|127\.0\.0\.1)[:/])/, (ruta) => ruta.abort());

test.describe('Regresión visual', { tag: '@visual' }, () => {
  test.beforeEach(async ({ context }) => { await soloLocal(context); });

  test('VIS-01 pantalla de inicio de sesión', async ({ browser }) => {
    const contexto = await browser.newContext({ storageState: { cookies: [], origins: [] }, viewport: { width: 1280, height: 800 } });
    await soloLocal(contexto);
    const page = await contexto.newPage();
    await page.goto('/');
    await page.waitForLoadState('networkidle');
    await expect(page).toHaveScreenshot('login.png', { ...opciones, mask: [page.locator('.version-sistema')] });
    await contexto.close();
  });

  test('VIS-02 formulario de nueva factura', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    await page.goto('/crear-factura');
    await cerrarCargando(page);
    const formulario = page.locator('#formVenta');
    await expect(formulario).toHaveScreenshot('crear-factura.png', {
      ...opciones,
      mask: [page.locator('#serieCorrelativo, #correlativo, #fechaDoc, #fechaVence, .fecha-emision, input[type="date"], #fecha_emision, #tipo_cambio, .tipo-cambio')],
    });
  });

  test('VIS-03 ventana de registro de producto', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    await page.goto('/productos');
    await cerrarCargando(page);
    await page.click('button[data-target="#modalAgregarProducto"]');
    const modal = page.locator('#modalAgregarProducto .modal-content');
    await expect(modal).toBeVisible();
    await page.waitForTimeout(500); // fin de la animacion "fade" de Bootstrap
    await expect(modal).toHaveScreenshot('modal-producto.png', { ...opciones, mask: [page.locator('#nuevoCodigo')] });
  });
});
