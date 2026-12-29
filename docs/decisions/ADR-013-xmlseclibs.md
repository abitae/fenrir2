# ADR-013 — Firma XMLDSig con xmlseclibs

- Estado: aceptada
- Fecha: 29/12/2026
- Sprint: 3

## Contexto

SUN-03 hoja Firma exige los tags de algoritmo y el certificado, pero no enumera los URI. OPEN-03 sigue abierto.

## Decisión

Usar `robrichards/xmlseclibs` ^5.0.3 (BSD-3-Clause, PHP >= 8.3). El llamador aporta `SignatureProfile`. El perfil `TEST_ONLY` solo sirve para laboratorio.

## Consecuencias

No se declara conformidad SUNAT de la firma hasta confirmar algoritmos con fuente oficial o fixture aceptado.
