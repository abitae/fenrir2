# ADR-012 — Núcleo de identidad y resultados

- Estado: aceptada
- Fecha: 29/12/2026
- Sprint: 1

## Decisión

- `DocumentId` identifica por RUC emisor, tipo, serie y correlativo.
- GRE 09 y GRE 31 no comparten serie: `T###` frente a `V###`.
- RUC, DNI y ubigeo se conservan como strings con ceros a la izquierda.
- `Decimal` usa bcmath, escala explícita y redondeo solo si el llamador lo pide.
- `Clock` entrega instantes UTC; la fecha fiscal la aporta el integrador.
- `WorkflowState::Completed` no implica `FiscalOutcome::Accepted`.
- El dígito verificador de RUC y la existencia del ubigeo en INEI quedan fuera hasta tener fuente.

## Consecuencias

Sprint 2 puede construir `CarrierGuide` sobre estos objetos. No hay XML en este sprint.
