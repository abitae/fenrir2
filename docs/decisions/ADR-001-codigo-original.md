# ADR-001 — Código original, sin Greenter

- Estado: aceptada
- Fecha: 29/12/2026
- Sprint: 0

## Contexto

El producto debe ser una librería original de CPE Perú. Greenter puede orientar sobre capacidades, no sobre implementación.

## Decisión

No copiar, adaptar ni depender de código, plantillas, modelos o pruebas de Greenter. Las dependencias Composer de Sprint 0 son PSR, PHPUnit, PHPStan y PHP_CodeSniffer.

## Consecuencias

Cualquier coincidencia futura deberá justificarse por el estándar UBL/SUNAT, no por un repositorio de terceros.
