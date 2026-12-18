// Fase 4 (Grupo 2, despliegue controlado): interruptores de funcionalidad (feature flags).
// Se apaga "cuentas por cobrar" desde la pantalla de administracion, SIN redesplegar,
// y se comprueba que desaparece del menu, que la pagina y el registro de abonos quedan bloqueados
// y que un vendedor no puede tocar los interruptores. Al final se vuelve a encender.
const { test, expect } = require('@playwright/test');
const { asegurarVendedor, sesionVendedor } = require('./helpers/usuarios');
const { cerrarCargando } = require('./helpers/pagina');

const CLAVE = 'cuentas_por_cobrar';

/** Pone el interruptor en el estado pedido usando la pantalla de administracion. */
async function fijarFlag(page, encendido) {
  await page.goto('/funcionalidades');
  await cerrarCargando(page);
  const boton = page.locator(`#tablaFlags tr[data-clave="${CLAVE}"] .btnFlag`);
  if ((await boton.getAttribute('data-activo')) !== (encendido ? '1' : '0')) {
    await boton.click();
    await expect(page.locator('.swal2-popup')).toContainText(encendido ? 'encendida' : 'apagada');
    await page.locator('.swal2-confirm').click();
    await page.waitForURL(/funcionalidades$/);
  }
  await expect(page.locator(`#tablaFlags tr[data-clave="${CLAVE}"] .btnFlag`)).toHaveText(encendido ? 'Encendida' : 'Apagada');
}

test.describe('Feature flag: cuentas por cobrar', () => {
  test.describe.configure({ mode: 'serial' });

  test.afterAll(async ({ browser }) => {
    const contexto = await browser.newContext({ storageState: 'playwright/.auth/usuario.json' });
    await fijarFlag(await contexto.newPage(), true);
    await contexto.close();
  });

  test('FLG-01 apagar la funcionalidad la oculta del menú y bloquea la página', { tag: ['@flags', '@despliegue'] }, async ({ page }) => {
    await page.goto('/cuentas-por-cobrar');
    await expect(page.locator('a[href="cuentas-por-cobrar"]')).toHaveCount(1);
    await expect(page.locator('#tablaCuotas')).toBeVisible();

    await fijarFlag(page, false);
    await expect(page.locator(`#tablaFlags tr[data-clave="${CLAVE}"] .cambio`)).toContainText('demo');

    await page.goto('/cuentas-por-cobrar');
    await expect(page.locator('a[href="cuentas-por-cobrar"]')).toHaveCount(0);
    await expect(page.locator('#funcionalidadApagada')).toBeVisible();
    await expect(page.locator('#tablaCuotas')).toHaveCount(0);
  });

  test('FLG-02 con la funcionalidad apagada no se pueden registrar abonos', { tag: ['@flags', '@despliegue'] }, async ({ page }) => {
    await fijarFlag(page, false);
    const r = await page.request.post('/ajax/cuentas-cobrar.ajax.php', {
      form: { registrarAbono: 'ok', idPagoCredito: '1', nroCuota: '1', montoAbono: '1' },
    });
    expect(r.status()).toBe(403);
    expect((await r.json()).mensaje).toContain('desactivada');
  });

  test('FLG-03 encenderla de nuevo restaura el módulo sin perder datos', { tag: ['@flags', '@despliegue'] }, async ({ page }) => {
    await fijarFlag(page, true);
    await page.goto('/cuentas-por-cobrar');
    await expect(page.locator('a[href="cuentas-por-cobrar"]')).toHaveCount(1);
    await expect(page.locator('#tablaCuotas')).toBeVisible();
    await expect(page.locator('#tablaAbonos')).toBeVisible();
  });

  test('FLG-04 un vendedor no puede ver ni cambiar los interruptores', { tag: ['@flags', '@seguridad'] }, async ({ page, browser }) => {
    await asegurarVendedor(page);
    const { page: vendedor, contexto } = await sesionVendedor(browser);
    await vendedor.goto('/funcionalidades');
    await expect(vendedor.locator('#tablaFlags')).toHaveCount(0);
    await expect(vendedor.locator('a[href="funcionalidades"]')).toHaveCount(0);
    const r = await vendedor.request.post('/ajax/flags.ajax.php', { form: { clave: CLAVE, activo: '0' } });
    expect(r.status()).toBe(403);
    await contexto.close();

    await page.goto('/cuentas-por-cobrar');
    await expect(page.locator('#tablaCuotas')).toBeVisible(); // sigue encendida
  });
});
