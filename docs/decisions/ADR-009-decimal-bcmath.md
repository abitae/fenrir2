# ADR-009 — Aritmética decimal con bcmath

- Estado: aceptada e implementada en Sprint 1
- Fecha: 29/12/2026
- Sprint: 0

## Contexto

Está prohibido usar float para dinero y cantidades tributarias. Candidatos: `ext-bcmath` o una biblioteca decimal mantenida.

## Decisión

El motor decimal usa `ext-bcmath` como base, con API propia de string/escala. Desde Sprint 1, `ext-bcmath` es dependencia obligatoria.

## Consecuencias

Sprint 1 deberá exigir o degradar con claridad si bcmath no está presente. No se usará float como fallback.
