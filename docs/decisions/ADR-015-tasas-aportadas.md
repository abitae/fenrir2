# ADR-015 — Tasas tributarias aportadas

- Estado: aceptada
- Fecha: 29/12/2026
- Sprint: 6

## Contexto

SUN-03 parámetro 012 define la tasa IGV por fecha. El Excel no fija 18% como constante universal.

## Decisión

`TaxEngine` exige `TaxRateSchedule` con fuente y vigencia. Los tests usan una tasa de fixture etiquetada `TEST_FIXTURE_NOT_SUNAT_CONSTANT`.

## Consecuencias

Sin calendario vigente, el cálculo gravado falla de forma explícita.
