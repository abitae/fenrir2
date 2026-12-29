# ADR-002 — Un solo paquete Composer al inicio

- Estado: aceptada
- Fecha: 29/12/2026
- Sprint: 0

## Decisión

Publicar, cuando se autorice, un único paquete `open9/cpe` modularizado por namespaces internos. Dividir paquetes solo si los contratos y la demanda lo justifican.

## Consecuencias

El núcleo permanece independiente de Laravel. El adaptador Laravel queda para un sprint posterior.
