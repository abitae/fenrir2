# ADR-006 — Ticket GRE no equivale a aceptación

- Estado: aceptada
- Fecha: 29/12/2026
- Sprint: 0

## Decisión

Un HTTP 200 o un ticket de envío GRE no marcan el documento como aceptado. Solo una CDR interpretada y correlacionada puede decidir el resultado tributario. El workflow local y el resultado fiscal permanecen separados.

## Consecuencias

Sprint 4 deberá modelar 98/0/99, timeout e incertidumbre sin reenvío ciego. Sprint 0 no implementa transporte.
