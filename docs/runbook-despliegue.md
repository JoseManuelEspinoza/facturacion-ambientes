# Runbook de despliegue a Producción

**Responsable:** quien aprueba el environment `prod` (revisor distinto del autor) · **Duración típica:** 11 a 13 min de `main` a Prod

## 1. Antes de empezar (checklist)
- [ ] El PR `develop → main` tiene la regresión, la aceptación y la visual en verde.
- [ ] Las migraciones nuevas son compatibles hacia atrás (`IF NOT EXISTS`, columnas con valor por defecto). Si no, es un cambio MAJOR y requiere ventana de mantenimiento.
- [ ] Las notas de la versión están en `docs/release-notes/` y fueron revisadas.
- [ ] Hay un revisor disponible para aprobar Prod y monitorear 15 minutos después.
- [ ] No es horario de cierre contable (último día hábil del mes, de 17:00 a 23:59).

## 2. Ejecución
1. Fusionar el PR `develop → main`. El pipeline arranca solo: pruebas → imagen → QA → Staging.
2. Revisar el resumen de QA y Staging en *Actions*: la versión debe ser la misma (`vN-sha`) en ambos.
3. Abrir *Actions → pipeline → Review deployments → prod* y **aprobar**.
4. El job `prod` hace: backup de la base → migraciones → versión nueva → `/salud` → prueba de humo.
   - Estrategia `recrear`: corte de 1 a 1,6 s (medido).
   - Estrategia `blue-green` (variable `ESTRATEGIA=blue-green` en el environment prod): sin corte, la versión nueva se prueba antes de recibir tráfico.
5. Verificar: `curl https://<prod>/salud` muestra la versión nueva y `"base_de_datos":"ok"`.

## 3. Después (15 minutos)
- [ ] Iniciar sesión con un usuario real de cada perfil y abrir *Inicio*, *Crear factura* y *Reporte de ventas*.
- [ ] Revisar `historial.log` en el servidor: última línea `OK`.
- [ ] Si se aplicó blue-green, el color anterior queda encendido: no apagarlo hasta el día siguiente.
- [ ] Publicar las notas de la versión al equipo (ver kit de adopción).

## 4. Criterios para abortar (ir al runbook de contingencia)
- `/salud` responde 503 o la prueba de humo falla → el pipeline ya hace rollback solo.
- Error 500 en una pantalla principal, o un comprobante no se firma → rollback manual.
- Tiempo de respuesta del reporte de ventas > 3 s de forma sostenida.

## 5. Datos de referencia
| Medición | Valor | Fuente |
|---|---|---|
| Liberación completa `main` → Prod | 13 min 5 s (v5), 10 min 58 s (v7) | runs del pipeline |
| Backup de la base (500 mil ventas) | 1 s, 5,8 MB | `resultados/restauracion-bd.csv` |
| Inactividad recrear / blue-green | 1,0–1,6 s / 0 s | `resultados/despliegue-inactividad.csv` |
