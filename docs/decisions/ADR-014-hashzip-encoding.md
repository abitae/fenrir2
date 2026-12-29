# ADR-014 — Codificación de hashZip

- Estado: aceptada
- Fecha: 29/12/2026
- Sprint: 4

## Contexto

SUN-14 exige SHA-256 del ZIP. El ejemplo oficial de `hashZip` no tiene forma de hex de 64 caracteres ni de Base64 de un digest de 32 bytes.

## Decisión

Calcular SHA-256 sobre los bytes exactos del ZIP. El llamador elige `HashEncoding::Hex` o `HashEncoding::Base64`. OPEN-02 permanece abierto.

## Consecuencias

Los tests mock aceptan la codificación configurada. No se declara el contrato HTTP como probado en vivo.
