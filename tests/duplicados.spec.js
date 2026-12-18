// MPR-002 (preventivo): "Archivos duplicados sin control de versiones formal".
// Revision estatica: el historial lo guarda Git, asi que no deben volver a aparecer
// copias manuales (BACKUP, ORG, ORI, "- copia", nombre2.php...). Varias declaraban la
// MISMA clase que el archivo real, lo que confunde el mantenimiento y el autoload.
const { test, expect } = require('@playwright/test');
const fs = require('fs');
const path = require('path');

const raiz = path.join(__dirname, '..');
const carpetas = ['Controladores', 'Modelos', 'ajax', 'vistas/modulos', 'vistas/tables', 'vistas/js', 'Conect'];
const patronCopia = /(BACKUP|BACK|BK|ORG|ORI|[ _-]copia|[a-zA-Z]\d{2,}|[a-z]2|[a-z]O)\.(php|js)$/;

test('DUP-01 no hay copias manuales de archivos del sistema', { tag: ['@MPR-002', '@preventivo'] }, async () => {
  const copias = carpetas.flatMap((c) =>
    fs.readdirSync(path.join(raiz, c)).filter((f) => patronCopia.test(f)).map((f) => `${c}/${f}`));
  expect(copias, 'use ramas de Git en vez de copias del archivo').toEqual([]);
});

test('DUP-02 cada clase PHP se declara en un solo archivo', { tag: ['@MPR-002', '@preventivo'] }, async () => {
  const visto = {};
  const repetidas = [];
  for (const c of ['Controladores', 'Modelos']) {
    for (const f of fs.readdirSync(path.join(raiz, c)).filter((x) => x.endsWith('.php'))) {
      const m = fs.readFileSync(path.join(raiz, c, f), 'utf8').match(/^\s*class\s+(\w+)/m);
      if (!m) continue;
      const clave = `${c}\\${m[1]}`;
      if (visto[clave]) repetidas.push(`${clave}: ${visto[clave]} y ${f}`);
      else visto[clave] = f;
    }
  }
  expect(repetidas).toEqual([]);
});
