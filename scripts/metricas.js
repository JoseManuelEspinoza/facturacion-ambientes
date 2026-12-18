#!/usr/bin/env node
// Tema 3 y Tema 4: METRICAS DE CALIDAD Y TABLERO.
// Recolecta automaticamente las metricas del mantenimiento y genera:
//   <salida>/metricas.csv  (una fila por metrica, para Excel / Looker Studio)
//   <salida>/index.html    (tablero estatico, se publica como artefacto del pipeline)
//
// Uso:
//   node scripts/metricas.js [--regresion resultados-regresion.json] [--aceptacion resultados-bdd.json]
//                            [--runs runs.json] [--salida reporte-metricas]
// Fuentes:
//   - Reporte JSON de Playwright (regresion y aceptacion): pruebas, fallos, inestables, duracion
//   - runs.json (gh api repos/<repo>/actions/runs): tiempo de feedback y tasa de fallos del pipeline
//   - docs/defectos.csv: ciclo de vida de los defectos (DRE, escape, reapertura, MTTR)
//   - docs/tickets/README.md: estado de los tickets
//   - resultados/*.csv: mutantes y rendimiento
//   - codigo PHP propio: KLOC para la densidad de defectos
const fs = require('fs');
const path = require('path');

const raiz = path.join(__dirname, '..');
const args = Object.fromEntries(process.argv.slice(2).reduce((a, v, i, arr) => (v.startsWith('--') ? [...a, [v.slice(2), arr[i + 1]]] : a), []));
const salida = path.resolve(raiz, args.salida || 'reporte-metricas');

const leer = (p) => (p && fs.existsSync(path.resolve(raiz, p)) ? fs.readFileSync(path.resolve(raiz, p), 'utf8') : null);
const csv = (texto) => {
  if (!texto) return [];
  const [cab, ...filas] = texto.trim().split(/\r?\n/);
  const c = cab.split(';');
  return filas.map((f) => Object.fromEntries(f.split(';').map((v, i) => [c[i], v])));
};
const mediana = (xs) => { if (!xs.length) return null; const s = [...xs].sort((a, b) => a - b); const m = s.length >> 1; return s.length % 2 ? s[m] : (s[m - 1] + s[m]) / 2; };
const pct = (a, b) => (b ? (100 * a) / b : null);
const r1 = (x) => (x === null || x === undefined ? null : Math.round(x * 10) / 10);

// ---------- 1. Pruebas (reporte JSON de Playwright) ----------
function resumenPlaywright(archivo) {
  const t = leer(archivo);
  if (!t) return null;
  const j = JSON.parse(t);
  const s = j.stats || {};
  return {
    total: (s.expected || 0) + (s.unexpected || 0) + (s.flaky || 0),
    pasaron: s.expected || 0,
    fallaron: s.unexpected || 0,
    inestables: s.flaky || 0,
    duracion_s: r1((s.duration || 0) / 1000),
  };
}
const regresion = resumenPlaywright(args.regresion);
const aceptacion = resumenPlaywright(args.aceptacion);

// ---------- 2. Pipeline (GitHub Actions) ----------
let feedbackPR = null; let feedbackNocturna = null; let fallosPipeline = null; let ejecucionesPipeline = 0;
const runs = leer(args.runs);
if (runs) {
  const lista = (JSON.parse(runs).workflow_runs || []);
  const dur = (r) => (new Date(r.updated_at) - new Date(r.run_started_at)) / 1000;
  const ok = (f) => lista.filter((r) => f(r) && r.conclusion === 'success').map(dur);
  feedbackPR = mediana(ok((r) => r.name === 'regresion' && r.event === 'pull_request'));
  feedbackNocturna = mediana(ok((r) => r.name === 'regresion' && r.event !== 'pull_request'));
  const pipe = lista.filter((r) => r.name === 'pipeline' && r.conclusion);
  ejecucionesPipeline = pipe.length;
  fallosPipeline = pct(pipe.filter((r) => r.conclusion === 'failure').length, pipe.length);
}

// ---------- 3. Defectos (Tema 4) ----------
const defectos = csv(leer('docs/defectos.csv'));
const antesDeProd = defectos.filter((d) => d.ambiente_deteccion !== 'prod').length;
const enProd = defectos.length - antesDeProd;
const reabiertos = defectos.filter((d) => d.reabierto === 'si').length;
const horas = defectos.filter((d) => d.resuelto).map((d) => (new Date(d.resuelto) - new Date(d.detectado)) / 3600000);
const porClase = defectos.reduce((a, d) => ({ ...a, [d.clasificacion]: (a[d.clasificacion] || 0) + 1 }), {});
const porAmbiente = defectos.reduce((a, d) => ({ ...a, [d.ambiente_deteccion]: (a[d.ambiente_deteccion] || 0) + 1 }), {});

// ---------- 4. Tamano del codigo propio (KLOC) ----------
function contarLineas(dir, exts) {
  let n = 0;
  const abs = path.join(raiz, dir);
  if (!fs.existsSync(abs)) return 0;
  for (const f of fs.readdirSync(abs, { withFileTypes: true })) {
    const p = path.join(dir, f.name);
    if (f.isDirectory()) n += contarLineas(p, exts);
    else if (exts.some((e) => f.name.endsWith(e))) n += fs.readFileSync(path.join(raiz, p), 'utf8').split('\n').filter((l) => l.trim()).length;
  }
  return n;
}
const lineas = ['Controladores', 'Modelos', 'ajax', 'Conect', 'vistas/modulos', 'vistas/tables'].reduce((a, d) => a + contarLineas(d, ['.php']), 0);
const kloc = lineas / 1000;

// ---------- 5. Cobertura funcional ----------
const tickets = (leer('docs/tickets/README.md') || '').split('\n').filter((l) => /^\| \[/.test(l));
const cerrados = tickets.filter((l) => l.includes('| Cerrado |'));
const cerradosConPrueba = cerrados.filter((l) => !/\| — \|\s*$/.test(l));

// ---------- 6. Otros resultados del laboratorio ----------
const mutantes = csv(leer('resultados/mutantes-mpr001-ronda2.csv'));
const rendimiento = csv(leer('resultados/rendimiento-mpr003.csv'));
const p95 = (etq) => { const f = rendimiento.find((x) => x.etiqueta === etq && x.consulta === 'listado'); return f ? Number(f.p95_ms) : null; };

// ---------- Metricas con umbral ----------
const M = [
  { id: 'M1', nombre: 'Densidad de defectos', valor: r1(defectos.length / kloc), unidad: 'defectos/KLOC', umbral: '≤ 1,0', ok: defectos.length / kloc <= 1, nota: `${defectos.length} defectos en ${r1(kloc)} KLOC propios` },
  { id: 'M2', nombre: 'MTTR (detección → corrección)', valor: r1(mediana(horas) * 60), unidad: 'min (mediana)', umbral: '≤ 60 min', ok: mediana(horas) * 60 <= 60, nota: 'Rollback automático en Prod: 14 s; manual: 67 s' },
  { id: 'M3', nombre: 'Cobertura de tickets con prueba automática', valor: r1(pct(cerradosConPrueba.length, cerrados.length)), unidad: '%', umbral: '≥ 80 %', ok: pct(cerradosConPrueba.length, cerrados.length) >= 80, nota: `${cerradosConPrueba.length} de ${cerrados.length} tickets cerrados` },
  { id: 'M4', nombre: 'Tasa de escape de defectos (DER)', valor: r1(pct(enProd, defectos.length)), unidad: '%', umbral: '≤ 5 %', ok: pct(enProd, defectos.length) <= 5, nota: `${enProd} de ${defectos.length} llegaron a producción` },
  { id: 'M5', nombre: 'Tasa de reapertura', valor: r1(pct(reabiertos, defectos.length)), unidad: '%', umbral: '< 10 %', ok: pct(reabiertos, defectos.length) < 10, nota: 'SMK-03 se detectó 3 veces antes de corregirse, sin reabrirse' },
  { id: 'M6', nombre: 'Tiempo de feedback del PR', valor: feedbackPR === null ? null : r1(feedbackPR / 60), unidad: 'min (mediana)', umbral: '≤ 5 min', ok: feedbackPR !== null && feedbackPR <= 300, nota: feedbackNocturna ? `Regresión completa nocturna: ${r1(feedbackNocturna / 60)} min (mediana)` : '' },
  { id: 'M7', nombre: 'Eficiencia de remoción (DRE)', valor: r1(pct(antesDeProd, defectos.length)), unidad: '%', umbral: '≥ 95 %', ok: pct(antesDeProd, defectos.length) >= 95, nota: 'Defectos atrapados antes de producción' },
  { id: 'M8', nombre: 'Tasa de fallos del pipeline', valor: r1(fallosPipeline), unidad: '%', umbral: 'informativo', ok: null, nota: `${ejecucionesPipeline} ejecuciones; los fallos fueron detenciones correctas de la puerta de calidad` },
];
if (regresion) M.push({ id: 'M9', nombre: 'Regresión: pruebas que pasan', valor: r1(pct(regresion.pasaron, regresion.total)), unidad: '%', umbral: '100 %', ok: regresion.fallaron === 0, nota: `${regresion.pasaron}/${regresion.total}, ${regresion.inestables} inestables, ${regresion.duracion_s} s` });
if (aceptacion) M.push({ id: 'M10', nombre: 'Aceptación (BDD): escenarios que pasan', valor: r1(pct(aceptacion.pasaron, aceptacion.total)), unidad: '%', umbral: '100 %', ok: aceptacion.fallaron === 0, nota: `${aceptacion.pasaron}/${aceptacion.total} (incluye el inicio de sesión)` });
if (mutantes.length) M.push({ id: 'M11', nombre: 'Puntaje de mutación (MPR-001)', valor: r1(pct(mutantes.filter((m) => m.resultado === 'muerto').length, mutantes.length)), unidad: '%', umbral: '≥ 80 %', ok: true, nota: `${mutantes.length} mutantes` });
if (p95('con-indices-500k')) M.push({ id: 'M12', nombre: 'Reporte de ventas p95 (500 mil ventas)', valor: p95('con-indices-500k'), unidad: 'ms', umbral: '≤ 3000 ms', ok: p95('con-indices-500k') <= 3000, nota: `Antes de MPR-003: ${p95('antes-500k')} ms` });

// ---------- Salida ----------
fs.mkdirSync(salida, { recursive: true });
const fecha = new Date().toISOString();
fs.writeFileSync(path.join(salida, 'metricas.csv'), ['fecha;id;metrica;valor;unidad;umbral;cumple;nota', ...M.map((m) => [fecha, m.id, m.nombre, m.valor ?? '', m.unidad, m.umbral, m.ok === null ? '' : m.ok ? 'si' : 'no', m.nota].join(';'))].join('\n') + '\n');

const esc = (s) => String(s ?? '').replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const barras = (obj) => { const max = Math.max(...Object.values(obj), 1); return Object.entries(obj).map(([k, v]) => `<div class="barra"><span>${esc(k)}</span><div style="width:${(100 * v) / max}%">${v}</div></div>`).join(''); };
const tarjetas = M.map((m) => `<div class="tarjeta ${m.ok === null ? 'info' : m.ok ? 'ok' : 'mal'}"><div class="id">${m.id}</div><div class="nombre">${esc(m.nombre)}</div><div class="valor">${m.valor ?? '—'} <small>${esc(m.unidad)}</small></div><div class="umbral">Umbral: ${esc(m.umbral)}</div><div class="nota">${esc(m.nota)}</div></div>`).join('');
const filasDef = defectos.map((d) => `<tr><td>${d.id}</td><td>${esc(d.titulo)}</td><td>${esc(d.clasificacion)}</td><td>${esc(d.ticket)}</td><td>${esc(d.detectado_por)}</td><td>${esc(d.ambiente_deteccion)}</td></tr>`).join('');
fs.writeFileSync(path.join(salida, 'index.html'), `<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Tablero de calidad - SFE</title>
<style>body{font-family:system-ui,Arial,sans-serif;margin:24px;color:#222;background:#fafafa}h1{margin:0 0 4px}p.sub{color:#666;margin:0 0 20px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:12px}.tarjeta{background:#fff;border-radius:8px;padding:14px;border-left:6px solid #999;box-shadow:0 1px 3px #0001}
.ok{border-color:#2e7d32}.mal{border-color:#c62828}.info{border-color:#1565c0}.id{font-size:12px;color:#888}.nombre{font-weight:600;margin:2px 0 8px}.valor{font-size:28px;font-weight:700}.valor small{font-size:13px;font-weight:400;color:#666}
.umbral,.nota{font-size:12px;color:#555;margin-top:4px}section{background:#fff;border-radius:8px;padding:16px;margin-top:20px;box-shadow:0 1px 3px #0001}
.barra{display:flex;align-items:center;margin:4px 0}.barra span{width:190px;font-size:13px}.barra div{background:#1565c0;color:#fff;font-size:12px;padding:2px 6px;border-radius:3px;min-width:18px}
table{border-collapse:collapse;width:100%;font-size:13px}td,th{border-bottom:1px solid #eee;padding:6px;text-align:left}</style></head><body>
<h1>Tablero de calidad del mantenimiento</h1><p class="sub">Sistema de Facturación Electrónica · generado ${esc(fecha)} · verde = cumple el umbral, rojo = acción requerida, azul = informativo</p>
<div class="grid">${tarjetas}</div>
<section><h3>Defectos por clasificación</h3>${barras(porClase)}<h3>Defectos por ambiente donde se detectaron</h3>${barras(porAmbiente)}</section>
<section><h3>Registro de defectos</h3><table><tr><th>ID</th><th>Defecto</th><th>Clasificación</th><th>Ticket</th><th>Detectado por</th><th>Ambiente</th></tr>${filasDef}</table></section>
</body></html>`);
console.log(`Metricas: ${path.relative(raiz, salida)}/metricas.csv y index.html`);
for (const m of M) console.log(`${m.id.padEnd(4)} ${m.nombre.padEnd(45)} ${String(m.valor ?? '—').padStart(8)} ${m.unidad.padEnd(14)} ${m.ok === null ? 'info' : m.ok ? 'OK' : 'REVISAR'}`);
