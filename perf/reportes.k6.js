// MPR-003 / Tema 5: prueba de rendimiento de los reportes de ventas con k6.
// Ejecutar con la base sembrada (perf/sembrar-ventas.sql):
//   docker run --rm --network host -v "$PWD/perf":/perf grafana/k6 run \
//     -e BASE_URL=http://localhost:8080 -e ETIQUETA=antes /perf/reportes.k6.js
// RNF01 del ticket: los reportes deben responder en 3 s o menos (umbral p95).
import http from 'k6/http';
import { check } from 'k6';

const BASE = __ENV.BASE_URL || 'http://localhost:8080';
const USUARIO = __ENV.TEST_USER || 'demo';
const CLAVE = __ENV.TEST_PASSWORD || '123456';

export const options = {
  noCookiesReset: true, // conserva la sesion entre iteraciones
  scenarios: {
    reportes: { executor: 'constant-vus', vus: Number(__ENV.VUS || 5), duration: __ENV.DURACION || '30s' },
  },
  thresholds: {
    'http_req_duration{consulta:listado}': ['p(95)<3000'],
    'http_req_duration{consulta:busqueda}': ['p(95)<3000'],
    'http_req_duration{consulta:excel}': ['p(95)<3000'],
    checks: ['rate>0.99'],
  },
};

function fecha(d) {
  return `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}/${d.getFullYear()}`;
}
const hoy = new Date();
const haceUnAnio = new Date(hoy.getTime() - 365 * 86400000);
const haceUnMes = new Date(hoy.getTime() - 30 * 86400000);

function iniciarSesion() {
  const r = http.post(`${BASE}/ajax/usuarios.ajax.php`, { ingUsuario: USUARIO, ingPassword: CLAVE, conectar: '', token: '' });
  check(r, { 'login responde': (x) => x.status === 200 });
}

export default function () {
  if (__ITER === 0) iniciarSesion(); // la cookie de sesion queda en el jar de cada usuario virtual

  const base = `${BASE}/vistas/tables/dataTablesReportes.php?action=ajax&reportes=reportes&page=1&selectnum=10&tipocomp=00`;
  const listado = http.get(`${base}&searchR=&fechaini=${fecha(haceUnAnio)}&fechafin=${fecha(hoy)}`, { tags: { consulta: 'listado' } });
  check(listado, { 'listado 200': (r) => r.status === 200 });

  const busqueda = http.get(`${base}&searchR=F999-12&fechaini=${fecha(haceUnAnio)}&fechafin=${fecha(hoy)}`, { tags: { consulta: 'busqueda' } });
  check(busqueda, { 'busqueda 200': (r) => r.status === 200 });

  const excel = http.get(`${BASE}/vistas/modulos/reporte-ventas-xlsx.php?tipocomp=00&vendedor=0&fechaini=${fecha(haceUnMes)}&fechafin=${fecha(hoy)}`, { tags: { consulta: 'excel' } });
  check(excel, { 'excel 200': (r) => r.status === 200 });
}

export function handleSummary(data) {
  const fila = (c) => {
    const m = data.metrics[`http_req_duration{consulta:${c}}`];
    return m ? `${__ENV.ETIQUETA || 'sin-etiqueta'};${c};${m.values['p(95)'].toFixed(1)};${m.values.avg.toFixed(1)};${data.metrics.http_reqs.values.rate.toFixed(2)}` : '';
  };
  const csv = ['listado', 'busqueda', 'excel'].map(fila).join('\n') + '\n';
  return { stdout: csv, [`/perf/resultado-${__ENV.ETIQUETA || 'k6'}.csv`]: csv };
}
