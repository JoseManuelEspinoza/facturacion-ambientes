# Métricas de calidad del mantenimiento (Tema 3)

Las métricas se recolectan **solas** en cada ejecución nocturna de `regresion.yml` (paso
*Metricas de calidad*) con `scripts/metricas.js`. El resultado es `reporte-metricas/metricas.csv`
y un tablero HTML (`reporte-metricas/index.html`) que se sube como artefacto del run.

Última medición: [`resultados/metricas-2026-12-18.csv`](../resultados/metricas-2026-12-18.csv) ·
captura del tablero: [`resultados/tablero-metricas.png`](../resultados/tablero-metricas.png).

## 1. Modelo GQM (objetivo → pregunta → métrica)

| Objetivo | Pregunta | Métrica |
|----------|----------|---------|
| Entregar cambios sin romper lo que funciona | ¿Cuántos defectos llegan a producción? | M4 DER, M7 DRE |
| | ¿La regresión está sana? | M9, M10 |
| | ¿Las pruebas detectan fallos reales? | M11 puntaje de mutación |
| Corregir rápido | ¿Cuánto tarda en corregirse un defecto? | M2 MTTR |
| | ¿Cuánto espera el desarrollador para saber si su cambio sirve? | M6 feedback del PR |
| Mantener el código sano | ¿Cuántos defectos hay por tamaño de código? | M1 densidad |
| | ¿Los arreglos son definitivos? | M5 reapertura |
| Trazabilidad | ¿Cada ticket tiene su prueba? | M3 cobertura de tickets |
| Rendimiento | ¿El reporte aguanta volumen real? | M12 p95 |
| Estabilidad del pipeline | ¿Cuántas ejecuciones se detienen? | M8 (informativa) |

## 2. Definiciones, umbrales y resultado

| ID | Métrica | Cómo se calcula | Fuente | Umbral | 18/12/2026 |
|----|---------|-----------------|--------|--------|-----------:|
| M1 | Densidad de defectos | defectos / KLOC PHP propio (sin vendor) | defectos.csv + código | ≤ 1,0 | 0,7 ✔ (0,6 antes de D13–D15) |
| M2 | MTTR | mediana(resuelto − detectado) | defectos.csv | ≤ 60 min | 4,5 min ✔ |
| M3 | Cobertura de tickets | tickets cerrados con prueba / cerrados | docs/tickets | ≥ 80 % | 100 % ✔ |
| M4 | DER (escape) | defectos en Prod / total | defectos.csv | ≤ 5 % | 0 % ✔ |
| M5 | Reapertura | reabiertos / cerrados | defectos.csv | < 10 % | 0 % ✔ |
| M6 | Feedback del PR | mediana de duración de runs `regresion` en PR exitosos | API de Actions | ≤ 5 min | 2,4 min ✔ |
| M7 | DRE | defectos antes de Prod / total | defectos.csv | ≥ 95 % | 100 % ✔ |
| M8 | Fallos del pipeline | runs fallidos / runs del pipeline | API de Actions | informativa | 42,9 % |
| M9 | Regresión verde | pruebas que pasan / total (inestables aparte) | JSON de Playwright | 100 % | 68/68 ✔ |
| M10 | Aceptación verde | escenarios BDD que pasan | JSON de playwright-bdd | 100 % | 9/9 ✔ |
| M11 | Puntaje de mutación | mutantes muertos / mutantes | resultados/mutacion*.csv | ≥ 80 % | 100 % ✔ |
| M12 | p95 reporte de ventas | k6, 500 mil ventas | resultados/rendimiento-mpr003.csv | ≤ 3 000 ms | 1 337 ms ✔ |

**Sobre M8:** las 3 ejecuciones rojas del pipeline (de 7) fueron la prueba de humo SMK-03 deteniendo
la promoción en QA (defecto D08). Es la puerta de calidad funcionando, por eso no se le pone umbral;
se vigila su tendencia.

## 3. Qué se hace cuando una métrica no cumple

| Métrica en rojo | Acción |
|-----------------|--------|
| M4/M7 (llegó un defecto a Prod) | Rollback (`rollback.yml`), análisis de causa raíz en defectos.md, nueva prueba que lo detecte |
| M2 > 60 min | Revisar si faltó información en la prueba (mensajes, capturas, trazas) |
| M5 ≥ 10 % | Revisión por pares obligatoria del arreglo y prueba de no regresión en el mismo PR |
| M6 > 5 min | Pasar más pruebas a la etapa nocturna; ajustar TIA (`--only-changed`) |
| M9 < 100 % o inestables > 0 | Poner en cuarentena **solo** con ticket abierto; corregir la espera en ≤ 2 días |
| M11 < 80 % | Agregar aserciones a las pruebas del módulo mutado |
| M12 > 3 s | Revisar plan de ejecución (EXPLAIN) e índices antes de liberar |

## 4. Reproducir la medición

```bash
npx playwright test --project=chromium --reporter=json > resultados-regresion.json
npm run test:aceptacion            # genera resultados-bdd.json
gh api "repos/<dueño>/<repo>/actions/runs?per_page=100" > runs.json
node scripts/metricas.js --regresion resultados-regresion.json \
  --aceptacion resultados-bdd.json --runs runs.json --salida reporte-metricas
```
