// @ts-check
// Pruebas de ACEPTACION (Tema 2: UAT con BDD). Los criterios de aceptacion de los tickets
// estan en features/*.feature (Gherkin en espanol) y se ejecutan con playwright-bdd.
//   npx bddgen && npx playwright test -c playwright.bdd.config.js
const { defineConfig, devices } = require('@playwright/test');
const { defineBddConfig } = require('playwright-bdd');

const testDir = defineBddConfig({
  features: 'features/*.feature',
  steps: 'features/steps/*.js',
  language: 'es',
});

module.exports = defineConfig({
  testDir,
  fullyParallel: false,
  workers: 1,
  retries: process.env.CI ? 1 : 0,
  forbidOnly: !!process.env.CI,
  reporter: [['list'], ['html', { open: 'never', outputFolder: 'playwright-report-bdd' }], ['json', { outputFile: 'resultados-bdd.json' }]],
  use: {
    baseURL: process.env.BASE_URL || 'http://localhost:8080',
    screenshot: 'only-on-failure',
    trace: 'retain-on-failure',
  },
  projects: [
    { name: 'setup', testDir: './tests', testMatch: /auth\.setup\.js/ },
    {
      name: 'aceptacion',
      use: { ...devices['Desktop Chrome'], storageState: 'playwright/.auth/usuario.json' },
      dependencies: ['setup'],
    },
  ],
});
