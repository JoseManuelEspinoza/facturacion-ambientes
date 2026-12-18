# Plan de gestión del cambio (ADKAR) para la versión 1.1.0

**Cambio:** versión 1.1.0 del SFE. Incluye el aviso y reenvío de comprobantes pendientes (MC-002), el reporte por vendedor con Excel (MP-003),
el reporte más rápido (MPR-003) y la consolidación de Cuentas por cobrar (MAD-001) y la alerta de stock (MP-001) de la 1.0.0.
**Usuarios afectados:** administrador, contador (perfil *Especial*) y vendedores.
**Modelo:** ADKAR (Hiatt, 2006): Conciencia → Deseo → Conocimiento → Habilidad → Refuerzo.

## 1. Análisis de impacto por perfil
| Perfil | Qué cambia en su trabajo | Impacto | Resistencia esperada |
|---|---|---|---|
| Administrador | Ve el aviso de pendientes SUNAT y puede reenviar todo con un clic; enciende o apaga módulos | Medio | Baja: le ahorra trabajo |
| Contador (Especial) | Registra abonos en Cuentas por cobrar en lugar de su Excel; exporta ventas por vendedor | **Alto** | **Media**: deja su hoja de cálculo |
| Vendedor | Ve la alerta de stock; nada más cambia | Bajo | Baja |

## 2. Plan por etapa
| Etapa ADKAR | Objetivo | Acción | Canal | Responsable | Cuándo | Métrica de la etapa |
|---|---|---|---|---|---|---|
| **A**wareness (conciencia) | Que sepan **qué** cambia y **por qué** | Comunicado con el problema que resuelve cada cambio (comprobantes sin enviar = multas SUNAT; Excel del contador = datos duplicados) | Correo + grupo de WhatsApp | Líder del proyecto (T. Espíritu) | 3 días antes | 100 % de usuarios confirma lectura |
| **D**esire (deseo) | Que **quieran** usarlo | Mostrar al contador su caso real: el saldo de un cliente en 2 clics frente a buscar en el Excel; acordar que su Excel queda solo de consulta por 30 días | Reunión de 15 min | Analista de requisitos (J. Hurtado) | 2 días antes | El contador acepta la fecha de corte del Excel |
| **K**nowledge (conocimiento) | Que sepan **cómo** | Microcapacitación en video (3 min) + guía rápida de una página | Video + PDF impreso junto a la caja | Documentador (J. Pizarro) | Día del cambio | 100 % vio el video (lista de confirmación) |
| **A**bility (habilidad) | Que **puedan** hacerlo solos | Acompañamiento el primer día: registrar juntos un abono real y una exportación; ambiente de QA abierto para practicar | Presencial / videollamada | Tester (E. Gonzales) | Días 1 a 3 | Primer abono real registrado sin ayuda |
| **R**einforcement (refuerzo) | Que **no vuelvan** a lo de antes | Revisión semanal de las métricas de adopción; reconocer al usuario que más usa el módulo; cerrar el Excel paralelo el día 30 | Reunión semanal de 10 min + GLPI | Diseñador (M. Echevarria) | Semanas 1 a 4 | Métricas A1–A4 en meta |

## 3. Métricas de adopción
Se calculan con `scripts/metrica-adopcion.sql` (solo lectura) cada semana.

| ID | Métrica | Meta a 30 días | Línea base 18/12/2026* |
|---|---|---|---|
| A1 | Ventas al crédito con al menos un abono registrado en el sistema | ≥ 80 % | 19,4 % (7 de 36) |
| A2 | Usuarios distintos que registran abonos | ≥ 2 (administrador y contador) | 1 |
| A3 | Abonos registrados por semana | Creciente y luego estable | 7 en la semana 51 |
| A4 | Comprobantes pendientes de envío a SUNAT | 0 al cierre de cada día | 92 |
| A5 | Cuentas por cobrar encendido | Encendido | Encendido |

\* La línea base sale de la base de **pruebas** (datos que generan las pruebas automáticas), no de usuarios reales: sirve para
comprobar que las consultas funcionan. La medición real empieza el día de la liberación. Evidencia: `resultados/adopcion-linea-base.csv`.

## 4. Gestión de la resistencia
| Señal | Respuesta |
|---|---|
| El contador sigue registrando en Excel | Revisar juntos qué le falta al módulo; si es razonable, crear un ticket perfectivo en GLPI |
| "El sistema está lento" | Medir con el tablero (M12); si es real, es un defecto, no resistencia |
| Usuarios no ven el aviso de pendientes | Revisar el perfil (el aviso es para todos) y reforzar en la reunión semanal |
| Se apaga el módulo con el interruptor | Investigar la causa el mismo día: puede ser un defecto (runbook de contingencia) |

## 5. Retroalimentación
Encuesta de 3 preguntas al final de la semana 1 y de la semana 4 (escala 1 a 5): *¿Te resulta más fácil que antes?*,
*¿Encontraste lo que necesitabas?* y *¿Qué cambiarías?*. Las respuestas abiertas se convierten en tickets GLPI.

## 6. Cronograma
| Día | Hito |
|---|---|
| −3 | Comunicado (A) |
| −2 | Reunión con el contador (D) |
| 0 | Liberación a Prod (blue-green) + video y guía (K) + acompañamiento (A) |
| +7 | Encuesta 1 + revisión de métricas (R) |
| +30 | Encuesta 2, cierre del Excel paralelo y lecciones aprendidas |
