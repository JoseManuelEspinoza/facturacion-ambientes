# Tutorial 1: Pruebas de regresión automatizadas con Playwright

*Configuración, sintaxis y ejecución paso a paso*

Grupo Tema 1 · Mantenimiento de Software · UNAS · noviembre 2026

## Contenido

1. ¿Qué vamos a aprender?
2. Conceptos fundamentales
3. Requisitos
4. Instalación paso a paso
5. La configuración: `playwright.config.js`
6. Anatomía de una prueba
7. Reutilizar código: *helpers* y sesión única
8. Ejecutar las pruebas
9. Las cuatro estrategias de regresión con Playwright
10. Buenas prácticas y errores comunes
11. Nuestro ejemplo: sistema de facturación electrónica

## ¿Qué vamos a aprender?

Al terminar este tutorial podrás:

1. Instalar Playwright en un proyecto existente.
2. Entender la configuración (`playwright.config.js`) y la estructura de una prueba.
3. Escribir pruebas con *locators*, acciones y aserciones.
4. Ejecutar la suite completa, solo las pruebas críticas, solo las de un módulo o solo las afectadas por un cambio (las cuatro estrategias de regresión).
5. Ver el navegador mientras se ejecutan las pruebas y revisar los reportes cuando algo falla.

Al final se muestra **nuestro ejemplo**: la suite de 55 pruebas del sistema de facturación electrónica.

## Conceptos fundamentales

**Playwright** es una herramienta de Microsoft para automatizar navegadores (Chromium, Firefox y WebKit). Sirve para **pruebas de extremo a extremo (E2E)**: la prueba abre el sistema en un navegador real, hace clic y escribe como un usuario, y verifica lo que aparece en pantalla.

| Concepto | Qué es | En una frase |
|---|---|---|
| *Test runner* | `@playwright/test`, el programa que encuentra y ejecuta las pruebas | Es el "motor" que corre todo |
| *Browser* | El navegador que Playwright controla | Chromium por defecto |
| *Page* | Una pestaña del navegador | `page.goto('/inicio')` abre una página |
| *Locator* | La forma de encontrar un elemento en la página | `page.locator('#ingUsuario')` |
| Acción | Lo que el usuario hace | `click`, `fill`, `check`, `selectOption` |
| Aserción | Lo que se espera que pase | `expect(...).toBeVisible()` |
| *Auto-wait* | Playwright espera solo a que el elemento exista, sea visible y esté habilitado antes de actuar | Menos `sleep`, menos pruebas inestables |
| *Fixture* | Objetos que Playwright prepara para cada prueba | `page`, `browser`, `request` |
| *Project* | Una configuración de ejecución (navegador, sesión, dependencias) | El proyecto `setup` inicia sesión |
| *Reporter* | El formato del resultado | Lista en consola + reporte HTML |
| *Trace* | Grabación paso a paso de una prueba que falló | Se abre con `npx playwright show-trace` |

### Playwright frente a Selenium

| | Playwright | Selenium |
|---|---|---|
| Esperas | Automáticas (*auto-wait*) | Manuales (`WebDriverWait`) |
| Instalación | Un paquete npm y los navegadores | WebDriver por navegador |
| Ver la ejecución | `--ui`, `--headed`, *trace viewer* | Ventana del navegador |
| Reportes | HTML incluido | Requiere Allure u otro |
| Lenguajes | JS/TS, Python, Java, .NET | Muchos |

## Requisitos

- **Node.js 18 o superior.** Comprueba con:

```bash
node -v
npm -v
```

- El sistema que vas a probar **funcionando**. En nuestro caso, con Docker:

```bash
docker compose up -d --build app db
```

y abierto en `http://localhost:8080`.

## Instalación paso a paso

### Opción A: proyecto nuevo (asistente)

```bash
npm init playwright@latest
```

El asistente pregunta el lenguaje (JavaScript), la carpeta de pruebas (`tests`) y si quieres un workflow de GitHub Actions. Crea todo solo.

### Opción B: proyecto existente (lo que hicimos)

Dentro de la carpeta del proyecto PHP:

```bash
npm init -y                                  # crea package.json
npm install --save-dev @playwright/test      # instala el runner
npx playwright install chromium              # descarga el navegador
```

> `npx` ejecuta un programa instalado en `node_modules` sin instalarlo globalmente.

Agrega al `.gitignore` las carpetas que Playwright genera:

```text
node_modules/
playwright-report/
test-results/
playwright/.auth/
```

### Estructura resultante

```text
facturaci-n/
├── package.json            ← dependencias y atajos (scripts)
├── playwright.config.js    ← configuración de Playwright
└── tests/
    ├── auth.setup.js       ← inicia sesión una sola vez
    ├── login.spec.js       ← un archivo .spec.js por módulo
    ├── factura.spec.js
    └── helpers/            ← funciones reutilizables
        ├── login.js
        └── venta.js
```

## La configuración: `playwright.config.js`

Este archivo le dice a Playwright **dónde** están las pruebas, **contra qué** dirección ejecutarlas y **qué evidencias** guardar.

```js
const { defineConfig, devices } = require('@playwright/test');

module.exports = defineConfig({
  testDir: './tests',            // carpeta de pruebas

  fullyParallel: false,          // las pruebas comparten la base de datos,
  workers: 1,                    // así que se ejecutan una por una

  retries: process.env.CI ? 1 : 0,   // en GitHub Actions reintenta 1 vez
  forbidOnly: !!process.env.CI,      // falla si quedó un test.only olvidado

  reporter: [['list'], ['html', { open: 'never' }]],

  use: {
    baseURL: process.env.BASE_URL || 'http://localhost:8080',
    screenshot: 'only-on-failure',   // captura solo si falla
    video: 'retain-on-failure',      // video solo si falla
    trace: 'retain-on-failure',      // grabación paso a paso si falla
  },

  projects: [
    { name: 'setup', testMatch: /auth\.setup\.js/ },          // 1) login
    {
      name: 'chromium',
      use: { ...devices['Desktop Chrome'],
             storageState: 'playwright/.auth/usuario.json' }, // 2) reutiliza la sesión
      dependencies: ['setup'],
    },
  ],
});
```

| Opción | Para qué sirve |
|---|---|
| `testDir` | Carpeta donde buscar archivos `*.spec.js` |
| `workers` | Cuántas pruebas a la vez. Con 1, no se pisan los correlativos de facturas |
| `retries` | Reintentos. Una prueba que pasa al reintentar es **inestable (flaky)** |
| `baseURL` | Permite escribir `page.goto('/ventas')` en lugar de la URL completa |
| `projects` + `dependencies` | Ejecuta primero el login y luego el resto con la sesión guardada |
| `storageState` | Archivo con las cookies de sesión |

## Anatomía de una prueba

```js
const { test, expect } = require('@playwright/test');      // 1. importar

test.describe('Login', () => {                               // 2. agrupar
  test('AUT-01 ingresa con usuario y contraseña correctos',  // 3. nombre
    { tag: ['@critico', '@login'] },                         // 4. etiquetas
    async ({ page }) => {                                    // 5. fixture page
      await page.goto('/');                                  // 6. acciones
      await page.fill('#ingUsuario', 'demo');
      await page.fill('#ingPassword', '123456');
      await page.click('#logUser');

      await expect(page).toHaveURL(/\/inicio$/);             // 7. aserciones
      await expect(page.locator('.main-sidebar')).toBeVisible();
    });
});
```

1. **`test` y `expect`** vienen del runner.
2. **`test.describe`** agrupa pruebas de un mismo módulo.
3. **El nombre** empieza con un ID (AUT-01) para rastrearlo en el informe.
4. **Las etiquetas** (`tag`) permiten ejecutar solo un grupo: es la base de las estrategias de regresión.
5. **`async ({ page })`**: cada prueba recibe una pestaña nueva y limpia.
6. **`await`**: cada acción es asíncrona; sin `await`, la prueba sigue sin esperar.
7. **`expect`** compara lo esperado con lo real; si no coincide, la prueba falla.

### Locators: cómo encontrar elementos

| Forma | Ejemplo | Cuándo usarla |
|---|---|---|
| Por `id` (CSS) | `page.locator('#ingUsuario')` | El elemento tiene un `id` estable |
| Por clase (CSS) | `page.locator('.btnGuardarVenta')` | Botones con clase propia |
| Por rol y nombre | `page.getByRole('button', { name: 'Guardar' })` | Recomendado si hay texto visible |
| Por texto | `page.getByText('Abono registrado')` | Mensajes |
| Filtrar por texto | `page.locator('tr', { hasText: 'F002-95' })` | Una fila de una tabla |
| Encadenar | `fila.locator('.btnAbonar')` | Un botón dentro de esa fila |

### Acciones más usadas

| Acción | Ejemplo |
|---|---|
| Ir a una página | `await page.goto('/crear-factura')` |
| Escribir | `await page.fill('#docIdentidad', '20601487871')` |
| Clic | `await page.click('.buscarRuc')` |
| Marcar radio/checkbox | `await page.check('#firmar')` |
| Elegir en un select | `await page.selectOption('#tipoDoc', '6')` |
| Tecla | `await page.keyboard.press('Escape')` |
| Esperar una respuesta del servidor | `await page.waitForResponse(r => r.url().includes('ventas.ajax.php'))` |

### Aserciones más usadas

| Aserción | Qué verifica |
|---|---|
| `toBeVisible()` / `toBeHidden()` | Que se ve / no se ve |
| `toHaveText('404')` / `toContainText('Error')` | Texto exacto / parcial |
| `toHaveValue('')` | Valor de un campo |
| `toHaveURL(/\/inicio$/)` | La dirección actual |
| `toHaveCount(0)` | Cuántos elementos hay |
| `expect(n).toBe(63)` / `toBeCloseTo(9.61, 2)` | Valores y decimales |

Las aserciones sobre *locators* **esperan solas** (por defecto 5 s) hasta que se cumplan.

## Reutilizar código: *helpers* y sesión única

### Helpers

Los pasos que se repiten van en funciones dentro de `tests/helpers/`:

```js
// tests/helpers/login.js
async function iniciarSesion(page, usuario, password) {
  await page.goto('/');
  await page.fill('#ingUsuario', usuario);
  await page.fill('#ingPassword', password);
  await page.click('#logUser');
}
module.exports = { iniciarSesion };
```

### Iniciar sesión una sola vez

```js
// tests/auth.setup.js  (proyecto "setup")
setup('iniciar sesion', async ({ page }) => {
  await iniciarSesion(page, 'demo', '123456');
  await page.context().storageState({ path: 'playwright/.auth/usuario.json' });
});
```

Las demás pruebas cargan ese archivo (`storageState` en la configuración) y empiezan ya dentro del sistema. Una prueba que necesita empezar **sin** sesión lo indica así:

```js
test.use({ storageState: { cookies: [], origins: [] } });
```

## Ejecutar las pruebas

### Atajos en `package.json`

```json
"scripts": {
  "test": "playwright test",
  "test:critico": "playwright test --grep @critico",
  "test:cambios": "playwright test --only-changed=origin/main",
  "test:ui": "playwright test --ui",
  "test:visible": "playwright test --headed",
  "test:debug": "playwright test --debug",
  "reporte": "playwright show-report"
}
```

### Comandos

| Comando | Qué hace |
|---|---|
| `npm test` | Ejecuta todas las pruebas |
| `npx playwright test login` | Solo los archivos que contienen "login" |
| `npx playwright test -g "AUT-02"` | Solo las pruebas cuyo nombre contiene "AUT-02" |
| `npm run test:ui` | **Modo visual:** lista de pruebas, cada paso con captura, re-ejecutar con un clic |
| `npm run test:visible` | Ejecuta mostrando el navegador (como Selenium) |
| `npm run test:debug` | Paso a paso con el *Inspector* (botón *Step over*) |
| `npx playwright codegen http://localhost:8080` | **Graba** lo que haces en el navegador y genera el código |
| `npm run reporte` | Abre el reporte HTML de la última ejecución |
| `npx playwright show-trace test-results/.../trace.zip` | Abre la grabación de una prueba que falló |

Si el sistema está en otra dirección:

```bash
# Windows PowerShell
$env:BASE_URL="http://localhost/facturacion"; npm test
# Linux / macOS
BASE_URL=http://localhost/facturacion npm test
```

### Leer el resultado

```text
Running 56 tests using 1 worker
  ✓  [setup] › auth.setup.js › iniciar sesion con el usuario de prueba
  ✓  [chromium] › login.spec.js › Login › AUT-01 ingresa con usuario y contraseña correctos
  ✘  [chromium] › login.spec.js › Login › AUT-02 rechaza una contraseña incorrecta
  ...
  1 failed
  55 passed (1.6m)
```

Cuando una prueba falla, en `test-results/` quedan la captura (`test-failed-1.png`), el video, el *trace* y un `error-context.md` con el error y el estado de la página.

## Las cuatro estrategias de regresión con Playwright

| Estrategia | Comando | Qué ejecuta |
|---|---|---|
| **Completa** | `npx playwright test` | Toda la suite |
| **Basada en riesgos** | `npx playwright test --grep @critico` | Solo los flujos críticos (dinero, acceso) |
| **Selectiva por etiquetas** | `npx playwright test --grep @ventas` | Solo los módulos tocados por el cambio |
| **TIA (análisis de impacto)** | `npx playwright test --only-changed=origin/main` | Solo los archivos de prueba que cambiaron, o que importan un archivo JS que cambió |

Para seleccionar varios módulos a la vez se separan las etiquetas con una barra vertical (es una expresión regular):

```bash
npx playwright test --grep "@ventas|@cuentas"
```

Otras opciones útiles:

- `--grep-invert @lento`: excluye un grupo.
- `--last-failed`: vuelve a correr solo lo que falló.
- `--repeat-each=5`: repite cada prueba para detectar inestabilidad.

> **Limitación importante de `--only-changed`:** solo mira archivos JavaScript de pruebas y sus `import/require`. Un cambio en PHP, en Docker o en la base de datos **no** selecciona ninguna prueba. Por eso conviene combinarlo con `@critico`.

## Buenas prácticas y errores comunes

| Problema | Causa | Solución |
|---|---|---|
| La prueba pasa a veces y a veces no (*flaky*) | Se actúa antes de que el servidor responda | Esperar la respuesta: `waitForResponse`, o una aserción sobre lo que debe aparecer |
| `waitForTimeout(3000)` por todas partes | Espera fija | Usar las esperas automáticas de los *locators* |
| `element intercepts pointer events` | Un aviso o *modal* tapa el botón | Cerrar el aviso antes del clic |
| Escribir en un campo no dispara el cálculo | El sistema escucha `keyup` y `fill` no lo dispara | `pressSequentially` o `dispatchEvent('keyup')` |
| Pruebas que se pisan | Comparten datos | `workers: 1` o datos únicos por prueba (`Date.now()`) |
| Prueba que envía a producción | Datos reales | En nuestro caso, siempre radio `#firmar`: nunca se envía a SUNAT |

## Nuestro ejemplo: sistema de facturación electrónica

### La suite

| Archivo | Casos | Qué cubre |
|---|---|---|
| `login.spec.js` | AUT-01 a AUT-04 | Inicio y cierre de sesión |
| `navegacion.spec.js` | NAV-01 (22 páginas), NAV-02 | Prueba de humo del menú y página 404 |
| `clientes.spec.js` | CLI-01 | Registro de clientes |
| `productos.spec.js` | PRO-01 | Registro de productos |
| `factura.spec.js` | FAC-01, FAC-02 | Factura y cálculo del IGV |
| `boleta.spec.js` | BOL-01 | Boleta |
| `ventas.spec.js` | VEN-01 a VEN-04 | Listado de ventas y descarga del XML |
| `seguridad.spec.js` | SEG-01 a SEG-08 | Archivos sensibles no descargables |
| `stock.spec.js` | STK-01 a STK-05 | Alerta de stock mínimo |
| `cuentas-cobrar.spec.js` | CXC-01 a CXC-06 | Módulo de cuentas por cobrar |

Son **34 casos y 55 ejecuciones**.

### Un caso real: MC-004 (correctivo)

Al escribir AUT-02 descubrimos que **cualquier contraseña permitía entrar**: la validación estaba comentada. Primero escribimos la prueba que reproduce el defecto:

```js
test('AUT-02 rechaza una contraseña incorrecta',
  { tag: ['@critico', '@login', '@MC-004', '@correctivo'] }, async ({ page }) => {
  await iniciarSesion(page, 'demo', 'claveIncorrecta999');
  await expect(page.locator('#resultLogin')).toContainText('Error al ingresar');
  await expect(page).not.toHaveURL(/\/inicio$/);
});
```

- **Antes del arreglo:** AUT-02 falla en rojo. La completa, la de riesgo, la selectiva `@login` y TIA lo detectan.
- **Después del arreglo** (`hash_equals` en `ControladorUsuarios.php`): las 35 pruebas de ese momento pasan en 54,7 s.

### Un caso con espera del servidor: la factura

```js
test('FAC-01 emite una factura y calcula bien el IGV', { tag: ['@critico', '@ventas'] }, async ({ page }) => {
  await page.goto('/crear-factura');
  await elegirCliente(page, '6', '20601487871');     // RUC
  await agregarProducto(page, 45);                    // producto de S/ 63.00

  const total = await leerTotal(page, 'op-total');
  const gravadas = await leerTotal(page, 'op-gravadas');
  expect(total).toBe(63);
  expect(gravadas).toBeCloseTo(total / 1.18, 2);      // IGV 18 %

  const { texto } = await guardarComprobante(page);   // marca #firmar: no va a SUNAT
  expect(texto).toContain('EL COMPROBANTE HA SIDO FIRMADO');
});
```

### Medir las estrategias

Creamos `scripts/medir-estrategias.js`, que ejecuta una estrategia y guarda el resultado en `resultados/mediciones.csv`:

```bash
npm run medir -- MC-001-antes completa
npm run medir -- MC-001-antes riesgo
npm run medir -- MC-001-antes selectiva "@ventas"
npm run medir -- MC-001-antes tia HEAD~1
```

Resumen de las 50 mediciones de `resultados/mediciones.csv` (medianas de los 6 cambios):

| Estrategia | Pruebas ejecutadas (antes del cambio) | Duración con fallas, s (antes) | Duración en verde, s (después) |
|---|---|---|---|
| Completa | 37,5 | 77,9 | 58,4 |
| Selectiva por etiquetas | 6 | 29,5 | 21,0 |
| Basada en riesgos (`@critico`) | 5 | 24,7 | 22,2 |
| TIA (`--only-changed`) | 4,5 | 20,2 | 0,7 (seleccionó 0 pruebas) |

La duración *antes* es mayor porque cada prueba que falla espera su tiempo límite. TIA tarda 0,7 s *después* porque no seleccionó ninguna prueba: el cambio estaba en PHP.

### Conclusiones del ejemplo

- La **completa** detectó todo y tarda menos de 2 minutos.
- La **selectiva por etiquetas** redujo la suite en un 85 % sin perder ninguna falla.
- **TIA** fue la más rápida, pero no vio los cambios en PHP.
- La **basada en riesgos** detectó solo 1 de 18 pruebas reveladoras: sirve como prueba de humo, no como única regresión.

Los resultados completos están en el capítulo VII del informe.
