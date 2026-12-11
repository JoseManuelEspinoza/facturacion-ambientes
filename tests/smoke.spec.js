// SMK: prueba de humo. Se ejecuta DESPUES de cada despliegue, contra el servidor real
// (BASE_URL = http://IP-del-ambiente). No inicia sesion ni crea datos: es segura en Prod.
const { test, expect } = require('@playwright/test');

test.use({ storageState: { cookies: [], origins: [] } });

test.describe('Humo despues del despliegue', { tag: '@smoke' }, () => {
  test('SMK-01 /salud responde ok con la version desplegada', async ({ request }) => {
    const r = await request.get('/salud');
    expect(r.status()).toBe(200);
    const salud = await r.json();
    expect(salud.estado).toBe('ok');
    expect(salud.base_de_datos).toBe('ok');
    if (process.env.VERSION_ESPERADA) {
      expect(salud.version).toBe(process.env.VERSION_ESPERADA);
    }
  });

  test('SMK-02 la pantalla de login carga', async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('#ingUsuario')).toBeVisible();
    await expect(page.locator('#ingPassword')).toBeVisible();
  });

  test('SMK-03 el archivo .env no se puede descargar', async ({ request }) => {
    const r = await request.get('/.env');
    // Apache responde 403 (FilesMatch "Require all denied") o 404 (RewriteRule): ambos bloquean
    expect([403, 404]).toContain(r.status());
  });
});
