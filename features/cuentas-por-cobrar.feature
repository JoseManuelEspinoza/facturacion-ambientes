# language: es
# MAD-001 (aditivo). Criterios de aceptación del ticket escritos en Gherkin:
# el analista los redacta con el usuario y el tester los automatiza sin cambiar el texto.
@MAD-001 @aceptacion
Característica: Cuentas por cobrar
  Como administrador de la tienda
  Quiero ver las cuotas pendientes de las ventas al crédito y registrar los abonos
  Para saber cuánto me deben y cobrar a tiempo

  Antecedentes:
    Dado que inicié sesión como administrador

  Escenario: Las cuotas de una venta al crédito quedan pendientes de cobro
    Dado que emití una factura al crédito con las cuotas:
      | monto | días |
      | 30.00 | 20   |
      | 33.00 | 50   |
    Cuando abro el módulo de cuentas por cobrar
    Entonces la cuota 1 muestra el cliente, su vencimiento y el monto 30.00
    Y la cuota 2 muestra su vencimiento y el monto 33.00

  Escenario: Registrar un abono reduce el saldo y deja constancia de quién cobró
    Dado que emití una factura al crédito con las cuotas:
      | monto | días |
      | 63.00 | 30   |
    Cuando registro un abono de 20.00 en la cuota 1
    Entonces el saldo de la cuota 1 es 43.00
    Y el abono de 20.00 queda registrado con mi usuario y la fecha de hoy

  Escenario: No se puede abonar más que el saldo pendiente
    Dado que emití una factura al crédito con las cuotas:
      | monto | días |
      | 63.00 | 30   |
    Cuando registro un abono de 100.00 en la cuota 1
    Entonces el sistema me avisa que el abono no puede ser mayor al saldo
    Y el saldo de la cuota 1 es 63.00

  Esquema del escenario: Aviso de las cuotas que están por vencer
    Dado que emití una factura al crédito con las cuotas:
      | monto | días   |
      | 30.00 | <días> |
    Cuando abro el módulo de cuentas por cobrar
    Entonces la cuota 1 <resultado> en el aviso de cuotas por vencer

    Ejemplos:
      | días | resultado  |
      | 3    | aparece    |
      | 60   | no aparece |
