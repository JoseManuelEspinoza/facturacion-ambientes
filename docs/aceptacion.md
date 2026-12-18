# Pruebas de sistema y de aceptación (UAT)

Aplicación del **Tema 2** al SFE. Los criterios de aceptación de los tickets MAD-001 (cuentas por cobrar) y MP-001 (alerta de stock) se escribieron en **Gherkin en español** (`features/*.feature`) y se automatizaron con **playwright-bdd**, que convierte cada escenario en una prueba de Playwright reutilizando los mismos helpers de la suite de regresión.

```bash
npm run test:aceptacion        # genera las pruebas desde los .feature y las ejecuta
```

## 1. De requisito a criterio verificable

| Ticket | Requisito (informe parcial) | Escenario Gherkin |
|---|---|---|
| MAD-001 | RF01 listado de cuotas pendientes con cliente, monto y vencimiento | *Las cuotas de una venta al crédito quedan pendientes de cobro* |
| MAD-001 | RF02 registrar abonos / RNF03 quién y cuándo | *Registrar un abono reduce el saldo y deja constancia de quién cobró* |
| MAD-001 | Regla de negocio: no abonar más que el saldo | *No se puede abonar más que el saldo pendiente* |
| MAD-001 | RF03 aviso de cuotas próximas a vencer | *Esquema: Aviso de las cuotas que están por vencer* (3 días aparece / 60 días no) |
| MP-001 | RF01-RF03 alerta con stock actual y mínimo | *Un producto en stock crítico aparece en la alerta* |
| MP-001 | RF04 sin falsos positivos | *Un producto con stock suficiente no aparece en la alerta* |
| MP-001 | RNF02 solo administrador | *El vendedor no ve la alerta de stock* |

**Resultado (18/12/2026):** 8 escenarios, 8 pasan (55 s), más el inicio de sesión.

## 2. ¿Qué proporción se puede automatizar?

| Criterio de aceptación | ¿Automatizable? | Por qué |
|---|---|---|
| Cálculos (saldo, totales, IGV) | ✅ Sí | Resultado exacto y repetible |
| Reglas de negocio (no abonar de más, quién ve qué) | ✅ Sí | Entrada → salida verificable |
| Avisos con umbrales (stock mínimo, días por vencer) | ✅ Sí | Se prueban los dos lados del umbral |
| Trazabilidad (usuario y fecha del abono) | ✅ Sí | Se lee del sistema |
| ¿El aviso se entiende? ¿Los textos son claros? | ❌ Juicio humano | Depende de la percepción del usuario |
| ¿El flujo de cobro calza con cómo trabaja la tienda? | ❌ Juicio humano | Valida el proceso de negocio, no el software |
| ¿El umbral de 5 unidades / 7 días es el correcto? | ❌ Juicio humano | Es una decisión del negocio |
| Facilidad de uso en celular / impresión | ⚠️ Parcial | La regresión visual detecta cambios, no si "se ve bien" |

De los 11 criterios de MAD-001 y MP-001, **8 son automatizables (73 %)**, dentro del rango de 60-75 % que cita el Tema 2. Los otros 3 se validan en la sesión de aceptación con el usuario, con el acta de abajo.

## 3. Acta de aceptación (plantilla)

| Campo | Valor |
|---|---|
| Versión evaluada | `vX.Y.Z` (ver Release Notes) |
| Ambiente | Staging (`https://staging.…`) |
| Fecha | |
| Usuario que acepta (Product Owner) | Líder del proyecto en el rol de administrador de la tienda |
| Facilitador | Analista de requisitos |

| Criterio | Evidencia automática | Juicio del usuario | ¿Aceptado? |
|---|---|---|---|
| Escenarios Gherkin de MAD-001 | Reporte `playwright-report-bdd` en verde | — | ☐ |
| Escenarios Gherkin de MP-001 | Reporte `playwright-report-bdd` en verde | — | ☐ |
| Los avisos se entienden sin explicación | — | Comentario: | ☐ |
| El flujo de cobro calza con la operación | — | Comentario: | ☐ |
| Umbrales (5 unidades, 7 días) adecuados | — | Comentario: | ☐ |

**Decisión:** ☐ Aceptado ☐ Aceptado con observaciones ☐ Rechazado
**Firmas:** ______________ (usuario) ______________ (facilitador)
