# ADR-005 — Persistencia y correlativos fuera del SDK

- Estado: aceptada
- Fecha: 29/12/2026
- Sprint: 0

## Decisión

La librería no impone esquema SQL ni asigna correlativos. El integrador aporta persistencia, locks y numeración mediante contratos que se definirán en Sprint 1.

## Consecuencias

Los ejemplos de emisión futuros deberán mostrar persistencia explícita; no habrá almacenamiento implícito.
