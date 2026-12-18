# Runbook de contingencia

Usar cuando Producción falla después de un despliegue o en cualquier momento.
**Objetivo:** servicio restablecido en menos de 15 minutos (MTTR medido del rollback: 14 s automático, 67 s manual).

## 1. Diagnóstico rápido (2 min)
> Con secretos en SSM (`SECRETOS=ssm` en el `.env`), antes de cualquier `docker compose up/restart` manual en el servidor:
> `cd /opt/facturacion && eval "$(bash scripts/secretos.sh)"`. Los scripts de despliegue y rotación ya lo hacen solos.

```bash
curl -s https://<prod>/salud            # versión, color y estado de la base
ssh ec2-user@<prod> 'cd /opt/facturacion && tail -5 historial.log && docker compose ps'
ssh ec2-user@<prod> 'cd /opt/facturacion && docker compose logs --tail=100 app'   # app_blue / app_green en blue-green
```

| Síntoma | Causa probable | Acción |
|---|---|---|
| `/salud` 503 y `"base_de_datos":"sin conexion"` | MariaDB caída o clave cambiada | §4 base de datos |
| `/salud` 200 pero una pantalla da error 500 | Defecto en la versión nueva | §2 rollback de la app |
| Un módulo nuevo falla y el resto funciona | Defecto acotado a ese módulo | §3 apagar la funcionalidad |
| Lentitud general | Consulta sin índice o servidor saturado | `docker stats`; si empezó con la versión nueva, §2 |

## 2. Rollback de la aplicación
**Opción A, automático:** si `/salud` o la prueba de humo fallan, el pipeline vuelve solo a la versión anterior (`ROLLBACK-AUTOMATICO` en `historial.log`).

**Opción B, manual (recomendada):** *Actions → rollback → Run workflow*, elegir `prod` y la versión anterior
(se ve en `historial.log` o en el resumen del pipeline). Requiere la aprobación del revisor.
- Con blue-green, si la versión anterior sigue encendida en el otro color, el cambio tarda unos 4 s y no corta el servicio.

**Opción C, sin GitHub (emergencia):**
```bash
cd /opt/facturacion
grep OK historial.log | tail -3                       # versiones buenas recientes
bash scripts/desplegar.sh ghcr.io/<repo> <version-buena> prod-rollback          # recrear
bash scripts/desplegar-bluegreen.sh ghcr.io/<repo> <version-buena> prod-rollback # blue-green
```
El rollback de la app **no toca la base**: las migraciones son compatibles hacia atrás.

## 3. Apagar una funcionalidad sin desplegar
*Configuración → Funcionalidades* → apagar (por ejemplo, Cuentas por cobrar).
Si no se puede entrar al sistema: agregar `FLAG_CUENTAS_POR_COBRAR=0` al `.env` del servidor y `docker compose up -d` (recrea la app con la variable).

## 4. Base de datos
Solo si los datos están dañados. Seguir el [plan de rollback de base de datos](plan-rollback-bd.md).

## 5. Comunicación
| Momento | Mensaje | Canal | Responsable |
|---|---|---|---|
| Al detectar | "Estamos revisando un problema en facturación. Por favor no emitan comprobantes por 15 minutos." | Grupo de WhatsApp de usuarios | Líder de turno |
| Al resolver | "El sistema funciona con normalidad. Si emitieron algo en ese tiempo, revisen el aviso de pendientes en Inicio." | Mismo canal | Líder de turno |
| Siguiente día hábil | Ticket GLPI con causa raíz y una fila nueva en `docs/defectos.csv` | GLPI | Responsable del ticket |

## 6. Cierre
- [ ] `historial.log` muestra la versión buena con `OK` o `ROLLBACK`.
- [ ] Prueba de humo verde contra Prod.
- [ ] Defecto registrado (`docs/defectos.csv`) con la prueba que debió detectarlo; si no existe, crearla antes de volver a desplegar.
