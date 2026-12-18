# language: es
# MP-001 (perfectivo). Criterios de aceptación del ticket en Gherkin.
@MP-001 @aceptacion
Característica: Alerta de stock mínimo
  Como administrador
  Quiero ver en el panel los productos que están por agotarse
  Para reponerlos antes de quedarme sin stock

  Antecedentes:
    Dado que inicié sesión como administrador

  Escenario: Un producto en stock crítico aparece en la alerta
    Dado que registré un producto con stock 2 y stock mínimo 5
    Cuando abro el panel principal
    Entonces el producto aparece en la alerta de stock bajo con stock 2 y mínimo 5

  Escenario: Un producto con stock suficiente no aparece en la alerta
    Dado que registré un producto con stock 50 y stock mínimo 5
    Cuando abro el panel principal
    Entonces el producto no aparece en la alerta de stock bajo

  Escenario: El vendedor no ve la alerta de stock
    Dado que registré un producto con stock 1 y stock mínimo 5
    Cuando el vendedor abre el panel principal
    Entonces el vendedor no ve la alerta de stock bajo
