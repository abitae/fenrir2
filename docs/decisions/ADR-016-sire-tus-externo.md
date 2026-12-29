# ADR-016 — TUS SIRE como integración externa

- Estado: aceptada
- Fecha: 29/12/2026
- Sprint: 10

## Contexto

SUN-16 y SUN-17 describen carga TUS e incluyen ejemplo de cliente Java.

## Decisión

Exponer `SireUploadGateway` y `ExternalTusUploadGateway`. No implementar un cliente TUS PHP como equivalente del instructivo Java.

## Consecuencias

Las mutaciones SIRE requieren `MutationConsent`. El núcleo GRE/CPE no depende de SIRE.
